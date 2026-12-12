<div class="space-y-6">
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

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <input type="text"
               wire:model.live.debounce.300ms="search"
               placeholder="Search restocks by reference no, supplier, or note..."
               class="w-full sm:max-w-md rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />

        <button type="button"
                wire:click="openCreateModal"
                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition shrink-0">
            + Record Restock Batch
        </button>
    </div>

    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-left text-xs font-bold uppercase tracking-wider text-coffee-700">
                    <tr>
                        <th class="px-5 py-3.5">Reference &amp; Date</th>
                        <th class="px-5 py-3.5">Supplier &amp; Receiver</th>
                        <th class="px-5 py-3.5">Received Items</th>
                        <th class="px-5 py-3.5 text-right">Batch Totals</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($restocks as $restock)
                        @php
                            $totalUnits = $restock->items->sum('quantity');
                            $totalCost = $restock->items->sum(fn ($item) => $item->quantity * $item->unit_cost);
                        @endphp
                        <tr class="hover:bg-cream-100/70 transition align-top">
                            <td class="px-5 py-4 whitespace-nowrap">
                                <p class="font-mono font-bold text-coffee-950">{{ $restock->reference_no }}</p>
                                <p class="text-xs text-coffee-600 mt-0.5">{{ $restock->received_at?->format('d M Y, H:i') }}</p>
                                @if ($restock->notes)
                                    <p class="text-xs text-coffee-500 mt-1 max-w-xs whitespace-normal">{{ $restock->notes }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-coffee-900">{{ $restock->supplier?->name ?? 'In-House / Direct Batch' }}</p>
                                <p class="text-xs text-coffee-600 mt-0.5">Received by {{ $restock->receiver?->name ?? 'Staff' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <div class="space-y-1.5">
                                    @foreach ($restock->items as $item)
                                        <div class="flex flex-wrap items-center gap-2 text-xs">
                                            <span class="px-2 py-0.5 rounded-md bg-seaweed-100 text-seaweed-800 font-bold">+{{ $item->quantity }}</span>
                                            <span class="font-semibold text-coffee-950">{{ $item->productVariant?->product?->name ?? 'Archived Product' }}</span>
                                            <span class="font-mono text-coffee-600">({{ $item->productVariant?->sku }})</span>
                                            <span class="text-coffee-600">@ Rp {{ number_format($item->unit_cost, 0, ',', '.') }}</span>
                                            @if ($item->expiry_date)
                                                <span class="text-coffee-500">Exp: {{ $item->expiry_date->format('d M Y') }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <p class="font-bold text-coffee-950">{{ number_format($totalUnits) }} units</p>
                                <p class="text-xs font-semibold text-seaweed-700 mt-0.5">Rp {{ number_format($totalCost, 0, ',', '.') }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-coffee-600">
                                No restock batches recorded yet. Click "+ Record Restock Batch" to log incoming inventory.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($restocks->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $restocks->links() }}
            </div>
        @endif
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="w-full max-w-3xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden my-8">
                <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <h3 class="font-serif text-2xl font-bold">Record Incoming Restock Batch</h3>
                    <button type="button" wire:click="closeModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <form wire:submit="save" class="p-6 space-y-5 max-h-[80vh] overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Reference No *</label>
                            <input type="text"
                                   wire:model="reference_no"
                                   class="w-full rounded-xl border-coffee-300 bg-white font-mono text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('reference_no') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Supplier</label>
                            <select wire:model="supplier_id"
                                    class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                                <option value="">In-House / No Supplier</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                            @error('supplier_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Received At *</label>
                            <input type="datetime-local"
                                   wire:model="received_at"
                                   class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('received_at') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Batch Notes</label>
                        <input type="text"
                               wire:model="notes"
                               placeholder="Optional delivery note or QC remarks..."
                               class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee-700">Batch Line Items *</p>
                            <button type="button"
                                    wire:click="addItemRow"
                                    class="px-3 py-1.5 rounded-lg border border-seaweed-600 text-xs font-bold text-seaweed-700 hover:bg-seaweed-50 transition">
                                + Add Line Item
                            </button>
                        </div>

                        @error('items') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                        <div class="space-y-3">
                            @foreach ($items as $index => $row)
                                <div wire:key="restock-row-{{ $index }}" class="rounded-2xl bg-cream-100/80 border border-coffee-200 p-4 space-y-3">
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-start">
                                        <div class="md:col-span-5">
                                            <label class="block text-[11px] font-bold uppercase text-coffee-600 mb-1"
                                                   title="SKU (Stock Keeping Unit): Unique internal item code. Restocking a base pool updates all shared variants automatically.">
                                                Stock Pool (SKU) *
                                            </label>
                                            <select wire:model="items.{{ $index }}.product_variant_id"
                                                    class="w-full rounded-xl border-coffee-300 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                                                <option value="">Select stock pool...</option>
                                                @foreach ($variants as $variant)
                                                    <option value="{{ $variant->id }}">
                                                        {{ $variant->sku }} — {{ $variant->product?->name }} ({{ $variant->label }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error("items.{$index}.product_variant_id") <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                        </div>

                                        <div class="md:col-span-2">
                                            <label class="block text-[11px] font-bold uppercase text-coffee-600 mb-1">Qty *</label>
                                            <input type="number"
                                                   min="1"
                                                   wire:model="items.{{ $index }}.quantity"
                                                   class="w-full rounded-xl border-coffee-300 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                                            @error("items.{$index}.quantity") <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                        </div>

                                        <div class="md:col-span-2">
                                            <label class="block text-[11px] font-bold uppercase text-coffee-600 mb-1">Unit Cost *</label>
                                            <input type="number"
                                                   min="0"
                                                   wire:model="items.{{ $index }}.unit_cost"
                                                   class="w-full rounded-xl border-coffee-300 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                                            @error("items.{$index}.unit_cost") <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                        </div>

                                        <div class="md:col-span-2">
                                            <label class="block text-[11px] font-bold uppercase text-coffee-600 mb-1">Expiry</label>
                                            <input type="date"
                                                   wire:model="items.{{ $index }}.expiry_date"
                                                   class="w-full rounded-xl border-coffee-300 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                                            @error("items.{$index}.expiry_date") <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                        </div>

                                        <div class="md:col-span-1 pt-5 text-right">
                                            @if (count($items) > 1)
                                                <button type="button"
                                                        wire:click="removeItemRow({{ $index }})"
                                                        class="px-2.5 py-1.5 rounded-lg bg-red-50 border border-red-200 text-xs font-bold text-red-700 hover:bg-red-100">
                                                    X
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-between gap-3">
                        <p class="text-xs text-coffee-600">
                            Saving posts stock immediately and writes immutable <span class="font-mono">restock_in</span> ledger rows.
                        </p>
                        <div class="flex gap-3 shrink-0">
                            <button type="button"
                                    wire:click="closeModal"
                                    class="px-4 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                                Cancel
                            </button>
                            <button type="submit"
                                    class="px-5 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                Post Restock Batch
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>