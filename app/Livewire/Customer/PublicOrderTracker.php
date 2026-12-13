<?php

namespace App\Livewire\Customer;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\ExpiredOrderReleaser;
use App\Services\OrderQrCodeService;
use Livewire\Component;

class PublicOrderTracker extends Component
{
    public string $orderCode = '';

    public ?string $searchedCode = null;

    public ?string $errorMessage = null;

    public function mount(?string $initialOrderNumber = null): void
    {
        $clean = trim((string) ($initialOrderNumber ?? ''));

        if ($clean !== '') {
            $this->orderCode = $clean;
            $this->track();
        }
    }

    public function track(): void
    {
        $normalized = app(OrderQrCodeService::class)->extractOrderNumber($this->orderCode);

        if ($normalized === null) {
            $this->searchedCode = null;
            $this->errorMessage = 'Enter your Seduh order code (e.g., SDH-20261213-ABCD).';

            return;
        }

        $this->orderCode = $normalized;
        $this->searchedCode = $normalized;
        $this->errorMessage = null;
    }

    public function maskName(?string $name): string
    {
        $clean = trim((string) $name);
        if ($clean === '') {
            return 'Seduh Customer';
        }

        $parts = preg_split('/\s+/', $clean) ?: [];

        return collect($parts)
            ->map(fn (string $word): string => mb_substr($word, 0, 1).'***')
            ->implode(' ');
    }

    public function extractPublicRegion(?string $fullAddress): string
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', (string) $fullAddress))));

        foreach ($parts as $index => $part) {
            if (str_starts_with($part, 'Kota ') || str_starts_with($part, 'Kab. ')) {
                $regionParts = [$part];
                if (isset($parts[$index + 1]) && ! ctype_digit($parts[$index + 1])) {
                    $regionParts[] = $parts[$index + 1];
                }

                return implode(', ', $regionParts);
            }
        }

        return 'Indonesia Delivery';
    }

    /**
     * @return list<array{label: string, completed: bool, current: bool}>
     */
    private function buildSteps(Order $order): array
    {
        $isPickup = $order->fulfillment_method === FulfillmentMethod::Pickup;
        $finalLabel = $isPickup
            ? OrderStatus::ReadyForPickup->label()
            : OrderStatus::Shipped->label();

        $stageOrder = [
            OrderStatus::PendingPayment->value => 0,
            OrderStatus::Paid->value => 1,
            OrderStatus::Processing->value => 2,
            OrderStatus::ReadyForPickup->value => 3,
            OrderStatus::Shipped->value => 3,
            OrderStatus::Finished->value => 4,
        ];

        $currentIndex = $stageOrder[$order->status->value] ?? -1;

        $labels = [
            0 => OrderStatus::PendingPayment->label(),
            1 => OrderStatus::Paid->label(),
            2 => __('seduh.cart.stage_preparing'),
            3 => $finalLabel,
            4 => OrderStatus::Finished->label(),
        ];

        $steps = [];
        foreach ($labels as $idx => $label) {
            $steps[] = [
                'label' => $label,
                'completed' => $currentIndex >= $idx,
                'current' => $currentIndex === $idx,
            ];
        }

        return $steps;
    }

    public function render()
    {
        app(ExpiredOrderReleaser::class)->release();

        $order = $this->searchedCode
            ? Order::with(['user', 'pickupPoint', 'shipment', 'items', 'statusHistories'])
                ->where('order_number', $this->searchedCode)
                ->first()
            : null;

        return view('livewire.customer.public-order-tracker', [
            'order' => $order,
            'progressSteps' => $order ? $this->buildSteps($order) : [],
            'maskedBuyer' => $order ? $this->maskName($order->user?->name) : null,
            'publicDestination' => ($order && $order->shipment)
                ? $this->extractPublicRegion($order->shipment->full_address)
                : null,
        ]);
    }
}
