<?php

namespace App\Livewire\Operations;

use App\Enums\OrderStatus;
use App\Models\OrderStatusHistory;
use App\Models\Shipment;
use App\Notifications\OrderFulfillmentUpdatedNotification;
use App\Services\OrderNotificationDispatcher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ShipmentManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $stageFilter = 'all';

    public bool $showModal = false;

    public ?int $editingShipmentId = null;

    public string $editingOrderNumber = '';

    public string $courier = '';

    public string $service = '';

    public string $tracking_number = '';

    public int $shipping_cost = 0;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage('shipmentsPage');
    }

    public function updatedStageFilter(): void
    {
        $this->resetPage('shipmentsPage');
    }

    public function openEditModal(int $shipmentId): void
    {
        $shipment = Shipment::with('order')->findOrFail($shipmentId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->editingShipmentId = $shipment->id;
        $this->editingOrderNumber = $shipment->order?->order_number ?? '#'.$shipment->order_id;
        $this->courier = $shipment->courier;
        $this->service = $shipment->service ?? '';
        $this->tracking_number = $shipment->tracking_number ?? '';
        $this->shipping_cost = $shipment->shipping_cost;
        $this->showModal = true;
    }

    public function saveShipment(): void
    {
        $this->tracking_number = strtoupper(trim($this->tracking_number));

        $validated = $this->validate([
            'courier' => ['required', 'string', 'max:30'],
            'service' => ['nullable', 'string', 'max:50'],
            'tracking_number' => ['nullable', 'string', 'max:60'],
            'shipping_cost' => ['required', 'integer', 'min:0'],
        ]);

        Shipment::findOrFail($this->editingShipmentId)->update([
            'courier' => trim($validated['courier']),
            'service' => trim($validated['service'] ?? '') ?: null,
            'tracking_number' => $validated['tracking_number'] !== '' ? $validated['tracking_number'] : null,
            'shipping_cost' => (int) $validated['shipping_cost'],
        ]);

        $this->showModal = false;
        $this->errorMessage = null;
        $this->statusMessage = "Shipment details saved for {$this->editingOrderNumber}.";
    }

    public function markDispatched(int $shipmentId): void
    {
        $userId = Auth::id();
        $guardError = null;
        $orderNumber = '';
        $dispatchedOrderId = null;

        DB::transaction(function () use ($shipmentId, $userId, &$guardError, &$orderNumber, &$dispatchedOrderId) {
            $shipment = Shipment::with('order')->whereKey($shipmentId)->lockForUpdate()->firstOrFail();
            $orderNumber = $shipment->order?->order_number ?? '#'.$shipment->order_id;

            if (trim((string) $shipment->tracking_number) === '') {
                $guardError = "Enter a tracking number (resi) for {$orderNumber} before marking dispatched.";

                return;
            }

            if ($shipment->shipped_at === null) {
                $shipment->shipped_at = now();
                $shipment->save();
            }

            if (
                $shipment->order
                && in_array($shipment->order->status, [OrderStatus::Paid, OrderStatus::Processing], true)
            ) {
                $oldStatus = $shipment->order->status;
                $shipment->order->status = OrderStatus::Shipped;
                $shipment->order->save();
                $dispatchedOrderId = $shipment->order->id;

                OrderStatusHistory::create([
                    'order_id' => $shipment->order->id,
                    'from_status' => $oldStatus,
                    'to_status' => OrderStatus::Shipped,
                    'changed_by' => $userId,
                    'note' => "Dispatched via {$shipment->courier} · Resi {$shipment->tracking_number}",
                ]);
            }
        });

        if ($guardError !== null) {
            $this->statusMessage = null;
            $this->errorMessage = $guardError;

            return;
        }

        if ($dispatchedOrderId !== null) {
            $shippedOrder = \App\Models\Order::find($dispatchedOrderId);
            if ($shippedOrder) {
                OrderNotificationDispatcher::sendSafely($shippedOrder, new OrderFulfillmentUpdatedNotification($shippedOrder));
            }
        }

        $this->errorMessage = null;
        $this->statusMessage = "Shipment for {$orderNumber} marked as dispatched.";
    }

    public function markDelivered(int $shipmentId): void
    {
        $userId = Auth::id();
        $guardError = null;
        $orderNumber = '';

        DB::transaction(function () use ($shipmentId, $userId, &$guardError, &$orderNumber) {
            $shipment = Shipment::with('order')->whereKey($shipmentId)->lockForUpdate()->firstOrFail();
            $orderNumber = $shipment->order?->order_number ?? '#'.$shipment->order_id;

            if ($shipment->shipped_at === null) {
                $guardError = "Mark {$orderNumber} as dispatched before recording delivery.";

                return;
            }

            if ($shipment->delivered_at === null) {
                $shipment->delivered_at = now();
                $shipment->save();
            }

            if ($shipment->order && $shipment->order->status === OrderStatus::Shipped) {
                $shipment->order->status = OrderStatus::Finished;
                $shipment->order->save();

                OrderStatusHistory::create([
                    'order_id' => $shipment->order->id,
                    'from_status' => OrderStatus::Shipped,
                    'to_status' => OrderStatus::Finished,
                    'changed_by' => $userId,
                    'note' => $shipment->tracking_number ? "Shipment delivered · Resi {$shipment->tracking_number}" : 'Shipment delivered.',
                ]);
            }
        });

        if ($guardError !== null) {
            $this->statusMessage = null;
            $this->errorMessage = $guardError;

            return;
        }

        $this->errorMessage = null;
        $this->statusMessage = "Shipment for {$orderNumber} marked as delivered.";
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function render()
    {
        $shipments = Shipment::query()
            ->with(['order.user'])
            ->when($this->stageFilter === 'awaiting', fn ($q) => $q->whereNull('shipped_at'))
            ->when($this->stageFilter === 'in_transit', fn ($q) => $q->whereNotNull('shipped_at')->whereNull('delivered_at'))
            ->when($this->stageFilter === 'delivered', fn ($q) => $q->whereNotNull('delivered_at'))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('tracking_number', 'like', $term)
                        ->orWhere('courier', 'like', $term)
                        ->orWhere('recipient_name', 'like', $term)
                        ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', $term));
                });
            })
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'shipmentsPage');

        return view('livewire.operations.shipment-manager', [
            'shipments' => $shipments,
        ]);
    }
}
