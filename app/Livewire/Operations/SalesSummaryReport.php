<?php

namespace App\Livewire\Operations;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class SalesSummaryReport extends Component
{
    use WithPagination;

    public string $fromDate = '';

    public string $toDate = '';

    public string $scope = 'recognized';

    public function mount(): void
    {
        $this->fromDate = now()->subDays(29)->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');
    }

    public function updatedFromDate(): void
    {
        $this->resetPage('reportsPage');
    }

    public function updatedToDate(): void
    {
        $this->resetPage('reportsPage');
    }

    public function updatedScope(): void
    {
        $this->resetPage('reportsPage');
    }

    public function render()
    {
        $statuses = $this->scope === 'finished'
            ? [OrderStatus::Finished->value]
            : [
                OrderStatus::Paid->value,
                OrderStatus::Processing->value,
                OrderStatus::ReadyForPickup->value,
                OrderStatus::Shipped->value,
                OrderStatus::Finished->value,
            ];

        $start = $this->fromDate !== ''
            ? Carbon::parse($this->fromDate)->startOfDay()
            : now()->subDays(29)->startOfDay();

        $end = $this->toDate !== ''
            ? Carbon::parse($this->toDate)->endOfDay()
            : now()->endOfDay();

        $baseOrders = Order::query()
            ->whereIn('status', $statuses)
            ->whereBetween('placed_at', [$start, $end]);

        $orderCount = (clone $baseOrders)->count();
        $grossRevenue = (int) (clone $baseOrders)->sum('grand_total');
        $totalDiscounts = (int) (clone $baseOrders)->sum('discount_total');

        $orderIdsSubquery = (clone $baseOrders)->select('id');

        $estimatedCogs = (int) OrderItem::query()
            ->whereIn('order_id', $orderIdsSubquery)
            ->selectRaw('COALESCE(SUM(COALESCE(unit_cost, 0) * quantity), 0) as total_cogs')
            ->value('total_cogs');

        $unitsSold = (int) OrderItem::query()
            ->whereIn('order_id', $orderIdsSubquery)
            ->sum('quantity');

        $grossMargin = $grossRevenue - $estimatedCogs;
        $marginPercent = $grossRevenue > 0 ? round(($grossMargin / $grossRevenue) * 100, 1) : 0.0;

        $topVariants = OrderItem::query()
            ->whereIn('order_id', $orderIdsSubquery)
            ->selectRaw('sku, product_name, variant_label, SUM(quantity) as total_qty, SUM(unit_price * quantity) as total_revenue, SUM(COALESCE(unit_cost, 0) * quantity) as total_cogs')
            ->groupBy('sku', 'product_name', 'variant_label')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        $orders = (clone $baseOrders)
            ->with('user')
            ->withCount('items')
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'reportsPage');

        return view('livewire.operations.sales-summary-report', [
            'summary' => [
                'orders' => $orderCount,
                'units' => $unitsSold,
                'revenue' => $grossRevenue,
                'discounts' => $totalDiscounts,
                'cogs' => $estimatedCogs,
                'margin' => $grossMargin,
                'margin_percent' => $marginPercent,
            ],
            'topVariants' => $topVariants,
            'orders' => $orders,
        ]);
    }
}