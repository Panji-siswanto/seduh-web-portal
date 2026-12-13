<?php

namespace App\Livewire\Customer;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Review;
use App\Services\ExpiredOrderReleaser;
use App\Services\MidtransGateway;
use App\Services\MidtransService;
use App\Services\OrderStockReconciler;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class OrderHistory extends Component
{
    use WithPagination;

    public string $statusFilter = 'all';

    public bool $embedded = false;

    public ?int $selectedOrderId = null;

    public ?string $autoOpenSnapToken = null;

    public ?int $autoOpenSnapOrderId = null;

    public ?string $autoOpenSnapRedirectUrl = null;

    public bool $showReviewModal = false;

    public ?int $reviewOrderItemId = null;

    public string $reviewItemLabel = '';

    public int $reviewRating = 5;

    public string $reviewComment = '';

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function mount(string $initialStatus = 'all', bool $embedded = false): void
    {
        $this->embedded = $embedded;

        if ($initialStatus !== '' && $initialStatus !== 'all') {
            $this->statusFilter = $initialStatus;
        }

        if (Auth::id()) {
            app(ExpiredOrderReleaser::class)->release((int) Auth::id());
        }

        $highlight = trim((string) request()->query('order', ''));

        if ($highlight !== '') {
            $match = Order::with('latestPayment')
                ->where('user_id', Auth::id())
                ->where('order_number', $highlight)
                ->first();

            if ($match) {
                $this->selectedOrderId = (int) $match->id;

                $autoPayOrder = (string) session('auto_pay_order', '');
                if (
                    $autoPayOrder === $match->order_number
                    && $match->status === OrderStatus::PendingPayment
                    && ! $match->isExpired()
                    && $match->latestPayment?->isUsableSnapToken()
                ) {
                    $this->autoOpenSnapToken = $match->latestPayment->snap_token;
                    $this->autoOpenSnapOrderId = (int) $match->id;
                    $this->autoOpenSnapRedirectUrl = $match->latestPayment->snap_redirect_url;
                }
            }
        }
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('customerOrdersPage');
    }

    public function selectOrder(int $orderId): void
    {
        $order = Order::where('user_id', Auth::id())->whereKey($orderId)->first();

        if (! $order) {
            $this->errorMessage = 'Order not found.';

            return;
        }

        $this->selectedOrderId = $order->id;
        $this->errorMessage = null;
    }

    public function closeDetail(): void
    {
        $this->selectedOrderId = null;
    }

    public function startPayment(int $orderId, bool $forceNewAttempt = false): void
    {
        $order = Order::with(['user', 'items', 'shipment', 'latestPayment'])
            ->where('user_id', Auth::id())
            ->whereKey($orderId)
            ->first();

        if (! $order) {
            $this->statusMessage = null;
            $this->errorMessage = 'Order not found.';

            return;
        }

        $midtrans = app(MidtransService::class);

        if (! $midtrans->isConfigured()) {
            $this->statusMessage = null;
            $this->errorMessage = 'Midtrans is not configured yet. Add MIDTRANS_SERVER_KEY and MIDTRANS_CLIENT_KEY in .env (or use the local simulator below in local dev).';

            return;
        }

        try {
            $payment = $midtrans->createOrReusePayment($order, $forceNewAttempt);
        } catch (DomainException $e) {
            $this->statusMessage = null;
            $this->errorMessage = $e->getMessage();

            return;
        } catch (Throwable $e) {
            $this->statusMessage = null;
            $this->errorMessage = 'Unable to connect to Midtrans right now: '.$e->getMessage();

            return;
        }

        $this->selectedOrderId = $order->id;
        $this->errorMessage = null;
        $this->statusMessage = $forceNewAttempt
            ? "New payment attempt ready ({$payment->midtrans_order_id}). Choose your payment method in the window."
            : "Payment window ready ({$payment->midtrans_order_id}). Complete your payment to confirm the order.";

        $this->dispatch(
            'midtrans-open-snap',
            token: $payment->snap_token,
            orderId: $order->id,
            redirectUrl: $payment->snap_redirect_url,
        );
    }

    public function checkPaymentStatus(int $orderId): void
    {
        $order = Order::with('latestPayment')
            ->where('user_id', Auth::id())
            ->whereKey($orderId)
            ->first();

        if (! $order) {
            $this->statusMessage = null;
            $this->errorMessage = 'Order not found.';

            return;
        }

        $midtrans = app(MidtransService::class);

        if (! $midtrans->isConfigured()) {
            $this->statusMessage = null;
            $this->errorMessage = 'Midtrans API keys are not configured.';

            return;
        }

        try {
            $result = $midtrans->syncLatestPaymentStatus($order);
        } catch (DomainException $e) {
            $this->statusMessage = null;
            $this->errorMessage = $e->getMessage();

            return;
        } catch (Throwable $e) {
            $this->statusMessage = null;
            $message = strtolower($e->getMessage());

            if (str_contains($message, '404') || str_contains($message, "transaction doesn't exist")) {
                $this->errorMessage = null;
                $this->statusMessage = 'No payment method has been selected yet. Click Pay Now to start payment.';

                return;
            }

            $this->errorMessage = 'Could not verify payment status with Midtrans yet. Please try again shortly.';

            return;
        }

        $freshOrder = $order->fresh(['latestPayment']);
        $this->errorMessage = null;

        if ($freshOrder && $freshOrder->status === OrderStatus::Paid) {
            $this->statusMessage = "Payment confirmed! Order {$freshOrder->order_number} is now Paid.";
        } elseif ($freshOrder && $freshOrder->status === OrderStatus::Expired) {
            $this->statusMessage = "Payment for {$freshOrder->order_number} expired and reserved stock was released.";
        } elseif ($freshOrder?->latestPayment?->isOngoing()) {
            $this->statusMessage = "Payment in progress ({$freshOrder->latestPayment->paymentTypeLabel()}). Click Continue Payment to resume or Restart Payment to choose another method.";
        } else {
            $this->statusMessage = "Payment status checked ({$result['message']}): order is still {$freshOrder?->status->label()}.";
        }

        $this->dispatch('orders-updated');
    }

    public function handleSnapPending(int $orderId, ?string $paymentType = null, ?string $transactionId = null): void
    {
        $order = Order::with('latestPayment')
            ->where('user_id', Auth::id())
            ->whereKey($orderId)
            ->first();

        if (! $order) {
            return;
        }

        $midtrans = app(MidtransService::class);

        if ($midtrans->isConfigured() && $order->latestPayment) {
            try {
                $midtrans->syncLatestPaymentStatus($order);
            } catch (Throwable) {
                // Fall back cleanly to the client-reported Snap pending channel metadata below.
            }
        }

        $freshOrder = $order->fresh(['latestPayment']);

        if ($freshOrder && $freshOrder->status === OrderStatus::Paid) {
            $this->errorMessage = null;
            $this->statusMessage = "Payment confirmed! Order {$freshOrder->order_number} is now Paid.";
            $this->dispatch('orders-updated');

            return;
        }

        if ($freshOrder && $freshOrder->status === OrderStatus::Expired) {
            $this->errorMessage = null;
            $this->statusMessage = "Payment for {$freshOrder->order_number} expired and reserved stock was released.";
            $this->dispatch('orders-updated');

            return;
        }

        $payment = $freshOrder?->latestPayment;

        if ($payment && $payment->transaction_status === PaymentStatus::Pending) {
            if (blank($payment->payment_type) && $paymentType !== null && trim($paymentType) !== '') {
                $payment->payment_type = Str::limit(strtolower(trim($paymentType)), 30, '');
            }

            if (blank($payment->transaction_id) && $transactionId !== null && trim($transactionId) !== '') {
                $cleanTxId = Str::limit(trim($transactionId), 64, '');
                if (! Payment::where('transaction_id', $cleanTxId)->whereKeyNot($payment->id)->exists()) {
                    $payment->transaction_id = $cleanTxId;
                }
            }

            if ($payment->isDirty()) {
                $payment->save();
            }

            $this->errorMessage = null;
            $this->statusMessage = "Payment in progress ({$payment->paymentTypeLabel()}). Click Continue Payment to resume or Restart Payment to choose another method.";
            $this->dispatch('orders-updated');
        }
    }

    public function syncPaymentAfterModalClose(int $orderId): void
    {
        $order = Order::with('latestPayment')
            ->where('user_id', Auth::id())
            ->whereKey($orderId)
            ->first();

        if (! $order || $order->status !== OrderStatus::PendingPayment || ! $order->latestPayment) {
            return;
        }

        $midtrans = app(MidtransService::class);

        if (! $midtrans->isConfigured()) {
            return;
        }

        try {
            $midtrans->syncLatestPaymentStatus($order);
        } catch (Throwable) {
            return;
        }

        $freshOrder = $order->fresh(['latestPayment']);

        if ($freshOrder && $freshOrder->status === OrderStatus::Paid) {
            $this->errorMessage = null;
            $this->statusMessage = "Payment confirmed! Order {$freshOrder->order_number} is now Paid.";
            $this->dispatch('orders-updated');
        } elseif ($freshOrder && $freshOrder->status === OrderStatus::Expired) {
            $this->errorMessage = null;
            $this->statusMessage = "Payment for {$freshOrder->order_number} expired and reserved stock was released.";
            $this->dispatch('orders-updated');
        } elseif ($freshOrder?->latestPayment?->isOngoing()) {
            $this->errorMessage = null;
            $this->statusMessage = "Payment in progress ({$freshOrder->latestPayment->paymentTypeLabel()}). Click Continue Payment to resume or Restart Payment to choose another method.";
            $this->dispatch('orders-updated');
        }
    }

    public function simulateSandboxPayment(int $orderId, string $outcome = 'settlement'): void
    {
        $midtrans = app(MidtransService::class);

        if (! $midtrans->canUseDevSimulator()) {
            $this->statusMessage = null;
            $this->errorMessage = 'Sandbox simulator is disabled in this environment.';

            return;
        }

        if (! in_array($outcome, ['settlement', 'expire'], true)) {
            $this->errorMessage = 'Unsupported simulation outcome.';

            return;
        }

        $order = Order::where('user_id', Auth::id())->whereKey($orderId)->first();

        if (! $order) {
            $this->statusMessage = null;
            $this->errorMessage = 'Order not found.';

            return;
        }

        try {
            $midtrans->simulateLocalWebhook($order, $outcome, 'qris');
        } catch (DomainException|Throwable $e) {
            $this->statusMessage = null;
            $this->errorMessage = $e->getMessage();

            return;
        }

        $freshOrder = $order->fresh();
        $this->errorMessage = null;
        $this->statusMessage = $outcome === 'settlement'
            ? "Simulated Midtrans QRIS settlement: Order {$freshOrder?->order_number} is now Paid and stock was committed."
            : "Simulated Midtrans expiry: Order {$freshOrder?->order_number} expired and reserved stock was released.";

        $this->dispatch('orders-updated');
    }

    public function expireTimedOutOrders(): void
    {
        $userId = Auth::id();

        if (! $userId) {
            return;
        }

        $released = app(ExpiredOrderReleaser::class)->release((int) $userId);

        if ($released > 0) {
            $this->errorMessage = null;
            $this->statusMessage = 'An unpaid order passed its 30-minute window and was automatically expired; reserved stock has been released.';
            $this->dispatch('orders-updated');
        }
    }

    public function cancelUnpaidOrder(int $orderId): void
    {
        $userId = (int) Auth::id();
        $guardError = null;
        $orderNumber = '';
        $midtransIdsToCancel = [];

        $reconciler = app(OrderStockReconciler::class);

        DB::transaction(function () use ($orderId, $userId, $reconciler, &$guardError, &$orderNumber, &$midtransIdsToCancel) {
            $order = Order::with(['items.productVariant', 'payments'])
                ->where('user_id', $userId)
                ->whereKey($orderId)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                $guardError = 'Order not found.';

                return;
            }

            $orderNumber = $order->order_number;

            if ($order->status !== OrderStatus::PendingPayment) {
                $guardError = 'Only orders awaiting payment can be cancelled directly.';

                return;
            }

            $reconciler->releaseReserved($order);

            foreach ($order->payments as $payment) {
                if ($payment->transaction_status === PaymentStatus::Pending) {
                    $payment->transaction_status = PaymentStatus::Cancel;
                    $payment->save();
                    $midtransIdsToCancel[] = $payment->midtrans_order_id;
                }
            }

            $order->status = OrderStatus::Cancelled;
            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => OrderStatus::PendingPayment,
                'to_status' => OrderStatus::Cancelled,
                'changed_by' => $userId,
                'note' => 'Cancelled by customer prior to payment.',
            ]);
        });

        if ($guardError !== null) {
            $this->statusMessage = null;
            $this->errorMessage = $guardError;

            return;
        }

        $gateway = app(MidtransGateway::class);
        foreach ($midtransIdsToCancel as $midtransOrderId) {
            $gateway->cancelTransactionSilently($midtransOrderId);
        }

        $this->errorMessage = null;
        $this->statusMessage = "Order {$orderNumber} cancelled and reserved stock released.";
        $this->dispatch('orders-updated');
    }

    public function openReviewModal(int $orderItemId): void
    {
        $orderItem = OrderItem::with(['order', 'review'])
            ->whereKey($orderItemId)
            ->whereHas('order', fn ($q) => $q->where('user_id', Auth::id()))
            ->first();

        if (! $orderItem || $orderItem->order->status !== OrderStatus::Finished) {
            $this->statusMessage = null;
            $this->errorMessage = 'Reviews can only be submitted for finished orders.';

            return;
        }

        if ($orderItem->review !== null) {
            $this->statusMessage = null;
            $this->errorMessage = 'You have already reviewed this item.';

            return;
        }

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->reviewOrderItemId = $orderItem->id;
        $this->reviewItemLabel = $orderItem->product_name.' ('.$orderItem->variant_label.')';
        $this->reviewRating = 5;
        $this->reviewComment = '';
        $this->showReviewModal = true;
    }

    public function submitReview(): void
    {
        $validated = $this->validate([
            'reviewRating' => ['required', 'integer', 'min:1', 'max:5'],
            'reviewComment' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $orderItem = OrderItem::with(['order', 'review'])
            ->whereKey($this->reviewOrderItemId)
            ->whereHas('order', fn ($q) => $q->where('user_id', Auth::id()))
            ->first();

        if (! $orderItem || $orderItem->order->status !== OrderStatus::Finished) {
            $this->showReviewModal = false;
            $this->errorMessage = 'Reviews can only be submitted for finished orders.';

            return;
        }

        if ($orderItem->review !== null) {
            $this->showReviewModal = false;
            $this->errorMessage = 'You have already submitted a review for this item.';

            return;
        }

        Review::create([
            'order_item_id' => $orderItem->id,
            'product_id' => $orderItem->productVariant?->product_id,
            'rating' => (int) $validated['reviewRating'],
            'comment' => trim($validated['reviewComment']),
            'is_published' => false,
            'is_featured' => false,
        ]);

        $this->showReviewModal = false;
        $this->reviewOrderItemId = null;
        $this->reviewComment = '';
        $this->errorMessage = null;
        $this->statusMessage = 'Thank you! Your verified review has been submitted for moderation.';
    }

    public function closeReviewModal(): void
    {
        $this->showReviewModal = false;
        $this->resetValidation();
    }

    public function render()
    {
        if (Auth::id()) {
            app(ExpiredOrderReleaser::class)->release((int) Auth::id());
        }

        $orders = Order::where('user_id', Auth::id())
            ->with(['pickupPoint', 'shipment', 'latestPayment'])
            ->withCount('items')
            ->when($this->statusFilter === 'ready_shipped', fn ($q) => $q->whereIn('status', [
                OrderStatus::ReadyForPickup->value,
                OrderStatus::Shipped->value,
            ]))
            ->when($this->statusFilter === 'cancelled', fn ($q) => $q->whereIn('status', [
                OrderStatus::Cancelled->value,
                OrderStatus::Expired->value,
            ]))
            ->when(
                ! in_array($this->statusFilter, ['all', 'ready_shipped', 'cancelled'], true),
                fn ($q) => $q->where('status', $this->statusFilter)
            )
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'customerOrdersPage');

        $selectedOrder = $this->selectedOrderId
            ? Order::where('user_id', Auth::id())
                ->with([
                    'pickupPoint',
                    'shipment',
                    'latestPayment',
                    'orderVouchers',
                    'items.review',
                    'items.productVariant',
                    'statusHistories.changer',
                ])
                ->find($this->selectedOrderId)
            : null;

        $midtrans = app(MidtransService::class);

        return view('livewire.customer.order-history', [
            'orders' => $orders,
            'selectedOrder' => $selectedOrder,
            'statuses' => OrderStatus::cases(),
            'midtransConfigured' => $midtrans->isConfigured(),
            'midtransIsProduction' => (bool) config('midtrans.is_production', false),
            'canUseDevSimulator' => $midtrans->canUseDevSimulator(),
        ]);
    }
}
