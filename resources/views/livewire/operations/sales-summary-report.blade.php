<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 w-full md:max-w-2xl">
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

        <p class="text-xs text-coffee-600">
            Excludes pending, cancelled, and expired orders.
        </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Gross Revenue</p>
            <p class="font-serif text-3xl font-bold text-coffee-950 mt-2">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</p>
            <p class="text-xs text-coffee-600 mt-1">{{ $summary['orders'] }} orders &middot; {{ number_format($summary['units']) }} units sold</p>
        </div>

        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Estimated COGS</p>
            <p class="font-serif text-3xl font-bold text-coffee-950 mt-2">Rp {{ number_format($summary['cogs'], 0, ',', '.') }}</p>
            <p class="text-xs text-coffee-600 mt-1">Based on order item unit_cost</p>
        </div>

        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Gross Margin</p>
            <p class="font-serif text-3xl font-bold text-seaweed-700 mt-2">Rp {{ number_format($summary['margin'], 0, ',', '.') }}</p>
            <p class="text-xs text-coffee-600 mt-1">{{ number_format($summary['margin_percent'], 1) }}% margin rate</p>
        </div>

        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Promo Discounts</p>
            <p class="font-serif text-3xl font-bold text-coffee-950 mt-2">Rp {{ number_format($summary['discounts'], 0, ',', '.') }}</p>
            <p class="text-xs text-coffee-600 mt-1">Voucher savings applied</p>
        </div>
    </div>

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
                        <th class="px-4 py-3.5 text-right">Item Revenue</th>
                        <th class="px-4 py-3.5 text-right">Est. COGS</th>
                        <th class="px-5 py-3.5 text-right">Est. Margin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($topVariants as $variant)
                        @php
                            $rowMargin = (int) $variant->total_revenue - (int) $variant->total_cogs;
                        @endphp
                        <tr class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-coffee-950">{{ $variant->product_name }}</p>
                                <p class="text-xs text-coffee-600"><span class="font-mono">{{ $variant->sku }}</span> &middot; {{ $variant->variant_label }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-center font-bold text-coffee-950">{{ number_format((int) $variant->total_qty) }}</td>
                            <td class="px-4 py-3.5 text-right text-coffee-900">Rp {{ number_format((int) $variant->total_revenue, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right text-coffee-600">Rp {{ number_format((int) $variant->total_cogs, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-right font-bold text-seaweed-700">Rp {{ number_format($rowMargin, 0, ',', '.') }}</td>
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
                        <th class="px-4 py-3.5 text-right">Discount</th>
                        <th class="px-5 py-3.5 text-right">Grand Total</th>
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
                                <p class="text-xs text-coffee-600">{{ $order->items_count }} item(s) &middot; {{ $order->fulfillment_method->label() }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="px-2.5 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-xs font-bold">
                                    {{ $order->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right text-coffee-600">
                                Rp {{ number_format($order->discount_total, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-coffee-950">
                                Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-coffee-600">
                                No recognized orders found in the selected period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
