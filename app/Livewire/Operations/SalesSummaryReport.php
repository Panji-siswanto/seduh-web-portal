<?php

namespace App\Livewire\Operations;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Restock;
use App\Models\RestockItem;
use App\Models\Shipment;
use App\Models\StockMovement;
use App\Services\InventoryCostService;
use App\Support\CsvExporter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesSummaryReport extends Component
{
    use WithPagination;

    public string $fromDate = '';

    public string $toDate = '';

    public string $scope = 'recognized';

    public ?string $activePreset = '30d';

    public function mount(): void
    {
        $this->fromDate = now()->subDays(29)->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');
        $this->activePreset = '30d';
    }

    public function applyPreset(string $preset): void
    {
        $today = now();
        $normalized = match ($preset) {
            'today', '7d', 'month' => $preset,
            default => '30d',
        };

        match ($normalized) {
            'today' => [
                $this->fromDate = $today->format('Y-m-d'),
                $this->toDate = $today->format('Y-m-d'),
            ],
            '7d' => [
                $this->fromDate = $today->copy()->subDays(6)->format('Y-m-d'),
                $this->toDate = $today->format('Y-m-d'),
            ],
            'month' => [
                $this->fromDate = $today->copy()->startOfMonth()->format('Y-m-d'),
                $this->toDate = $today->format('Y-m-d'),
            ],
            default => [
                $this->fromDate = $today->copy()->subDays(29)->format('Y-m-d'),
                $this->toDate = $today->format('Y-m-d'),
            ],
        };

        $this->activePreset = $normalized;
        $this->resetReportPagination();
    }

    public function updatedFromDate(): void
    {
        $this->activePreset = $this->detectPreset();
        $this->resetReportPagination();
    }

    public function updatedToDate(): void
    {
        $this->activePreset = $this->detectPreset();
        $this->resetReportPagination();
    }

    public function updatedScope(): void
    {
        $this->resetReportPagination();
    }

    private function detectPreset(): ?string
    {
        $today = now();
        $todayStr = $today->format('Y-m-d');

        if ($this->toDate !== $todayStr) {
            return null;
        }

        return match ($this->fromDate) {
            $todayStr => 'today',
            $today->copy()->subDays(6)->format('Y-m-d') => '7d',
            $today->copy()->subDays(29)->format('Y-m-d') => '30d',
            $today->copy()->startOfMonth()->format('Y-m-d') => 'month',
            default => null,
        };
    }

    public static function formatIdr(int $amount): string
    {
        return ($amount < 0 ? '-Rp ' : 'Rp ').number_format(abs($amount), 0, ',', '.');
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(Auth::user()?->can('view-sales-reports'), 403);

        $report = $this->buildReportData();
        $summary = $report['summary'];
        $poolWacMap = $report['poolWacMap'];
        $costService = app(InventoryCostService::class);

        $orders = (clone $report['baseOrders'])
            ->with(['user', 'shipment', 'items.productVariant:id,stock_source_variant_id,stock_multiplier'])
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->get();

        $restocks = (clone $report['baseRestocks'])
            ->with(['supplier', 'receiver', 'items.productVariant'])
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->get();

        $fromLabel = $report['start']->format('Ymd');
        $toLabel = $report['end']->format('Ymd');
        $filename = "seduh-sales-summary-{$fromLabel}-to-{$toLabel}.csv";

        $pools = $report['inventoryValuation']['pools'];

        return CsvExporter::stream($filename, function ($handle) use ($report, $summary, $orders, $restocks, $pools, $poolWacMap, $costService): void {
            fputcsv($handle, ['Seduh Sales Summary Report']);
            fputcsv($handle, [
                'Date From',
                $report['start']->format('Y-m-d'),
                '',
                'Scope',
                $this->scope === 'finished' ? 'Finished Only' : 'All Paid & Finished',
                '',
                'Orders',
                (int) $summary['orders'],
            ]);
            fputcsv($handle, [
                'Date To',
                $report['end']->format('Y-m-d'),
                '',
                'Units Sold',
                (int) $summary['units'],
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['--- Profit & Loss ---', '', '', '--- Cash Flow & Stock ---', '']);
            fputcsv($handle, ['Product Subtotal (IDR)', (int) $summary['subtotal_sales'], '', 'Cash Inflow (IDR)', (int) $summary['cash_inflow']]);
            fputcsv($handle, ['Promo Discounts (IDR)', (int) $summary['discounts'], '', 'Shipping In (IDR)', (int) $summary['shipping_collected']]);
            fputcsv($handle, ['Net Product Sales (IDR)', (int) $summary['net_product_sales'], '', 'Restock Outflow (IDR)', (int) $summary['restock_outflow']]);
            fputcsv($handle, ['Estimated COGS (IDR)', (int) $summary['cogs'], '', 'Courier Payout (IDR)', (int) $summary['shipping_outflow']]);
            fputcsv($handle, ['Gross Margin (IDR)', (int) $summary['margin'], '', 'Total Outflow (IDR)', (int) $summary['cash_outflow']]);
            fputcsv($handle, ['Gross Margin (%)', number_format((float) $summary['margin_percent'], 1, '.', ''), '', 'Net Cash Flow (IDR)', (int) $summary['net_cash_flow']]);
            fputcsv($handle, ['Waste Loss (IDR)', (int) $summary['waste_loss'], '', 'Stock On Hand (Units)', (int) $summary['inventory_units']]);
            fputcsv($handle, ['Operating Profit (IDR)', (int) $summary['operating_profit'], '', 'Inventory Asset (IDR)', (int) $summary['inventory_asset_value']]);
            fputcsv($handle, ['Operating Margin (%)', number_format((float) $summary['operating_margin_percent'], 1, '.', ''), '', 'Waste Units', (int) $summary['waste_units']]);
            fputcsv($handle, []);

            fputcsv($handle, ['Stock Pool Cost & Break-Even']);
            fputcsv($handle, [
                'SKU',
                'Product',
                'On Hand',
                'Sell Price',
                'Unit Cost',
                'Unit Margin',
                'Asset Value',
                'BEP Left (Units)',
            ]);

            foreach ($pools as $pool) {
                fputcsv($handle, [
                    CsvExporter::safeCell($pool['sku']),
                    CsvExporter::safeCell($pool['product_name']),
                    (int) $pool['on_hand'],
                    (int) $pool['price'],
                    $pool['wac'] !== null ? (int) $pool['wac'] : 0,
                    $pool['unit_margin'] !== null ? (int) $pool['unit_margin'] : 0,
                    (int) $pool['asset_value'],
                    (int) $pool['bep_units_left'],
                ]);
            }

            fputcsv($handle, [
                'TOTAL',
                '',
                (int) $summary['inventory_units'],
                '',
                '',
                '',
                (int) $summary['inventory_asset_value'],
                (int) $summary['pool_bep_units_total'],
            ]);
            fputcsv($handle, []);

            fputcsv($handle, [
                'Order Number',
                'Placed At',
                'Customer',
                'Fulfillment',
                'Status',
                'Units',
                'Net Product',
                'Shipping',
                'Discount',
                'Grand Total',
                'Est. COGS',
                'Est. Margin',
            ]);

            $totalOrderUnits = 0;
            $totalNetProduct = 0;
            $totalShipping = 0;
            $totalDiscount = 0;
            $totalGrandTotal = 0;
            $totalCogs = 0;
            $totalMargin = 0;

            foreach ($orders as $order) {
                $units = (int) $order->items->sum('quantity');
                $cogs = (int) $order->items->sum(
                    fn (OrderItem $item) => $costService->resolveOrderItemUnitCost($item, $poolWacMap) * (int) $item->quantity
                );
                $netProduct = max(0, (int) $order->subtotal - (int) $order->discount_total);
                $shippingCost = (int) ($order->shipment?->shipping_cost ?? 0);
                $margin = $netProduct - $cogs;

                $totalOrderUnits += $units;
                $totalNetProduct += $netProduct;
                $totalShipping += $shippingCost;
                $totalDiscount += (int) $order->discount_total;
                $totalGrandTotal += (int) $order->grand_total;
                $totalCogs += $cogs;
                $totalMargin += $margin;

                fputcsv($handle, [
                    CsvExporter::safeCell($order->order_number),
                    CsvExporter::safeCell($order->placed_at?->format('Y-m-d H:i:s') ?? ''),
                    CsvExporter::safeCell($order->user?->name ?? 'Customer'),
                    CsvExporter::safeCell($order->fulfillment_method->label()),
                    CsvExporter::safeCell($order->status->label()),
                    $units,
                    $netProduct,
                    $shippingCost,
                    (int) $order->discount_total,
                    (int) $order->grand_total,
                    $cogs,
                    $margin,
                ]);
            }

            fputcsv($handle, [
                'TOTAL',
                '',
                '',
                '',
                '',
                $totalOrderUnits,
                $totalNetProduct,
                $totalShipping,
                $totalDiscount,
                $totalGrandTotal,
                $totalCogs,
                $totalMargin,
            ]);

            fputcsv($handle, []);
            fputcsv($handle, ['Restock Outflow Batches']);
            fputcsv($handle, [
                'Reference No',
                'Received At',
                'Supplier',
                'Received By',
                'Units',
                'Outflow (IDR)',
                'Notes',
            ]);

            $totalRestockUnits = 0;
            $totalRestockOutflow = 0;

            foreach ($restocks as $restock) {
                $batchUnits = (int) $restock->items->sum('quantity');
                $batchOutflow = (int) $restock->items->sum(fn (RestockItem $item) => (int) $item->quantity * (int) $item->unit_cost);

                $totalRestockUnits += $batchUnits;
                $totalRestockOutflow += $batchOutflow;

                fputcsv($handle, [
                    CsvExporter::safeCell($restock->reference_no),
                    CsvExporter::safeCell($restock->received_at?->format('Y-m-d H:i:s') ?? ''),
                    CsvExporter::safeCell($restock->supplier?->name ?? 'Opening / In-House'),
                    CsvExporter::safeCell($restock->receiver?->name ?? 'Staff'),
                    $batchUnits,
                    $batchOutflow,
                    CsvExporter::safeCell($restock->notes ?? ''),
                ]);
            }

            fputcsv($handle, [
                'TOTAL',
                '',
                '',
                '',
                $totalRestockUnits,
                $totalRestockOutflow,
                '',
            ]);

            fputcsv($handle, []);
            fputcsv($handle, ['--- Financial Summary ---']);
            fputcsv($handle, ['P&L Status', $summary['pnl_status'], '', 'Cash Flow Status', $summary['cash_flow_status']]);
            fputcsv($handle, ['Operating Profit (IDR)', (int) $summary['operating_profit'], '', 'Net Cash Flow (IDR)', (int) $summary['net_cash_flow']]);
            fputcsv($handle, ['Operating Margin (%)', number_format((float) $summary['operating_margin_percent'], 1, '.', ''), '', 'Inventory Asset (IDR)', (int) $summary['inventory_asset_value']]);
            fputcsv($handle, ['Cash To BEP (IDR)', (int) $summary['bep_cash_left'], '', 'Net Position (IDR)', (int) $summary['net_position']]);
            fputcsv($handle, ['BEP Progress (%)', number_format((float) $summary['bep_progress_percent'], 1, '.', ''), '', 'Units Left to BEP', (int) $summary['bep_units_left']]);
        });
    }

    private function resetReportPagination(): void
    {
        $this->resetPage('reportsPage');
        $this->resetPage('restockReportPage');
    }

    /**
     * @return array{
     *     start: Carbon,
     *     end: Carbon,
     *     baseOrders: Builder<Order>,
     *     baseRestocks: Builder<Restock>,
     *     poolWacMap: array<int, int>,
     *     topVariants: Collection<int, array<string, int|string|float>>,
     *     inventoryValuation: array<string, mixed>,
     *     summary: array<string, int|float>
     * }
     */
    private function buildReportData(): array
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

        $costService = app(InventoryCostService::class);
        $poolWacMap = $costService->poolWeightedAverageCostMap();

        $baseOrders = Order::query()
            ->whereIn('status', $statuses)
            ->whereBetween('placed_at', [$start, $end]);

        $orderCount = (clone $baseOrders)->count();
        $subtotalSales = (int) (clone $baseOrders)->sum('subtotal');
        $totalDiscounts = (int) (clone $baseOrders)->sum('discount_total');
        $netProductSales = max(0, $subtotalSales - $totalDiscounts);
        $cashInflow = (int) (clone $baseOrders)->sum('grand_total');

        $orderIdsSubquery = (clone $baseOrders)->select('id');

        $orderTotalsById = (clone $baseOrders)
            ->get(['id', 'subtotal', 'discount_total'])
            ->keyBy('id');

        $shippingCollected = (int) Shipment::query()
            ->whereIn('order_id', $orderIdsSubquery)
            ->sum('shipping_cost');

        $orderItems = OrderItem::query()
            ->whereIn('order_id', $orderIdsSubquery)
            ->with('productVariant:id,stock_source_variant_id,stock_multiplier')
            ->get();

        $unitsSold = 0;
        $estimatedCogs = 0;
        $missingCostItems = 0;
        $variantBuckets = [];
        $poolNetSales = [];

        foreach ($orderItems as $item) {
            $qty = (int) $item->quantity;
            $lineRevenue = (int) $item->unit_price * $qty;
            $resolvedCost = $costService->resolveOrderItemUnitCost($item, $poolWacMap);
            $lineCogs = $resolvedCost * $qty;

            if ($item->unit_cost === null && $resolvedCost === 0) {
                $missingCostItems++;
            }

            $unitsSold += $qty;
            $estimatedCogs += $lineCogs;

            if ($item->productVariant !== null) {
                $orderRow = $orderTotalsById->get($item->order_id);
                $orderSubtotal = max(0, (int) ($orderRow?->subtotal ?? 0));
                $orderNet = max(0, $orderSubtotal - (int) ($orderRow?->discount_total ?? 0));
                $lineNet = $orderSubtotal > 0
                    ? (int) round($lineRevenue * ($orderNet / $orderSubtotal))
                    : $lineRevenue;

                $poolId = $item->productVariant->effectiveStockVariantId();
                $poolNetSales[$poolId] = ($poolNetSales[$poolId] ?? 0) + $lineNet;
            }

            $bucketKey = $item->sku.'|'.$item->product_name.'|'.$item->variant_label;
            if (! isset($variantBuckets[$bucketKey])) {
                $variantBuckets[$bucketKey] = [
                    'sku' => $item->sku,
                    'product_name' => $item->product_name,
                    'variant_label' => $item->variant_label,
                    'total_qty' => 0,
                    'total_revenue' => 0,
                    'total_cogs' => 0,
                ];
            }

            $variantBuckets[$bucketKey]['total_qty'] += $qty;
            $variantBuckets[$bucketKey]['total_revenue'] += $lineRevenue;
            $variantBuckets[$bucketKey]['total_cogs'] += $lineCogs;
        }

        $topVariants = collect(array_values($variantBuckets))
            ->map(function (array $row): array {
                $rev = (int) $row['total_revenue'];
                $cogs = (int) $row['total_cogs'];
                $margin = $rev - $cogs;

                return [
                    ...$row,
                    'total_margin' => $margin,
                    'margin_percent' => $rev > 0 ? round(($margin / $rev) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc(fn (array $row) => [$row['total_qty'], $row['total_revenue']])
            ->take(10)
            ->values();

        $grossMargin = $netProductSales - $estimatedCogs;
        $marginPercent = $netProductSales > 0 ? round(($grossMargin / $netProductSales) * 100, 1) : 0.0;

        $wasteMovements = StockMovement::query()
            ->where('type', StockMovementType::Waste)
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $wasteUnits = 0;
        $wasteLoss = 0;
        foreach ($wasteMovements as $movement) {
            $qty = abs((int) $movement->quantity_change);
            $unitCost = $poolWacMap[(int) $movement->product_variant_id] ?? 0;
            $wasteUnits += $qty;
            $wasteLoss += $qty * $unitCost;
        }

        $operatingProfit = $grossMargin - $wasteLoss;
        $operatingMarginPercent = $netProductSales > 0 ? round(($operatingProfit / $netProductSales) * 100, 1) : 0.0;

        $baseRestocks = Restock::query()
            ->whereBetween('received_at', [$start, $end]);

        $restockBatches = (clone $baseRestocks)->count();
        $restockIdsSubquery = (clone $baseRestocks)->select('id');

        $restockTotals = RestockItem::query()
            ->whereIn('restock_id', $restockIdsSubquery)
            ->selectRaw('COALESCE(SUM(quantity), 0) as total_units, COALESCE(SUM(quantity * unit_cost), 0) as total_outflow')
            ->first();

        $poolRestockOutflows = RestockItem::query()
            ->whereIn('restock_id', $restockIdsSubquery)
            ->selectRaw('product_variant_id, COALESCE(SUM(quantity * unit_cost), 0) as total_outflow')
            ->groupBy('product_variant_id')
            ->pluck('total_outflow', 'product_variant_id');

        $restockUnits = (int) ($restockTotals?->total_units ?? 0);
        $restockOutflow = (int) ($restockTotals?->total_outflow ?? 0);
        $shippingOutflow = $shippingCollected;
        $cashOutflow = $restockOutflow + $shippingOutflow;
        $netCashFlow = $cashInflow - $cashOutflow;

        $inventoryValuation = $costService->inventoryAssetValuation($poolWacMap);
        $inventoryAssetValue = (int) $inventoryValuation['total_value'];

        $sumPoolBepCashLeft = 0;
        $sumPoolBepUnitsLeft = 0;
        $weightedPriceNumerator = 0;
        $weightedPriceDenominator = 0;
        $enrichedPools = [];

        foreach ($inventoryValuation['pools'] as $pool) {
            $vid = (int) $pool['variant_id'];
            $price = (int) $pool['price'];
            $onHand = (int) $pool['on_hand'];
            $poolOutflow = (int) ($poolRestockOutflows[$vid] ?? 0);
            $poolNetSale = (int) ($poolNetSales[$vid] ?? 0);
            $poolBepCashLeft = max(0, $poolOutflow - $poolNetSale);
            $poolBepUnitsLeft = ($poolBepCashLeft > 0 && $price > 0)
                ? (int) ceil($poolBepCashLeft / $price)
                : 0;

            $sumPoolBepCashLeft += $poolBepCashLeft;
            $sumPoolBepUnitsLeft += $poolBepUnitsLeft;

            if ($onHand > 0 && $price > 0) {
                $weightedPriceNumerator += $onHand * $price;
                $weightedPriceDenominator += $onHand;
            }

            $enrichedPools[] = [
                ...$pool,
                'period_restock_outflow' => $poolOutflow,
                'period_net_sales' => $poolNetSale,
                'bep_cash_left' => $poolBepCashLeft,
                'bep_units_left' => $poolBepUnitsLeft,
            ];
        }

        $inventoryValuation['pools'] = $enrichedPools;

        $bepCashLeft = max(0, -$netCashFlow);
        $bepProgressPercent = $restockOutflow > 0
            ? min(100.0, round(($netProductSales / $restockOutflow) * 100, 1))
            : ($netProductSales > 0 ? 100.0 : 0.0);

        if ($bepCashLeft <= 0) {
            $bepUnitsLeft = 0;
        } elseif ($sumPoolBepCashLeft === $bepCashLeft) {
            $bepUnitsLeft = $sumPoolBepUnitsLeft;
        } else {
            $weightedAvgPrice = $weightedPriceDenominator > 0
                ? ($weightedPriceNumerator / $weightedPriceDenominator)
                : 0;
            $bepUnitsLeft = $weightedAvgPrice > 0 ? (int) ceil($bepCashLeft / $weightedAvgPrice) : 0;
        }

        $pnlStatus = match (true) {
            $operatingProfit > 0 => 'PROFIT',
            $operatingProfit < 0 => 'LOSS',
            $orderCount === 0 && $wasteLoss === 0 => 'NO SALES',
            default => 'BREAK-EVEN',
        };

        $cashFlowStatus = match (true) {
            $netCashFlow > 0 => 'SURPLUS',
            $netCashFlow < 0 && $inventoryAssetValue > 0 => 'STOCK-UP',
            $netCashFlow < 0 => 'DEFICIT',
            default => 'BREAK-EVEN',
        };

        $netPosition = $netCashFlow + $inventoryAssetValue;

        return [
            'start' => $start,
            'end' => $end,
            'baseOrders' => $baseOrders,
            'baseRestocks' => $baseRestocks,
            'poolWacMap' => $poolWacMap,
            'topVariants' => $topVariants,
            'inventoryValuation' => $inventoryValuation,
            'summary' => [
                'orders' => $orderCount,
                'units' => $unitsSold,
                'subtotal_sales' => $subtotalSales,
                'discounts' => $totalDiscounts,
                'net_product_sales' => $netProductSales,
                'shipping_collected' => $shippingCollected,
                'cash_inflow' => $cashInflow,
                'revenue' => $netProductSales,
                'cogs' => $estimatedCogs,
                'margin' => $grossMargin,
                'margin_percent' => $marginPercent,
                'waste_units' => $wasteUnits,
                'waste_loss' => $wasteLoss,
                'operating_profit' => $operatingProfit,
                'operating_margin_percent' => $operatingMarginPercent,
                'restock_batches' => $restockBatches,
                'restock_units' => $restockUnits,
                'restock_outflow' => $restockOutflow,
                'shipping_outflow' => $shippingOutflow,
                'cash_outflow' => $cashOutflow,
                'net_cash_flow' => $netCashFlow,
                'inventory_units' => (int) $inventoryValuation['total_units'],
                'inventory_asset_value' => $inventoryAssetValue,
                'missing_cost_items' => $missingCostItems,
                'pnl_status' => $pnlStatus,
                'cash_flow_status' => $cashFlowStatus,
                'net_position' => $netPosition,
                'bep_cash_left' => $bepCashLeft,
                'bep_progress_percent' => $bepProgressPercent,
                'bep_units_left' => $bepUnitsLeft,
                'pool_bep_units_total' => $sumPoolBepUnitsLeft,
            ],
        ];
    }

    public function render()
    {
        $report = $this->buildReportData();
        $poolWacMap = $report['poolWacMap'];
        $costService = app(InventoryCostService::class);

        $orders = (clone $report['baseOrders'])
            ->with(['user', 'shipment', 'items.productVariant:id,stock_source_variant_id,stock_multiplier'])
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'reportsPage');

        $orders->through(function (Order $order) use ($costService, $poolWacMap): Order {
            $netProduct = max(0, (int) $order->subtotal - (int) $order->discount_total);
            $shippingCost = (int) ($order->shipment?->shipping_cost ?? 0);
            $cogs = (int) $order->items->sum(
                fn (OrderItem $item) => $costService->resolveOrderItemUnitCost($item, $poolWacMap) * (int) $item->quantity
            );

            $order->setAttribute('report_units', (int) $order->items->sum('quantity'));
            $order->setAttribute('report_net_product', $netProduct);
            $order->setAttribute('report_shipping_cost', $shippingCost);
            $order->setAttribute('report_cogs', $cogs);
            $order->setAttribute('report_margin', $netProduct - $cogs);

            return $order;
        });

        $restocks = (clone $report['baseRestocks'])
            ->with(['supplier', 'receiver', 'items.productVariant.product'])
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate(8, ['*'], 'restockReportPage');

        return view('livewire.operations.sales-summary-report', [
            'summary' => $report['summary'],
            'topVariants' => $report['topVariants'],
            'inventoryPools' => $report['inventoryValuation']['pools'],
            'orders' => $orders,
            'restocks' => $restocks,
        ]);
    }
}
