<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-50 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-800 flex items-center justify-between gap-4">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', null)" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">
                Dismiss
            </button>
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-2xl bg-red-50 border border-red-200 px-5 py-3.5 text-sm font-medium text-red-800 flex items-center justify-between gap-4">
            <span>{{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', null)" class="text-xs font-bold uppercase tracking-wider text-red-700 hover:underline">
                Dismiss
            </button>
        </div>
    @endif

    {{-- Filters & Create Actions --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1 max-w-3xl">
            <input type="search"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search SKU or product name..."
                   class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600">

            <select wire:model.live="productFilter"
                    class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                <option value="">All Products</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }}{{ $product->trashed() ? ' (Archived)' : '' }}</option>
                @endforeach
            </select>

            <select wire:model.live="statusFilter"
                    class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                <option value="active">Active &amp; Hidden</option>
                <option value="archived">Archived Only{{ $archivedVariantsCount > 0 ? ' ('.$archivedVariantsCount.')' : '' }}</option>
                <option value="all">All Variants</option>
            </select>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button"
                    wire:click="openAssignModal"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 shadow-sm transition">
                + Assign Variants
            </button>
            <button type="button"
                    wire:click="openCreateModal"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-sm transition">
                + Add Single SKU
            </button>
        </div>
    </div>

    {{-- Variants Table --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-coffee-700 text-xs uppercase tracking-wider">
                    <tr>
                        <th wire:click="sortBy('product')"
                            title="Click to sort by product"
                            class="px-5 py-3.5 text-left font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'product' ? 'text-coffee-950' : '' }}">
                            Product &amp; Options
                        </th>
                        <th wire:click="sortBy('sku')"
                            title="Click to sort by SKU"
                            class="px-5 py-3.5 text-left font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'sku' ? 'text-coffee-950' : '' }}">
                            <span class="inline-flex items-center gap-1"
                                  title="SKU (Stock Keeping Unit): Unique internal item code used to identify each variant in stock and orders.">
                                SKU
                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-coffee-200/80 text-coffee-700 text-[10px] font-bold cursor-help">?</span>
                            </span>
                        </th>
                        <th wire:click="sortBy('price')"
                            title="Click to sort by price"
                            class="px-5 py-3.5 text-right font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'price' ? 'text-coffee-950' : '' }}">
                            Price
                        </th>
                        <th wire:click="sortBy('weight_grams')"
                            title="Click to sort by weight"
                            class="px-5 py-3.5 text-center font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'weight_grams' ? 'text-coffee-950' : '' }}">
                            Weight
                        </th>
                        <th wire:click="sortBy('stock')"
                            title="Click to sort by available stock"
                            class="px-5 py-3.5 text-center font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'stock' ? 'text-coffee-950' : '' }}">
                            Stock
                        </th>
                        <th wire:click="sortBy('is_active')"
                            title="Click to sort by status"
                            class="px-5 py-3.5 text-center font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'is_active' ? 'text-coffee-950' : '' }}">
                            Status
                        </th>
                        <th class="px-5 py-3.5 text-right font-bold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($variants as $variant)
                        <tr wire:key="variant-{{ $variant->id }}" class="hover:bg-cream-100/70 transition {{ $variant->trashed() ? 'opacity-75 bg-cream-200/30' : '' }}">
                            <td class="px-5 py-4">
                                <div class="font-bold text-coffee-950">
                                    {{ $variant->product?->name ?? 'Unknown Product' }}
                                    @if ($variant->product?->trashed())
                                        <span class="ml-1 px-2 py-0.5 rounded-full bg-coffee-200 text-coffee-700 text-[10px] font-bold uppercase">Product Archived</span>
                                    @endif
                                </div>
                                <div class="text-xs text-coffee-600 mt-0.5">{{ $variant->label }}</div>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs font-semibold text-coffee-800">
                                {{ $variant->sku }}
                            </td>
                            <td class="px-5 py-4 text-right font-bold text-coffee-950 whitespace-nowrap">
                                Rp {{ number_format($variant->price, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 text-center text-xs text-coffee-700">
                                {{ $variant->weight_grams }} g
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @php $effInv = $variant->effectiveInventory(); @endphp
                                @if ($effInv)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $effInv->isLowStock() ? 'bg-red-100 text-red-800' : 'bg-seaweed-100 text-seaweed-800' }}">
                                        {{ $variant->available_stock }} avail
                                    </span>
                                    @if ($variant->isSharedStock())
                                        <div class="text-[10px] font-medium text-coffee-600 mt-1">
                                            Shared {{ $variant->effectiveMultiplier() }}&times; &rarr; <span class="font-mono">{{ $variant->stockSource?->sku }}</span>
                                        </div>
                                    @endif
                                @else
                                    <span class="text-xs text-coffee-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if ($variant->trashed())
                                    <span class="px-3 py-1 rounded-full bg-coffee-800 text-cream-100 text-xs font-bold">
                                        Archived
                                    </span>
                                @else
                                    <button type="button"
                                            wire:click="toggleActive({{ $variant->id }})"
                                            class="px-3 py-1 rounded-full text-xs font-bold transition {{ $variant->is_active ? 'bg-seaweed-100 text-seaweed-800 hover:bg-seaweed-200' : 'bg-coffee-200/70 text-coffee-700 hover:bg-coffee-200' }}">
                                        {{ $variant->is_active ? 'Active' : 'Hidden' }}
                                    </button>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button"
                                        wire:click="openEditModal({{ $variant->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-coffee-200 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                                    Edit
                                </button>
                                @if ($variant->trashed())
                                    <button type="button"
                                            wire:click="restore({{ $variant->id }})"
                                            class="px-3 py-1.5 rounded-lg bg-seaweed-600 text-xs font-semibold text-cream-50 hover:bg-seaweed-700 transition">
                                        Restore
                                    </button>
                                @else
                                    <button type="button"
                                            wire:click="openArchiveModal({{ $variant->id }})"
                                            class="px-3 py-1.5 rounded-lg border border-amber-300 bg-amber-50 text-xs font-semibold text-amber-900 hover:bg-amber-100 transition">
                                        Archive
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-coffee-600 space-y-2">
                                <p>No product variants match your current filter.</p>
                                @if ($productFilter !== '')
                                    <button type="button"
                                            wire:click="openAssignModal({{ (int) $productFilter }})"
                                            class="inline-flex items-center px-4 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                        + Assign Variants to This Product
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($variants->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $variants->links() }}
            </div>
        @endif
    </div>

    {{-- Bulk Assign / Generate Variants Modal --}}
    @if ($showAssignModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-2xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between shrink-0">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-seaweed-200">Quick Variant Generator</p>
                        <h3 class="font-serif text-2xl font-bold">Assign Variants to Product</h3>
                    </div>
                    <button type="button" wire:click="closeAssignModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <form wire:submit="saveAssignedVariants" class="p-6 space-y-4 overflow-y-auto">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Product</label>
                        <select wire:model.live="assign_product_id"
                                class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            <option value="">Select product...</option>
                            @foreach ($activeProducts as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>
                        @error('assign_product_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Price (IDR)</label>
                            <div wire:key="idr-assign-price"
                                 x-data="{
                                     raw: $wire.entangle('assign_price'),
                                     display: '',
                                     fmt(v) { const d = String(v ?? '').replace(/\D/g, '').replace(/^0+(?=\d)/, ''); return d === '' ? '' : d.replace(/\B(?=(\d{3})+(?!\d))/g, '.'); },
                                     init() {
                                         this.display = this.fmt(this.raw);
                                         this.$watch('raw', (val) => {
                                             const c = this.display.replace(/\D/g, '');
                                             const cn = c === '' ? 0 : parseInt(c, 10);
                                             const nn = Number(val ?? 0);
                                             if (cn !== nn) this.display = this.fmt(val);
                                         });
                                     },
                                     onInput(e) {
                                         const d = e.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                                         this.display = this.fmt(d);
                                         this.raw = d === '' ? 0 : parseInt(d, 10);
                                     }
                                 }"
                                 class="flex items-center rounded-xl border border-coffee-200 bg-cream-100 focus-within:border-seaweed-600 focus-within:ring-1 focus-within:ring-seaweed-600 overflow-hidden">
                                <span class="pl-3 pr-1 text-xs font-bold text-coffee-500 select-none">Rp.</span>
                                <input type="text"
                                       inputmode="numeric"
                                       x-model="display"
                                       @input="onInput($event)"
                                       placeholder="0"
                                       class="w-full border-0 bg-transparent py-2 pr-3 pl-0.5 text-sm font-semibold tabular-nums text-right text-coffee-950 focus:ring-0">
                            </div>
                            @error('assign_price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Weight (grams)</label>
                            <input type="number"
                                   min="0"
                                   wire:model="assign_weight_grams"
                                   class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('assign_weight_grams') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Low-Stock Alert</label>
                            <input type="number"
                                   min="0"
                                   wire:model="assign_low_stock_threshold"
                                   class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('assign_low_stock_threshold') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-coffee-700">Stock Setup</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-coffee-700 mb-1">Pool Mode</label>
                                <select wire:model.live="assign_stock_mode"
                                        class="w-full rounded-xl border-coffee-200 bg-cream-50 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                    <option value="shared_new">One shared stock pool for this product</option>
                                    <option value="independent">Separate stock per variant (pre-packed)</option>
                                    <option value="existing_pool">Share from an existing stock pool</option>
                                </select>
                            </div>

                            @if ($assign_stock_mode === 'existing_pool')
                                <div>
                                    <label class="block text-xs font-semibold text-coffee-700 mb-1">Pool Units / Order</label>
                                    <input type="number"
                                           min="1"
                                           max="20"
                                           wire:model="assign_stock_multiplier"
                                           class="w-full rounded-xl border-coffee-200 bg-cream-50 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                    @error('assign_stock_multiplier') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            @else
                                <div>
                                    <label class="block text-xs font-semibold text-coffee-700 mb-1">
                                        {{ $assign_stock_mode === 'shared_new' ? 'Initial Pool Stock' : 'Initial Stock / Variant' }}
                                    </label>
                                    <input type="number"
                                           min="0"
                                           wire:model="assign_initial_stock"
                                           class="w-full rounded-xl border-coffee-200 bg-cream-50 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                    @error('assign_initial_stock') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            @endif
                        </div>

                        @if ($assign_stock_mode === 'existing_pool')
                            <div>
                                <label class="block text-xs font-semibold text-coffee-700 mb-1">Existing Stock Pool</label>
                                <select wire:model="assign_stock_source_variant_id"
                                        class="w-full rounded-xl border-coffee-200 bg-cream-50 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                    <option value="">Select stock pool...</option>
                                    @foreach ($stockPoolSources as $source)
                                        <option value="{{ $source->id }}">{{ $source->product?->name }} &mdash; {{ $source->label }} ({{ $source->sku }})</option>
                                    @endforeach
                                </select>
                                @error('assign_stock_source_variant_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>

                    @if ($activeOptionTypes->isNotEmpty())
                        <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 space-y-3">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-coffee-700">Select Option Combinations</p>
                                <p class="text-[11px] text-coffee-500 mt-0.5">Tick all options this product offers (e.g., Iced + Hot &times; Normal + Less Sugar). Leave empty to create 1 standard variant. Unique SKUs are auto-generated.</p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($activeOptionTypes as $type)
                                    <div wire:key="assign-opt-type-{{ $type->id }}" class="rounded-xl bg-cream-50 border border-coffee-200 p-3 space-y-2">
                                        <p class="text-xs font-bold text-coffee-900">{{ $type->name }}</p>
                                        <div class="flex flex-wrap gap-2.5">
                                            @forelse ($type->optionValues as $val)
                                                <label wire:key="assign-opt-val-{{ $val->id }}" class="inline-flex items-center gap-1.5 text-xs text-coffee-800 cursor-pointer">
                                                    <input type="checkbox"
                                                           wire:model="assignSelectedOptionIds"
                                                           value="{{ $val->id }}"
                                                           class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                                                    <span>{{ $val->value }}</span>
                                                </label>
                                            @empty
                                                <span class="text-[11px] text-coffee-400">No active values</span>
                                            @endforelse
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button"
                                wire:click="closeAssignModal"
                                class="px-4 py-2.5 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-800 hover:bg-cream-200 transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            Assign Variants
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Create / Edit Single Variant Modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-2xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between shrink-0">
                    <h3 class="font-serif text-2xl font-bold">
                        {{ $editingId ? 'Edit Variant' : 'New Product Variant' }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4 overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Product</label>
                            <select wire:model.live="product_id"
                                    class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                <option value="">Select product...</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}{{ $product->trashed() ? ' (Archived)' : '' }}</option>
                                @endforeach
                            </select>
                            @error('product_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5"
                                   title="SKU (Stock Keeping Unit): Unique internal item code used to identify each variant in stock and orders.">
                                SKU (Unique Item Code)
                            </label>
                            <input type="text"
                                   wire:model="sku"
                                   placeholder="e.g. SDH-MATCHA-ICED"
                                   class="w-full rounded-xl border-coffee-200 bg-cream-100 font-mono text-sm uppercase text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            <p class="text-[11px] text-coffee-500 mt-1">Internal Stock Keeping Unit for inventory &amp; order tracking (hidden from customers).</p>
                            @error('sku') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Price (IDR)</label>
                            <div wire:key="idr-single-price-{{ $editingId ?? 'new' }}"
                                 x-data="{
                                     raw: $wire.entangle('price'),
                                     display: '',
                                     fmt(v) { const d = String(v ?? '').replace(/\D/g, '').replace(/^0+(?=\d)/, ''); return d === '' ? '' : d.replace(/\B(?=(\d{3})+(?!\d))/g, '.'); },
                                     init() {
                                         this.display = this.fmt(this.raw);
                                         this.$watch('raw', (val) => {
                                             const c = this.display.replace(/\D/g, '');
                                             const cn = c === '' ? 0 : parseInt(c, 10);
                                             const nn = Number(val ?? 0);
                                             if (cn !== nn) this.display = this.fmt(val);
                                         });
                                     },
                                     onInput(e) {
                                         const d = e.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                                         this.display = this.fmt(d);
                                         this.raw = d === '' ? 0 : parseInt(d, 10);
                                     }
                                 }"
                                 class="flex items-center rounded-xl border border-coffee-200 bg-cream-100 focus-within:border-seaweed-600 focus-within:ring-1 focus-within:ring-seaweed-600 overflow-hidden">
                                <span class="pl-3 pr-1 text-xs font-bold text-coffee-500 select-none">Rp.</span>
                                <input type="text"
                                       inputmode="numeric"
                                       x-model="display"
                                       @input="onInput($event)"
                                       placeholder="0"
                                       class="w-full border-0 bg-transparent py-2 pr-3 pl-0.5 text-sm font-semibold tabular-nums text-right text-coffee-950 focus:ring-0">
                            </div>
                            @if ($editingId)
                                <p class="text-[11px] text-coffee-500 mt-1">Applies to new orders only; pending &amp; past orders keep their locked total.</p>
                            @endif
                            @error('price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Weight (grams)</label>
                            <input type="number"
                                   min="0"
                                   wire:model="weight_grams"
                                   class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('weight_grams') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Low-Stock Alert</label>
                            <input type="number"
                                   min="0"
                                   wire:model="low_stock_threshold"
                                   class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('low_stock_threshold') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @if ($editingId && $editingPendingOrdersCount > 0)
                        <div class="rounded-xl bg-amber-50 border border-amber-300 px-3.5 py-2.5 text-xs font-medium text-amber-900">
                            <strong>{{ $editingPendingOrdersCount }} pending payment {{ $editingPendingOrdersCount === 1 ? 'order' : 'orders' }}</strong> include this variant &mdash; their locked payment amount will stay at the pre-change price.
                        </div>
                    @endif

                    <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 space-y-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee-700">Stock Pool &amp; Bundle Multiplier</p>
                            <p class="text-[11px] text-coffee-500 mt-0.5">Leave on Own Independent Stock for pre-packed items, or link to a shared base pool (e.g., Hot Cup 1&times; or Duo Pack 2&times; of Signature Cup).</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-coffee-700 mb-1">Stock Source</label>
                                <select wire:model.live="stock_source_variant_id"
                                        class="w-full rounded-xl border-coffee-200 bg-cream-50 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                    <option value="">Own Independent Stock Pool</option>
                                    @foreach ($stockPoolSources as $source)
                                        <option value="{{ $source->id }}">{{ $source->product?->name }} &mdash; {{ $source->label }} ({{ $source->sku }})</option>
                                    @endforeach
                                </select>
                                @error('stock_source_variant_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                @if (! $editingId && $stock_source_variant_id === '')
                                    <label class="block text-xs font-semibold text-coffee-700 mb-1">Initial Stock</label>
                                    <input type="number"
                                           min="0"
                                           wire:model="initial_stock"
                                           class="w-full rounded-xl border-coffee-200 bg-cream-50 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                    @error('initial_stock') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                @else
                                    <label class="block text-xs font-semibold text-coffee-700 mb-1">Pool Units / Order</label>
                                    <input type="number"
                                           min="1"
                                           max="20"
                                           wire:model="stock_multiplier"
                                           @disabled($stock_source_variant_id === '')
                                           class="w-full rounded-xl border-coffee-200 bg-cream-50 text-xs text-coffee-950 disabled:opacity-50 focus:border-seaweed-600 focus:ring-seaweed-600">
                                    @error('stock_multiplier') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($optionTypes->isNotEmpty())
                        <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 space-y-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee-700">Option Values</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($optionTypes as $type)
                                    <div wire:key="variant-opt-type-{{ $type->id }}">
                                        <label class="block text-xs font-semibold text-coffee-700 mb-1">{{ $type->name }}</label>
                                        <select wire:model="selectedOptions.{{ $type->id }}"
                                                class="w-full rounded-xl border-coffee-200 bg-cream-50 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                            <option value="">&mdash; None &mdash;</option>
                                            @foreach ($type->optionValues as $val)
                                                <option value="{{ $val->id }}">{{ $val->value }}{{ $val->trashed() ? ' (Archived)' : '' }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-coffee-900 cursor-pointer">
                        <input type="checkbox"
                               wire:model="is_active"
                               class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                        <span>Active on storefront</span>
                    </label>

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button"
                                wire:click="closeModal"
                                class="px-4 py-2.5 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-800 hover:bg-cream-200 transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ $editingId ? 'Save Changes' : 'Create Variant' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Archive Variant Confirmation Modal --}}
    @if ($showArchiveModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-amber-200">Confirm Archive</p>
                        <h3 class="font-serif text-2xl font-bold">Archive Variant</h3>
                    </div>
                    <button type="button" wire:click="closeArchiveModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <p class="text-sm text-coffee-800 leading-relaxed">
                        Archive <strong>{{ $archivingVariantLabel }}</strong> (<span class="font-mono text-xs">{{ $archivingVariantSku }}</span>)? It will be hidden from Shop &amp; Catalogue while keeping past orders and stock logs intact. Shared pool stock is handed off automatically if needed.
                    </p>

                    <div class="pt-3 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button"
                                wire:click="closeArchiveModal"
                                class="px-4 py-2.5 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                            Cancel
                        </button>
                        <button type="button"
                                wire:click="confirmArchive"
                                class="px-5 py-2.5 rounded-xl bg-amber-700 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-amber-800 transition">
                            Confirm Archive
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
