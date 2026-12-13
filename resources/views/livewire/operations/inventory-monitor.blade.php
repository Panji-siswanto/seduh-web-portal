<div class="space-y-6" @if (! $showAdjustModal && ! $showThresholdModal) wire:poll.visible.5s @endif>
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-100 border border-seaweed-200 px-4 py-3 text-sm font-medium text-seaweed-900">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-sm font-medium text-red-800">
            {{ $errorMessage }}
        </div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-cream-50 border border-coffee-200 p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-coffee-500">Total Available</p>
            <p class="font-serif text-3xl font-bold text-seaweed-700 mt-1">{{ number_format($summary['available']) }}</p>
        </div>

        <div class="rounded-2xl bg-cream-50 border border-coffee-200 p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-coffee-500">Reserved (30m Hold)</p>
            <p class="font-serif text-3xl font-bold text-amber-700 mt-1">{{ number_format($summary['reserved']) }}</p>
        </div>

        <div class="rounded-2xl bg-cream-50 border border-coffee-200 p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-coffee-500">Low-Stock Pools</p>
            <p class="font-serif text-3xl font-bold {{ $summary['low_stock'] > 0 ? 'text-red-700' : 'text-seaweed-700' }} mt-1">{{ $summary['low_stock'] }}</p>
        </div>

        <div class="rounded-2xl bg-cream-50 border border-coffee-200 p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-coffee-500">In Active Carts</p>
            <p class="font-serif text-3xl font-bold text-coffee-950 mt-1">{{ number_format($summary['in_carts']) }}</p>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex flex-col sm:flex-row gap-3 w-full sm:max-w-xl">
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search by SKU, product, or bundled item..."
                   class="flex-1 rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />

            <select wire:model.live="stockFilter"
                    class="rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                <option value="all">All Stock Pools</option>
                <option value="low">Low Stock Only</option>
            </select>
        </div>

        <a href="{{ route('manage.ops.restocks') }}"
           class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition text-center shrink-0">
            + Record Restock
        </a>
    </div>

    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-left text-xs font-bold uppercase tracking-wider text-coffee-700">
                    <tr>
                        <th class="px-5 py-3.5">
                            <span class="inline-flex items-center gap-1 cursor-help"
                                  title="SKU (Stock Keeping Unit): Unique internal item code used to identify each stock pool in inventory and orders.">
                                Stock Pool &amp; SKU
                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-coffee-200/80 text-coffee-700 text-[10px] font-bold">?</span>
                            </span>
                        </th>
                        <th class="px-4 py-3.5 text-center">Available</th>
                        <th class="px-4 py-3.5 text-center">In Carts</th>
                        <th class="px-4 py-3.5 text-center">Threshold</th>
                        <th class="px-4 py-3.5 text-center">Health</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($inventories as $inv)
                        @php
                            $variant = $inv->productVariant;
                            $inCarts = $activeCartCounts[$inv->product_variant_id] ?? 0;
                            $isLow = $inv->isLowStock();
                        @endphp
                        <tr class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-4">
                                <p class="font-bold text-coffee-950">
                                    {{ $variant?->product?->name ?? 'Archived Product' }}
                                    @if ($variant?->trashed())
                                        <span class="ml-1 px-2 py-0.5 rounded-full bg-coffee-200 text-coffee-700 text-[10px] font-bold uppercase">Archived</span>
                                    @endif
                                </p>
                                <p class="text-xs text-coffee-600 mt-0.5">
                                    <span class="font-mono" title="SKU (Stock Keeping Unit): Unique internal item code">{{ $variant?->sku }}</span> &middot; {{ $variant?->label }}
                                </p>
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <span class="text-base font-bold {{ $isLow ? 'text-red-700' : 'text-seaweed-700' }}">{{ $inv->available }}</span>
                                @if ($inv->quantity_reserved > 0)
                                    <div class="text-[10px] font-semibold text-amber-700 mt-0.5">
                                        {{ $inv->quantity_reserved }} reserved &middot; {{ $inv->quantity_on_hand }} total
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center text-coffee-700">{{ $inCarts }}</td>
                            <td class="px-4 py-4 text-center text-coffee-700">{{ $inv->low_stock_threshold }}</td>
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $isLow ? 'bg-red-100 text-red-800' : 'bg-seaweed-100 text-seaweed-800' }}">
                                    {{ $isLow ? 'Low Stock' : 'Healthy' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                                <button type="button"
                                        wire:click="openAdjustModal({{ $inv->id }})"
                                        class="px-3 py-1.5 rounded-lg bg-coffee-900 text-cream-50 text-xs font-semibold hover:bg-coffee-800 transition">
                                    Adjust Stock
                                </button>
                                <button type="button"
                                        wire:click="openThresholdModal({{ $inv->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-coffee-300 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                                    Min Level
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-coffee-600">
                                No stock pools matched your current filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($inventories->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $inventories->links() }}
            </div>
        @endif
    </div>

    @if ($showAdjustModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/60 backdrop-blur-sm p-4">
            <div class="w-full max-w-lg rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden">
                <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <h3 class="font-serif text-2xl font-bold">Manual Stock Adjustment</h3>
                    <button type="button" wire:click="closeModals" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <form wire:submit="saveAdjustment" class="p-6 space-y-4">
                    <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-3.5 text-xs text-coffee-800">
                        <p class="font-bold text-coffee-950">{{ $adjustingLabel }}</p>
                        <p class="mt-1">
                            Available: <strong>{{ max(0, $adjustingOnHand - $adjustingReserved) }}</strong>
                            @if ($adjustingReserved > 0)
                                &middot; Reserved (30m): <strong class="text-amber-800">{{ $adjustingReserved }}</strong>
                                &middot; Total: <strong>{{ $adjustingOnHand }}</strong>
                            @endif
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Adjustment Type *</label>
                            <select wire:model="adjustmentType"
                                    class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                                <option value="adjustment_in">Adjustment In (+)</option>
                                <option value="return_in">Return In (+)</option>
                                <option value="adjustment_out">Adjustment Out (-)</option>
                                <option value="waste">Waste / Damaged (-)</option>
                            </select>
                            @error('adjustmentType') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Quantity *</label>
                            <input type="number"
                                   min="1"
                                   wire:model="adjustmentQty"
                                   class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('adjustmentQty') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Audit Reason *</label>
                        <input type="text"
                               wire:model="adjustmentReason"
                               placeholder="e.g., Weekly physical stock opname recount or damaged seal"
                               class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        @error('adjustmentReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-4 border-t border-coffee-200 flex justify-end gap-3">
                        <button type="button"
                                wire:click="closeModals"
                                class="px-4 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            Post Adjustment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showThresholdModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/60 backdrop-blur-sm p-4">
            <div class="w-full max-w-md rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden">
                <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <h3 class="font-serif text-2xl font-bold">Low-Stock Threshold</h3>
                    <button type="button" wire:click="closeModals" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <form wire:submit="saveThreshold" class="p-6 space-y-4">
                    <p class="text-xs font-semibold text-coffee-700">{{ $thresholdLabel }}</p>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Minimum Available Units *</label>
                        <input type="number"
                               min="0"
                               wire:model="low_stock_threshold"
                               class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        @error('low_stock_threshold') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-4 border-t border-coffee-200 flex justify-end gap-3">
                        <button type="button"
                                wire:click="closeModals"
                                class="px-4 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            Save Threshold
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

