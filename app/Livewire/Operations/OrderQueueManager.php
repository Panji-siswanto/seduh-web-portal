<?php

namespace App\Livewire\Operations;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class OrderQueueManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $methodFilter = 'all';

    public ?int $selectedOrderId = null;

    public string $targetStatus = '';

    public string $transitionNote = '';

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

    public function transitionOrder(): void
    {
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

        DB::transaction(function () use ($newStatus, $note, $userId, &$guardError, &$orderNumber) {
            $order = Order::with(['items.productVariant', 'shipment'])
                ->whereKey($this->selectedOrderId)
                ->lockForUpdate()
                ->firstOrFail();

            $orderNumber = $order->order_number;

            if (! in_array($newStatus, $this->allowedNextStatuses($order), true)) {
                $guardError = "Transition from {$order->status->label()} to {$newStatus->label()} is not allowed for {$order->fulfillment_method->label()} orders.";

                return;
            }

            $oldStatus = $order->status;

            if ($oldStatus === OrderStatus::PendingPayment && $newStatus === OrderStatus::Paid) {
                foreach ($order->items as $item) {
                    $stockVariantId = $item->productVariant?->effectiveStockVariantId() ?? $item->product_variant_id;
                    $multiplier = $item->productVariant?->effectiveMultiplier() ?? 1;
                    $baseQty = $item->quantity * $multiplier;

                    $inventory = Inventory::where('product_variant_id', $stockVariantId)
                        ->lockForUpdate()
                        ->first();

                    if ($inventory) {
                        $release = min($inventory->quantity_reserved, $baseQty);
                        $inventory->quantity_reserved -= $release;
                        $inventory->quantity_on_hand -= $baseQty;
                        $inventory->save();
                    }

                    $reasonSuffix = $multiplier > 1 ? " ({$item->quantity}× {$item->sku}, {$multiplier} units each)" : '';

                    StockMovement::create([
                        'product_variant_id' => $stockVariantId,
                        'type' => StockMovementType::SaleOut,
                        'quantity_change' => -$baseQty,
                        'order_item_id' => $item->id,
                        'performed_by' => $userId,
                        'reason' => "Order {$order->order_number} confirmed paid{$reasonSuffix}",
                    ]);
                }
            } elseif (
                $oldStatus === OrderStatus::PendingPayment
                && in_array($newStatus, [OrderStatus::Cancelled, OrderStatus::Expired], true)
            ) {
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
            } elseif (
                in_array($oldStatus, [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::ReadyForPickup], true)
                && $newStatus === OrderStatus::Cancelled
            ) {
                foreach ($order->items as $item) {
                    $stockVariantId = $item->productVariant?->effectiveStockVariantId() ?? $item->product_variant_id;
                    $multiplier = $item->productVariant?->effectiveMultiplier() ?? 1;
                    $baseQty = $item->quantity * $multiplier;

                    $inventory = Inventory::where('product_variant_id', $stockVariantId)
                        ->lockForUpdate()
                        ->first();

                    if ($inventory) {
                        $inventory->quantity_on_hand += $baseQty;
                        $inventory->save();
                    }

                    $reasonSuffix = $multiplier > 1 ? " ({$item->quantity}× {$item->sku}, {$multiplier} units each)" : '';

                    StockMovement::create([
                        'product_variant_id' => $stockVariantId,
                        'type' => StockMovementType::ReturnIn,
                        'quantity_change' => $baseQty,
                        'order_item_id' => $item->id,
                        'performed_by' => $userId,
                        'reason' => "Order {$order->order_number} cancelled after payment{$reasonSuffix}",
                    ]);
                }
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
                OrderStatus::Finished,
                OrderStatus::Cancelled,
            ],
            OrderStatus::Shipped => [
                OrderStatus::Finished,
            ],
            OrderStatus::Finished, OrderStatus::Cancelled, OrderStatus::Expired => [],
        };
    }

    public function render()
    {
        $orders = Order::query()
            ->with(['user', 'pickupPoint', 'shipment'])
            ->withCount('items')
            ->when($this->statusFilter !== 'all', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->methodFilter !== 'all', fn ($q) => $q->where('fulfillment_method', $this->methodFilter))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('order_number', 'like', $term)
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $term)->orWhere('email', 'like', $term));
                });
            })
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'ordersPage');

        $selectedOrder = $this->selectedOrderId
            ? Order::with(['user', 'pickupPoint', 'shipment', 'items', 'statusHistories.changer'])->find($this->selectedOrderId)
            : null;

        $allowedTransitions = $selectedOrder ? $this->allowedNextStatuses($selectedOrder) : [];

        return view('livewire.operations.order-queue-manager', [
            'orders' => $orders,
            'selectedOrder' => $selectedOrder,
            'allowedTransitions' => $allowedTransitions,
            'statuses' => OrderStatus::cases(),
            'methods' => FulfillmentMethod::cases(),
        ]);
    }
}