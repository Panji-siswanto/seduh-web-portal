@php
    $formatIdr = fn (int $amount): string => \App\Livewire\Operations\SalesSummaryReport::formatIdr($amount);
@endphp

<div class="space-y-6">
    {{-- Filter Bar & Quick Date Presets --}}
    <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 w-full xl:max-w-2xl">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-600 mb-1">From Date</label>
                <input type="date"
                       wire:model.live="fromDate"
                       class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-600 mb-1">To Date</label>
                <input type="date"
                       wire:model.live="toDate"
                       class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-600 mb-1">Order Scope</label>
                <select wire:model.live="scope"
                        class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                    <option value="recognized">All Paid &amp; Finished</option>
                    <option value="finished">Finished Only</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between xl:justify-end gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['today' => 'Today', '7d' => '7D', '30d' => '30D', 'month' => 'This Month'] as $presetKey => $presetLabel)
                    @php
                        $isPresetActive = $activePreset === $presetKey;
                    @endphp
                    <button type="button"
                            wire:click="applyPreset('{{ $presetKey }}')"
                            aria-pressed="{{ $isPresetActive ? 'true' : 'false' }}"
                            class="px-3 py-1.5 rounded-lg border text-[11px] font-bold uppercase tracking-wider transition {{ $isPresetActive ? 'bg-coffee-900 text-cream-50 border-coffee-900 shadow-sm' : 'border-coffee-300 bg-white text-coffee-800 hover:bg-cream-100' }}">
                        {{ $presetLabel }}
                    </button>
                @endforeach
            </div>

            <button type="button"
                    wire:click="exportCsv"
                    class="px-4 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition shrink-0">
                Export CSV
            </button>
        </div>
    </div>

    @if ($summary['missing_cost_items'] > 0)
        <div class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900">
            <strong>Cost Basis Notice:</strong> {{ $summary['missing_cost_items'] }} sold line item(s) currently have no restock cost batch on record (<span class="font-mono">Rp 0</span> cost assumed). Record a restock batch in <strong>Suppliers &amp; Restocks</strong> so Weighted Average Cost (WAC) populates automatically.
        </div>
    @endif

    {{-- Section 1: Profit & Loss (Accrual Unit Economics) --}}
    <div class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-1 px-1">
            <h2 class="font-serif text-xl font-bold text-coffee-950">Profit &amp; Loss (Product Margin)</h2>
            <p class="text-xs text-coffee-600">Excludes pass-through courier shipping &amp; unpaid/cancelled orders</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Net Product Sales</p>
                <p class="font-serif text-3xl font-bold text-coffee-950 mt-2">{{ $formatIdr((int) $summary['net_product_sales']) }}</p>
                <p class="text-xs text-coffee-600 mt-1">
                    {{ $summary['orders'] }} orders &middot; {{ number_format((int) $summary['units']) }} units
                    @if ($summary['discounts'] > 0)
                        &middot; Discounts: {{ $formatIdr((int) $summary['discounts']) }}
                    @endif
                </p>
            </div>

            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Estimated COGS (HPP)</p>
                <p class="font-serif text-3xl font-bold text-coffee-950 mt-2">{{ $formatIdr((int) $summary['cogs']) }}</p>
                <p class="text-xs text-coffee-600 mt-1">Weighted Avg Cost across restocks</p>
            </div>

            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Gross Profit (Margin)</p>
                <p class="font-serif text-3xl font-bold {{ $summary['margin'] >= 0 ? 'text-seaweed-700' : 'text-red-700' }} mt-2">{{ $formatIdr((int) $summary['margin']) }}</p>
                <p class="text-xs text-coffee-600 mt-1">{{ number_format((float) $summary['margin_percent'], 1) }}% product margin rate</p>
            </div>

            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Operating Profit</p>
                <p class="font-serif text-3xl font-bold {{ $summary['operating_profit'] >= 0 ? 'text-seaweed-700' : 'text-red-700' }} mt-2">{{ $formatIdr((int) $summary['operating_profit']) }}</p>
                <p class="text-xs text-coffee-600 mt-1">
                    After {{ $formatIdr((int) $summary['waste_loss']) }} waste ({{ number_format((int) $summary['waste_units']) }} units)
                </p>
            </div>
        </div>
    </div>

    {{-- Section 2: Cash Flow (Inflow vs Outflow) & Inventory Asset Value --}}
    <div class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-1 px-1">
            <h2 class="font-serif text-xl font-bold text-coffee-950">Cash Flow &amp; Stock Asset Valuation</h2>
            <p class="text-xs text-coffee-600">Tracks actual cash moving in (sales + shipping) vs. out (restock batches + courier payout)</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Cash Inflow</p>
                <p class="font-serif text-3xl font-bold text-coffee-950 mt-2">{{ $formatIdr((int) $summary['cash_inflow']) }}</p>
                <p class="text-xs text-coffee-600 mt-1">
                    Products {{ $formatIdr((int) $summary['net_product_sales']) }} + Shipping {{ $formatIdr((int) $summary['shipping_collected']) }}
                </p>
            </div>

            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Cash Outflow</p>
                <p class="font-serif text-3xl font-bold text-coffee-950 mt-2">{{ $formatIdr((int) $summary['cash_outflow']) }}</p>
                <p class="text-xs text-coffee-600 mt-1">
                    Restocks {{ $formatIdr((int) $summary['restock_outflow']) }} + Courier {{ $formatIdr((int) $summary['shipping_outflow']) }}
                </p>
            </div>

            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Net Cash Flow</p>
                <p class="font-serif text-3xl font-bold {{ $summary['net_cash_flow'] >= 0 ? 'text-seaweed-700' : 'text-amber-700' }} mt-2">{{ $formatIdr((int) $summary['net_cash_flow']) }}</p>
                <p class="text-xs text-coffee-600 mt-1">
                    {{ $summary['restock_batches'] }} restock batch(es) &middot; {{ number_format((int) $summary['restock_units']) }} units bought
                </p>
            </div>

            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Inventory Asset Value</p>
                <p class="font-serif text-3xl font-bold text-coffee-950 mt-2">{{ $formatIdr((int) $summary['inventory_asset_value']) }}</p>
                <p class="text-xs text-coffee-600 mt-1">
                    {{ number_format((int) $summary['inventory_units']) }} base units on hand @ WAC
                </p>
            </div>
        </div>
    </div>

    {{-- Section 3: Pool WAC, Unit Margin & Break-Even --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-coffee-200">
            <h3 class="font-serif text-2xl font-bold text-coffee-950">Stock Pool Unit Cost &amp; Break-Even Basis</h3>
            <p class="text-xs text-coffee-600">Weighted Average Cost, unit margin, unsold stock value, and units left to sell to recover period restock cost</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-left text-xs font-bold uppercase tracking-wider text-coffee-700">
                    <tr>
                        <th class="px-5 py-3.5">Stock Pool (SKU)</th>
                        <th class="px-4 py-3.5 text-center">On Hand</th>
                        <th class="px-4 py-3.5 text-right">Sell Price</th>
                        <th class="px-4 py-3.5 text-right">Unit Cost (WAC)</th>
                        <th class="px-4 py-3.5 text-right">Unit Margin</th>
                        <th class="px-4 py-3.5 text-right">Asset Value</th>
                        <th class="px-5 py-3.5 text-right">BEP Left</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($inventoryPools as $pool)
                        <tr class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-coffee-950">{{ $pool['product_name'] }}</p>
                                <p class="text-xs text-coffee-600"><span class="font-mono">{{ $pool['sku'] }}</span> &middot; {{ $pool['variant_label'] }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-center font-bold text-coffee-950">{{ number_format((int) $pool['on_hand']) }}</td>
                            <td class="px-4 py-3.5 text-right text-coffee-900">{{ $formatIdr((int) $pool['price']) }}</td>
                            <td class="px-4 py-3.5 text-right text-coffee-900">
                                {{ $pool['wac'] !== null ? $formatIdr((int) $pool['wac']) : 'Not seeded' }}
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                @if ($pool['unit_margin'] !== null)
                                    <span class="font-bold {{ $pool['unit_margin'] >= 0 ? 'text-seaweed-700' : 'text-red-700' }}">
                                        {{ $formatIdr((int) $pool['unit_margin']) }}
                                    </span>
                                    @if ($pool['margin_percent'] !== null)
                                        <span class="block text-[11px] text-coffee-500">{{ number_format((float) $pool['margin_percent'], 1) }}%</span>
                                    @endif
                                @else
                                    <span class="text-coffee-500">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right font-bold text-coffee-950">
                                {{ $formatIdr((int) $pool['asset_value']) }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($pool['bep_units_left'] > 0)
                                    <span class="font-bold text-amber-800">{{ number_format((int) $pool['bep_units_left']) }} units</span>
                                    <span class="block text-[11px] text-coffee-500">{{ $formatIdr((int) $pool['bep_cash_left']) }} left</span>
                                @elseif ($pool['period_restock_outflow'] > 0)
                                    <span class="px-2.5 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-xs font-bold">Reached</span>
                                @else
                                    <span class="text-xs text-coffee-500">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-coffee-600">No independent stock pools found.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if (count($inventoryPools) > 0)
                    <tfoot class="bg-cream-200/60 border-t border-coffee-300 text-xs font-bold text-coffee-950">
                        <tr>
                            <td class="px-5 py-3.5 uppercase tracking-wider">Total Inventory &amp; BEP</td>
                            <td class="px-4 py-3.5 text-center">{{ number_format((int) $summary['inventory_units']) }}</td>
                            <td colspan="3" class="px-4 py-3.5 text-right text-coffee-600 font-normal">Valued at pool WAC</td>
                            <td class="px-4 py-3.5 text-right">{{ $formatIdr((int) $summary['inventory_asset_value']) }}</td>
                            <td class="px-5 py-3.5 text-right {{ $summary['pool_bep_units_total'] > 0 ? 'text-amber-800' : 'text-seaweed-700' }}">
                                {{ number_format((int) $summary['pool_bep_units_total']) }} units
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Section 4: Top-Selling Variants --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-coffee-200">
            <h3 class="font-serif text-2xl font-bold text-coffee-950">Top-Selling Variants</h3>
            <p class="text-xs text-coffee-600">Ranked by units sold within the selected date window</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-left text-xs font-bold uppercase tracking-wider text-coffee-700">
                    <tr>
                        <th class="px-5 py-3.5">
                            <span class="inline-flex items-center gap-1 cursor-help"
                                  title="SKU (Stock Keeping Unit): Unique internal item code used to identify each variant in stock and orders.">
                                SKU &amp; Variant
                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-coffee-200/80 text-coffee-700 text-[10px] font-bold">?</span>
                            </span>
                        </th>
                        <th class="px-4 py-3.5 text-center">Units Sold</th>
                        <th class="px-4 py-3.5 text-right">Item Sales</th>
                        <th class="px-4 py-3.5 text-right">Est. COGS</th>
                        <th class="px-5 py-3.5 text-right">Est. Margin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($topVariants as $variant)
                        <tr class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-coffee-950">{{ $variant['product_name'] }}</p>
                                <p class="text-xs text-coffee-600"><span class="font-mono">{{ $variant['sku'] }}</span> &middot; {{ $variant['variant_label'] }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-center font-bold text-coffee-950">{{ number_format((int) $variant['total_qty']) }}</td>
                            <td class="px-4 py-3.5 text-right text-coffee-900">{{ $formatIdr((int) $variant['total_revenue']) }}</td>
                            <td class="px-4 py-3.5 text-right text-coffee-600">{{ $formatIdr((int) $variant['total_cogs']) }}</td>
                            <td class="px-5 py-3.5 text-right font-bold {{ $variant['total_margin'] >= 0 ? 'text-seaweed-700' : 'text-red-700' }}">
                                {{ $formatIdr((int) $variant['total_margin']) }}
                                <span class="block text-[11px] font-normal text-coffee-500">{{ number_format((float) $variant['margin_percent'], 1) }}%</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-coffee-600">
                                No recognized sales recorded in this date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Section 5: Restock Purchases (Inventory Outflow) --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-coffee-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="font-serif text-2xl font-bold text-coffee-950">Restock Purchases (Inventory Outflow)</h3>
                <p class="text-xs text-coffee-600">All restock batches received within the selected date window</p>
            </div>
            <p class="text-xs font-bold text-coffee-800">
                Period Outflow: {{ $formatIdr((int) $summary['restock_outflow']) }}
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-left text-xs font-bold uppercase tracking-wider text-coffee-700">
                    <tr>
                        <th class="px-5 py-3.5">Reference</th>
                        <th class="px-4 py-3.5">Supplier &amp; Receiver</th>
                        <th class="px-4 py-3.5">Items</th>
                        <th class="px-4 py-3.5 text-center">Units</th>
                        <th class="px-5 py-3.5 text-right">Outflow Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($restocks as $restock)
                        @php
                            $batchUnits = (int) $restock->items->sum('quantity');
                            $batchCost = (int) $restock->items->sum(fn ($item) => (int) $item->quantity * (int) $item->unit_cost);
                        @endphp
                        <tr class="hover:bg-cream-100/70 transition align-top">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-mono font-bold text-coffee-950">{{ $restock->reference_no }}</p>
                                <p class="text-xs text-coffee-500">{{ $restock->received_at?->format('d M Y, H:i') }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-coffee-900">{{ $restock->supplier?->name ?? 'Opening / In-House Batch' }}</p>
                                <p class="text-xs text-coffee-600">{{ $restock->receiver?->name ?? 'Staff' }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="space-y-1 text-xs">
                                    @foreach ($restock->items as $item)
                                        <div>
                                            <span class="font-mono font-semibold text-coffee-900">{{ $item->productVariant?->sku }}</span>
                                            &times; {{ $item->quantity }} @ {{ $formatIdr((int) $item->unit_cost) }}
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-center font-bold text-coffee-950">{{ number_format($batchUnits) }}</td>
                            <td class="px-5 py-3.5 text-right font-bold text-coffee-950">{{ $formatIdr($batchCost) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-coffee-600">
                                No restock batches recorded in this date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($summary['restock_batches'] > 0)
                    <tfoot class="bg-cream-200/60 border-t border-coffee-300 text-xs font-bold text-coffee-950">
                        <tr>
                            <td colspan="3" class="px-5 py-3.5 uppercase tracking-wider">Period Total ({{ $summary['restock_batches'] }} batch(es))</td>
                            <td class="px-4 py-3.5 text-center">{{ number_format((int) $summary['restock_units']) }}</td>
                            <td class="px-5 py-3.5 text-right">{{ $formatIdr((int) $summary['restock_outflow']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if ($restocks->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $restocks->links() }}
            </div>
        @endif
    </div>

    {{-- Section 6: Recognized Orders Breakdown --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-coffee-200">
            <h3 class="font-serif text-2xl font-bold text-coffee-950">Recognized Orders Breakdown</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-left text-xs font-bold uppercase tracking-wider text-coffee-700">
                    <tr>
                        <th class="px-5 py-3.5">Order</th>
                        <th class="px-4 py-3.5">Customer</th>
                        <th class="px-4 py-3.5 text-center">Status</th>
                        <th class="px-4 py-3.5 text-right">Net Product</th>
                        <th class="px-4 py-3.5 text-right">Shipping</th>
                        <th class="px-4 py-3.5 text-right">COGS</th>
                        <th class="px-4 py-3.5 text-right">Gross Margin</th>
                        <th class="px-5 py-3.5 text-right">Total Paid</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-mono font-bold text-coffee-950">{{ $order->order_number }}</p>
                                <p class="text-xs text-coffee-500">{{ $order->placed_at?->format('d M Y, H:i') }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-coffee-900">{{ $order->user?->name ?? 'Customer' }}</p>
                                <p class="text-xs text-coffee-600">{{ $order->report_units }} unit(s) &middot; {{ $order->fulfillment_method->label() }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="px-2.5 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-xs font-bold">
                                    {{ $order->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right text-coffee-900">
                                {{ $formatIdr((int) $order->report_net_product) }}
                                @if ($order->discount_total > 0)
                                    <span class="block text-[11px] text-coffee-500">Disc: {{ $formatIdr((int) $order->discount_total) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right text-coffee-600">
                                {{ $order->report_shipping_cost > 0 ? $formatIdr((int) $order->report_shipping_cost) : 'Free' }}
                            </td>
                            <td class="px-4 py-3.5 text-right text-coffee-600">
                                {{ $formatIdr((int) $order->report_cogs) }}
                            </td>
                            <td class="px-4 py-3.5 text-right font-bold {{ $order->report_margin >= 0 ? 'text-seaweed-700' : 'text-red-700' }}">
                                {{ $formatIdr((int) $order->report_margin) }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-coffee-950">
                                {{ $formatIdr((int) $order->grand_total) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-coffee-600">
                                No recognized orders found in the selected period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($summary['orders'] > 0)
                    <tfoot class="bg-cream-200/60 border-t border-coffee-300 text-xs font-bold text-coffee-950">
                        <tr>
                            <td colspan="3" class="px-5 py-3.5 uppercase tracking-wider">
                                Period Total ({{ $summary['orders'] }} order(s) &middot; {{ number_format((int) $summary['units']) }} unit(s))
                            </td>
                            <td class="px-4 py-3.5 text-right">{{ $formatIdr((int) $summary['net_product_sales']) }}</td>
                            <td class="px-4 py-3.5 text-right text-coffee-700">{{ $formatIdr((int) $summary['shipping_collected']) }}</td>
                            <td class="px-4 py-3.5 text-right text-coffee-700">{{ $formatIdr((int) $summary['cogs']) }}</td>
                            <td class="px-4 py-3.5 text-right {{ $summary['margin'] >= 0 ? 'text-seaweed-700' : 'text-red-700' }}">{{ $formatIdr((int) $summary['margin']) }}</td>
                            <td class="px-5 py-3.5 text-right">{{ $formatIdr((int) $summary['cash_inflow']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

    {{-- Section 7: Financial Summary & Break-Even Target --}}
    @php
        $bepBarWidth = max(0, min(100, (float) $summary['bep_progress_percent']));
    @endphp

    <div class="rounded-3xl bg-cream-50 border border-coffee-300 p-6 shadow-sm space-y-5">
        <div class="border-b border-coffee-200 pb-4">
            <h3 class="font-serif text-2xl font-bold text-coffee-950">Financial Summary</h3>
            <p class="text-xs text-coffee-600">Period summary combining P&amp;L performance, cash movement, stock valuation, and Break-Even target</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-white border border-coffee-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-coffee-500">Operating Profit / (Loss)</p>
                <p class="font-serif text-2xl font-bold mt-1 {{ $summary['operating_profit'] > 0 ? 'text-seaweed-700' : ($summary['operating_profit'] < 0 ? 'text-red-700' : 'text-coffee-950') }}">
                    {{ $formatIdr((int) $summary['operating_profit']) }}
                </p>
                <p class="text-xs text-coffee-600 mt-0.5">{{ number_format((float) $summary['operating_margin_percent'], 1) }}% operating margin after waste</p>
            </div>

            <div class="rounded-2xl bg-white border border-coffee-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-coffee-500">Net Cash Flow</p>
                <p class="font-serif text-2xl font-bold mt-1 {{ $summary['net_cash_flow'] >= 0 ? 'text-seaweed-700' : 'text-amber-700' }}">
                    {{ $formatIdr((int) $summary['net_cash_flow']) }}
                </p>
                <p class="text-xs text-coffee-600 mt-0.5">Inflow {{ $formatIdr((int) $summary['cash_inflow']) }} &minus; Outflow {{ $formatIdr((int) $summary['cash_outflow']) }}</p>
            </div>

            <div class="rounded-2xl bg-white border border-coffee-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-coffee-500">Net Position (Cash + Stock)</p>
                <p class="font-serif text-2xl font-bold mt-1 {{ $summary['net_position'] >= 0 ? 'text-seaweed-700' : 'text-red-700' }}">
                    {{ $formatIdr((int) $summary['net_position']) }}
                </p>
                <p class="text-xs text-coffee-600 mt-0.5">Includes {{ $formatIdr((int) $summary['inventory_asset_value']) }} inventory on hand</p>
            </div>

            <div class="rounded-2xl bg-white border border-coffee-200 p-4 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-coffee-500">Break-Even Target</p>
                    <span class="text-[11px] font-bold {{ $summary['bep_cash_left'] === 0 ? 'text-seaweed-700' : 'text-amber-700' }}">
                        {{ number_format((float) $summary['bep_progress_percent'], 1) }}%
                    </span>
                </div>
                <p class="font-serif text-2xl font-bold {{ $summary['bep_cash_left'] === 0 ? 'text-seaweed-700' : 'text-amber-800' }}">
                    @if ($summary['bep_cash_left'] > 0)
                        {{ number_format((int) $summary['bep_units_left']) }} units left
                    @else
                        Reached
                    @endif
                </p>
                <div class="w-full h-2 rounded-full bg-cream-200 overflow-hidden">
                    <div class="h-full rounded-full {{ $summary['bep_cash_left'] === 0 ? 'bg-seaweed-600' : 'bg-amber-600' }}"
                         style="width: {{ $bepBarWidth }}%"></div>
                </div>
                <p class="text-xs text-coffee-600">
                    @if ($summary['bep_cash_left'] > 0)
                        Need {{ $formatIdr((int) $summary['bep_cash_left']) }} sales to recover restock cost
                    @else
                        Restock capital recovered in period
                    @endif
                </p>
            </div>
        </div>
    </div>
</div>
