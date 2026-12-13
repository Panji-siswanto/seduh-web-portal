<?php

namespace App\Livewire\Operations;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Notifications\OrderFulfillmentUpdatedNotification;
use App\Notifications\PaymentConfirmedNotification;
use App\Services\ExpiredOrderReleaser;
use App\Services\OrderNotificationDispatcher;
use App\Services\OrderQrCodeService;
use App\Services\OrderStockReconciler;
use App\Support\CsvExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderQueueManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $methodFilter = 'all';

    public ?int $selectedOrderId = null;

    public string $targetStatus = '';

    public string $transitionNote = '';

    public bool $showPickupModal = false;

    public string $pickupLookupCode = '';

    public ?int $verifiedOrderId = null;

    public ?int $expectedPickupOrderId = null;

    public ?string $pickupLookupError = null;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage('ordersPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('ordersPage');
    }

    public function updatedMethodFilter(): void
    {
        $this->resetPage('ordersPage');
    }

    public function selectOrder(int $orderId): void
    {
        $order = Order::findOrFail($orderId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->selectedOrderId = $order->id;
        $allowed = $this->allowedNextStatuses($order);
        $this->targetStatus = $allowed[0]->value ?? '';
        $this->transitionNote = '';
    }

    public function closeDetail(): void
    {
        $this->selectedOrderId = null;
        $this->targetStatus = '';
        $this->transitionNote = '';
        $this->resetValidation();
    }

    public function openPickupModal(?int $expectedOrderId = null): void
    {
        $this->resetValidation();
        $this->pickupLookupCode = '';
        $this->verifiedOrderId = null;
        $this->expectedPickupOrderId = $expectedOrderId;
        $this->pickupLookupError = null;
        $this->showPickupModal = true;
    }

    public function closePickupModal(): void
    {
        $this->showPickupModal = false;
        $this->pickupLookupCode = '';
        $this->verifiedOrderId = null;
        $this->expectedPickupOrderId = null;
        $this->pickupLookupError = null;
        $this->resetValidation();
    }

    public function lookupPickupOrder(): void
    {
        $orderNumber = app(OrderQrCodeService::class)->extractOrderNumber($this->pickupLookupCode);

        if ($orderNumber === null) {
            $this->verifiedOrderId = null;
            $this->pickupLookupError = 'Enter an order number (e.g., SDH-20261213-ABCD) or paste a Pickup QR payload.';

            return;
        }

        $order = Order::where('order_number', $orderNumber)->first();

        if (! $order) {
            $this->verifiedOrderId = null;
            $this->pickupLookupError = "No Seduh order found matching '{$orderNumber}'.";

            return;
        }

        if ($this->expectedPickupOrderId !== null && $order->id !== $this->expectedPickupOrderId) {
            $expectedNumber = Order::whereKey($this->expectedPickupOrderId)->value('order_number');
            $this->verifiedOrderId = null;
            $this->pickupLookupError = "Scanned code '{$order->order_number}' does not match selected order '{$expectedNumber}'.";

            return;
        }

        $this->verifiedOrderId = $order->id;
        $this->pickupLookupError = null;
    }

    public function openVerifiedInQueue(): void
    {
        if (! $this->verifiedOrderId) {
            return;
        }

        $orderId = $this->verifiedOrderId;
        $this->closePickupModal();
        $this->selectOrder($orderId);
    }

    public function completeVerifiedPickup(): void
    {
        abort_unless(Auth::user()?->can('manage-orders'), 403);

        if (! $this->verifiedOrderId) {
            return;
        }

        $guardError = null;
        $orderNumber = '';
        $userId = Auth::id();

        DB::transaction(function () use ($userId, &$guardError, &$orderNumber) {
            $order = Order::whereKey($this->verifiedOrderId)
                ->lockForUpdate()
                ->firstOrFail();

            $orderNumber = $order->order_number;

            if ($order->fulfillment_method !== FulfillmentMethod::Pickup) {
                $guardError = "{$orderNumber} is a Courier Delivery order and cannot be completed as Campus Pickup.";

                return;
            }

            if ($order->status !== OrderStatus::ReadyForPickup) {
                $guardError = "{$orderNumber} is currently {$order->status->label()}. Only orders in Ready for Pickup can be completed via pickup verification.";

                return;
            }

            $order->status = OrderStatus::Finished;
            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => OrderStatus::ReadyForPickup,
                'to_status' => OrderStatus::Finished,
                'changed_by' => $userId,
                'note' => 'Pickup verified and handed over via QR/code lookup.',
            ]);
        });

        if ($guardError !== null) {
            $this->pickupLookupError = $guardError;

            return;
        }

        $completedOrderId = $this->verifiedOrderId;
        $this->closePickupModal();
        $this->selectedOrderId = $completedOrderId;
        $this->targetStatus = '';
        $this->errorMessage = null;
        $this->statusMessage = "Pickup verified! Order {$orderNumber} marked as Finished.";
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(Auth::user()?->can('manage-orders'), 403);

        $orders = $this->filteredOrdersQuery()
            ->with(['user', 'pickupPoint', 'shipment', 'latestPayment'])
            ->withCount('items')
            ->get();

        $filename = 'seduh-orders-'.now()->format('Ymd-His').'.csv';

        return CsvExporter::stream($filename, function ($handle) use ($orders): void {
            fputcsv($handle, [
                'Order Number',
                'Placed At',
                'Customer Name',
                'Customer Email',
                'Fulfillment Method',
                'Pickup Booth / Courier',
                'Scheduled Pickup / Resi',
                'Status',
                'Payment Method',
                'Payment Status',
                'Item Count',
                'Subtotal (IDR)',
                'Discount (IDR)',
                'Shipping (IDR)',
                'Grand Total (IDR)',
            ]);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    CsvExporter::safeCell($order->order_number),
                    CsvExporter::safeCell($order->placed_at?->format('Y-m-d H:i:s') ?? ''),
                    CsvExporter::safeCell($order->user?->name ?? 'Guest'),
                    CsvExporter::safeCell($order->user?->email ?? ''),
                    CsvExporter::safeCell($order->fulfillment_method->label()),
                    CsvExporter::safeCell($order->pickupPoint?->name ?? ($order->shipment?->courier ?? '')),
                    CsvExporter::safeCell($order->pickupPoint
                        ? ($order->pickup_scheduled_at?->format('Y-m-d H:i') ?? '')
                        : ($order->shipment?->tracking_number ?? '')),
                    CsvExporter::safeCell($order->status->label()),
                    CsvExporter::safeCell($order->latestPayment?->paymentTypeLabel() ?? ''),
                    CsvExporter::safeCell($order->latestPayment?->transaction_status->label() ?? ''),
                    (int) $order->items_count,
                    (int) $order->subtotal,
                    (int) $order->discount_total,
                    (int) ($order->shipment?->shipping_cost ?? 0),
                    (int) $order->grand_total,
                ]);
            }
        });
    }

    public function transitionOrder(): void
    {
        abort_unless(Auth::user()?->can('manage-orders'), 403);

        if (! $this->selectedOrderId) {
            return;
        }

        $validated = $this->validate([
            'targetStatus' => ['required', 'string', Rule::in(array_map(fn (OrderStatus $s) => $s->value, OrderStatus::cases()))],
            'transitionNote' => ['nullable', 'string', 'max:255'],
        ]);

        $newStatus = OrderStatus::from($validated['targetStatus']);
        $note = trim($validated['transitionNote'] ?? '') ?: null;
        $userId = Auth::id();

        $guardError = null;
        $orderNumber = '';
        $transitionedFromStatus = null;

        $reconciler = app(OrderStockReconciler::class);

        DB::transaction(function () use ($newStatus, $note, $userId, $reconciler, &$guardError, &$orderNumber, &$transitionedFromStatus) {
            $order = Order::with(['items.productVariant', 'shipment'])
                ->whereKey($this->selectedOrderId)
                ->lockForUpdate()
                ->firstOrFail();

            $orderNumber = $order->order_number;

            if (
                $order->fulfillment_method === FulfillmentMethod::Pickup
                && $order->status === OrderStatus::ReadyForPickup
                && $newStatus === OrderStatus::Finished
            ) {
                $guardError = "Campus Pickup order {$orderNumber} must be verified via Verify Pickup QR before marking as Finished.";

                return;
            }

            if (! in_array($newStatus, $this->allowedNextStatuses($order), true)) {
                $guardError = "Transition from {$order->status->label()} to {$newStatus->label()} is not allowed for {$order->fulfillment_method->label()} orders.";

                return;
            }

            $oldStatus = $order->status;
            $transitionedFromStatus = $oldStatus;

            if ($oldStatus === OrderStatus::PendingPayment && $newStatus === OrderStatus::Paid) {
                $reconciler->commitReservedToSold($order, $userId);
            } elseif (
                $oldStatus === OrderStatus::PendingPayment
                && in_array($newStatus, [OrderStatus::Cancelled, OrderStatus::Expired], true)
            ) {
                $reconciler->releaseReserved($order);
            } elseif (
                in_array($oldStatus, [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::ReadyForPickup], true)
                && $newStatus === OrderStatus::Cancelled
            ) {
                $reconciler->restockCancelledPaidOrder($order, $userId);
            }

            $order->status = $newStatus;
            $order->save();

            if ($newStatus === OrderStatus::Shipped && $order->shipment && $order->shipment->shipped_at === null) {
                $order->shipment->update(['shipped_at' => now()]);
            }

            if ($newStatus === OrderStatus::Finished && $order->shipment && $order->shipment->delivered_at === null) {
                $order->shipment->update(['delivered_at' => now()]);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'changed_by' => $userId,
                'note' => $note,
            ]);
        });

        if ($guardError !== null) {
            $this->statusMessage = null;
            $this->errorMessage = $guardError;

            return;
        }

        $refreshed = Order::findOrFail($this->selectedOrderId);

        if ($transitionedFromStatus === OrderStatus::PendingPayment && $newStatus === OrderStatus::Paid) {
            OrderNotificationDispatcher::sendSafely($refreshed, new PaymentConfirmedNotification($refreshed));
        } elseif (in_array($newStatus, [OrderStatus::ReadyForPickup, OrderStatus::Shipped], true)) {
            OrderNotificationDispatcher::sendSafely($refreshed, new OrderFulfillmentUpdatedNotification($refreshed));
        }

        $nextAllowed = $this->allowedNextStatuses($refreshed);
        $this->targetStatus = $nextAllowed[0]->value ?? '';
        $this->transitionNote = '';
        $this->errorMessage = null;
        $this->statusMessage = "Order {$orderNumber} updated to {$newStatus->label()}.";
    }

    /**
     * @return list<OrderStatus>
     */
    private function allowedNextStatuses(Order $order): array
    {
        return match ($order->status) {
            OrderStatus::PendingPayment => [
                OrderStatus::Paid,
                OrderStatus::Cancelled,
                OrderStatus::Expired,
            ],
            OrderStatus::Paid => [
                OrderStatus::Processing,
                OrderStatus::Cancelled,
            ],
            OrderStatus::Processing => $order->fulfillment_method === FulfillmentMethod::Pickup
                ? [OrderStatus::ReadyForPickup, OrderStatus::Cancelled]
                : [OrderStatus::Shipped, OrderStatus::Cancelled],
            OrderStatus::ReadyForPickup => [
                OrderStatus::Cancelled,
            ],
            OrderStatus::Shipped => [
                OrderStatus::Finished,
            ],
            OrderStatus::Finished, OrderStatus::Cancelled, OrderStatus::Expired => [],
        };
    }

    private function filteredOrdersQuery(): Builder
    {
        return Order::query()
            ->when($this->statusFilter !== 'all', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->methodFilter !== 'all', fn ($q) => $q->where('fulfillment_method', $this->methodFilter))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('order_number', 'like', $term)
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term)
                            ->orWhere('phone', 'like', $term)
                            ->orWhereHas('info', fn ($iq) => $iq->where('phone_number', 'like', $term)));
                });
            })
            ->orderByDesc('placed_at')
            ->orderByDesc('id');
    }

    public function render()
    {
        app(ExpiredOrderReleaser::class)->release();

        $orders = $this->filteredOrdersQuery()
            ->with(['user.info', 'pickupPoint', 'shipment'])
            ->withCount('items')
            ->paginate(12, ['*'], 'ordersPage');

        $selectedOrder = $this->selectedOrderId
            ? Order::with(['user.info', 'pickupPoint', 'shipment', 'latestPayment', 'items', 'statusHistories.changer'])->find($this->selectedOrderId)
            : null;

        $verifiedOrder = $this->verifiedOrderId
            ? Order::with(['user.info', 'pickupPoint', 'shipment', 'latestPayment', 'items'])->find($this->verifiedOrderId)
            : null;

        $expectedPickupOrder = $this->expectedPickupOrderId
            ? Order::select(['id', 'order_number'])->find($this->expectedPickupOrderId)
            : null;

        $allowedTransitions = $selectedOrder ? $this->allowedNextStatuses($selectedOrder) : [];

        return view('livewire.operations.order-queue-manager', [
            'orders' => $orders,
            'selectedOrder' => $selectedOrder,
            'verifiedOrder' => $verifiedOrder,
            'expectedPickupOrder' => $expectedPickupOrder,
            'allowedTransitions' => $allowedTransitions,
            'statuses' => OrderStatus::cases(),
            'methods' => FulfillmentMethod::cases(),
        ]);
    }
}