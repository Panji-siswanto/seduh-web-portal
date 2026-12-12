<?php

namespace App\Livewire\Customer;

use App\Enums\OrderStatus;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Review;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class OrderHistory extends Component
{
    use WithPagination;

    public string $statusFilter = 'all';

    public bool $embedded = false;

    public ?int $selectedOrderId = null;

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

        $highlight = trim((string) request()->query('order', ''));

        if ($highlight !== '') {
            $match = Order::where('user_id', Auth::id())
                ->where('order_number', $highlight)
                ->value('id');

            if ($match) {
                $this->selectedOrderId = (int) $match;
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

    public function cancelUnpaidOrder(int $orderId): void
    {
        $userId = (int) Auth::id();
        $guardError = null;
        $orderNumber = '';

        DB::transaction(function () use ($orderId, $userId, &$guardError, &$orderNumber) {
            $order = Order::with('items.productVariant')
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

            foreach ($order->items as $item) {
                $stockVariantId = $item->productVariant?->effectiveStockVariantId() ?? $item->product_variant_id;
                $baseQty = $item->quantity * ($item->productVariant?->effectiveMultiplier() ?? 1);

                $inventory = Inventory::where('product_variant_id', $stockVariantId)
                    ->lockForUpdate()
                    ->first();

                if ($inventory && $inventory->quantity_reserved > 0) {
                    $inventory->quantity_reserved -= min($inventory->quantity_reserved, $baseQty);
                    $inventory->save();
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
        $orders = Order::where('user_id', Auth::id())
            ->with(['pickupPoint', 'shipment'])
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
                    'orderVouchers',
                    'items.review',
                    'items.productVariant',
                    'statusHistories.changer',
                ])
                ->find($this->selectedOrderId)
            : null;

        return view('livewire.customer.order-history', [
            'orders' => $orders,
            'selectedOrder' => $selectedOrder,
            'statuses' => OrderStatus::cases(),
        ]);
    }
}