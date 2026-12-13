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

    {{-- Filters & Create Action --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1 max-w-3xl">
            <input type="search"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search product name or slug..."
                   class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600">

            <select wire:model.live="categoryFilter"
                    class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                <option value="">All Categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="statusFilter"
                    class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                <option value="active">Active &amp; Hidden</option>
                <option value="archived">Archived Only{{ $archivedProductsCount > 0 ? ' ('.$archivedProductsCount.')' : '' }}</option>
                <option value="all">All Products</option>
            </select>
        </div>

        <button type="button"
                wire:click="openCreateModal"
                class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-sm transition shrink-0">
            + Add Product
        </button>
    </div>

    {{-- Products Table --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-coffee-700 text-xs uppercase tracking-wider">
                    <tr>
                        <th wire:click="sortBy('name')"
                            title="Click to sort by product name"
                            class="px-5 py-3.5 text-left font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'name' ? 'text-coffee-950' : '' }}">
                            Product
                        </th>
                        <th wire:click="sortBy('category')"
                            title="Click to sort by category"
                            class="px-5 py-3.5 text-left font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'category' ? 'text-coffee-950' : '' }}">
                            Category
                        </th>
                        <th wire:click="sortBy('price')"
                            title="Click to sort by price"
                            class="px-5 py-3.5 text-right font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'price' ? 'text-coffee-950' : '' }}">
                            Price
                        </th>
                        <th wire:click="sortBy('variants_count')"
                            title="Click to sort by variant count"
                            class="px-5 py-3.5 text-center font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'variants_count' ? 'text-coffee-950' : '' }}">
                            Variants
                        </th>
                        <th wire:click="sortBy('is_active')"
                            title="Click to sort by status"
                            class="px-5 py-3.5 text-center font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'is_active' ? 'text-coffee-950' : '' }}">
                            Status
                        </th>
                        <th wire:click="sortBy('is_featured')"
                            title="Click to sort by featured"
                            class="px-5 py-3.5 text-center font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'is_featured' ? 'text-coffee-950' : '' }}">
                            Featured
                        </th>
                        <th class="px-5 py-3.5 text-right font-bold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($products as $product)
                        <tr wire:key="product-{{ $product->id }}" class="hover:bg-cream-100/70 transition {{ $product->trashed() ? 'opacity-75 bg-cream-200/30' : '' }}">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-12 h-12 rounded-xl overflow-hidden bg-cream-200 border border-coffee-200 shrink-0 flex items-center justify-center">
                                        @if ($product->primaryImage)
                                            <img src="{{ $product->primaryImage->url }}"
                                                 alt="{{ $product->primaryImage->alt_text ?? $product->name }}"
                                                 class="w-full h-full object-cover">
                                        @else
                                            <span class="text-[10px] font-bold uppercase text-coffee-500">No Img</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <div class="font-bold text-coffee-950 truncate">{{ $product->name }}</div>
                                            @if (filled($product->name_id) || filled($product->short_description_id))
                                                <span class="px-1.5 py-0.5 rounded bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase shrink-0" title="Indonesian translation saved">ID</span>
                                            @endif
                                        </div>
                                        <div class="font-mono text-[11px] text-coffee-500 truncate">{{ $product->slug }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-coffee-800 whitespace-nowrap">
                                {{ $product->category?->name ?? 'Uncategorized' }}
                            </td>
                            <td class="px-5 py-4 text-right font-bold text-coffee-950 whitespace-nowrap tabular-nums">
                                @if ($product->variants_min_price !== null)
                                    @if ((int) $product->variants_min_price === (int) $product->variants_max_price)
                                        Rp {{ number_format((int) $product->variants_min_price, 0, ',', '.') }}
                                    @else
                                        Rp {{ number_format((int) $product->variants_min_price, 0, ',', '.') }} &ndash; {{ number_format((int) $product->variants_max_price, 0, ',', '.') }}
                                    @endif
                                @else
                                    <span class="text-xs font-normal text-coffee-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if (! $product->trashed() && $product->active_variants_count === 0)
                                    <button type="button"
                                            wire:click="openVariantsModal({{ $product->id }})"
                                            title="Hidden on Shop until at least 1 active variant is assigned. Click to assign now."
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-300 text-amber-900 text-xs font-bold whitespace-nowrap hover:bg-amber-100 transition">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>0 &middot; Assign</span>
                                    </button>
                                @else
                                    <button type="button"
                                            wire:click="openVariantsModal({{ $product->id }})"
                                            title="View or assign variants for {{ $product->name }}"
                                            class="inline-flex items-center px-2.5 py-1 rounded-full bg-cream-200 text-coffee-800 text-xs font-semibold hover:bg-cream-300 transition whitespace-nowrap">
                                        {{ $product->variants_count }}
                                    </button>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if ($product->trashed())
                                    <span class="px-3 py-1 rounded-full bg-coffee-800 text-cream-100 text-xs font-bold">
                                        Archived
                                    </span>
                                @else
                                    <button type="button"
                                            wire:click="toggleActive({{ $product->id }})"
                                            class="px-3 py-1 rounded-full text-xs font-bold transition {{ $product->is_active ? 'bg-seaweed-100 text-seaweed-800 hover:bg-seaweed-200' : 'bg-coffee-200/70 text-coffee-700 hover:bg-coffee-200' }}">
                                        {{ $product->is_active ? 'Active' : 'Hidden' }}
                                    </button>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if ($product->trashed())
                                    <span class="text-xs text-coffee-400">&mdash;</span>
                                @else
                                    <button type="button"
                                            wire:click="toggleFeatured({{ $product->id }})"
                                            class="px-2.5 py-1 rounded-full text-xs font-bold transition {{ $product->is_featured ? 'bg-coffee-900 text-cream-50 hover:bg-coffee-800' : 'bg-cream-200 text-coffee-600 hover:bg-cream-300' }}">
                                        {{ $product->is_featured ? 'Featured' : 'Standard' }}
                                    </button>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button"
                                        wire:click="openVariantsModal({{ $product->id }})"
                                        class="px-3 py-1.5 rounded-lg border {{ (! $product->trashed() && $product->active_variants_count === 0) ? 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100' : 'border-coffee-200 bg-cream-50 text-coffee-900 hover:bg-cream-200' }} text-xs font-semibold transition">
                                    Variants ({{ $product->variants_count }})
                                </button>
                                <button type="button"
                                        wire:click="openImagesModal({{ $product->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-seaweed-200 bg-seaweed-50 text-xs font-semibold text-seaweed-800 hover:bg-seaweed-100 transition">
                                    Images ({{ $product->images_count }})
                                </button>
                                <button type="button"
                                        wire:click="openEditModal({{ $product->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-coffee-200 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                                    Edit
                                </button>
                                @if ($product->trashed())
                                    <button type="button"
                                            wire:click="restore({{ $product->id }})"
                                            class="px-3 py-1.5 rounded-lg bg-seaweed-600 text-xs font-semibold text-cream-50 hover:bg-seaweed-700 transition">
                                        Restore
                                    </button>
                                @else
                                    <button type="button"
                                            wire:click="openArchiveModal({{ $product->id }})"
                                            class="px-3 py-1.5 rounded-lg border border-amber-300 bg-amber-50 text-xs font-semibold text-amber-900 hover:bg-amber-100 transition">
                                        Archive
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-coffee-600">
                                No products match your current filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $products->links() }}
            </div>
        @endif
    </div>

    {{-- Create / Edit Product Modal --}}
    @if ($showFormModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-2xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between shrink-0">
                    <h3 class="font-serif text-2xl font-bold">
                        {{ $editingId ? 'Edit Product' : 'New Product' }}
                    </h3>
                    <button type="button" wire:click="closeFormModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4 overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Category</label>
                            <select wire:model.live="category_id"
                                    class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                <option value="">Select category...</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Product Name</label>
                            <input type="text"
                                   wire:model.live="name"
                                   class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Slug</label>
                        <input type="text"
                               wire:model="slug"
                               class="w-full rounded-xl border-coffee-200 bg-cream-100 font-mono text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        @error('slug') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Short Description (EN)</label>
                        <input type="text"
                               wire:model="short_description"
                               class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        @error('short_description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Full Description (EN)</label>
                        <textarea wire:model="description"
                                  rows="3"
                                  class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600"></textarea>
                        @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-2xl border border-seaweed-200 bg-seaweed-50/60 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-seaweed-800">Indonesian Translation (ID)</p>
                                <p class="text-[11px] text-coffee-600">Optional — falls back to English if blank. Edit freely after auto-fill.</p>
                            </div>
                            <button type="button"
                                    wire:click="autoFillIndonesian"
                                    wire:loading.attr="disabled"
                                    wire:target="autoFillIndonesian"
                                    class="px-3 py-1.5 rounded-lg bg-coffee-900 text-cream-50 text-[11px] font-bold uppercase tracking-wider hover:bg-coffee-800 transition shrink-0">
                                <span wire:loading.remove wire:target="autoFillIndonesian">Auto-fill ID</span>
                                <span wire:loading wire:target="autoFillIndonesian">Translating...</span>
                            </button>
                        </div>

                        @if ($translationNotice)
                            <p class="text-[11px] font-medium text-coffee-800 bg-white border border-seaweed-200 rounded-lg px-3 py-1.5">{{ $translationNotice }}</p>
                        @endif

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Product Name (ID)</label>
                            <input type="text"
                                   wire:model="name_id"
                                   placeholder="Nama produk dalam Bahasa Indonesia..."
                                   class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('name_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Short Description (ID)</label>
                            <input type="text"
                                   wire:model="short_description_id"
                                   placeholder="Deskripsi singkat dalam Bahasa Indonesia..."
                                   class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('short_description_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Full Description (ID)</label>
                            <textarea wire:model="description_id"
                                      rows="2"
                                      placeholder="Deskripsi lengkap dalam Bahasa Indonesia..."
                                      class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600"></textarea>
                            @error('description_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-6 pt-1">
                        <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-coffee-900 cursor-pointer">
                            <input type="checkbox"
                                   wire:model="is_active"
                                   class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                            <span>Active on storefront</span>
                        </label>

                        <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-coffee-900 cursor-pointer">
                            <input type="checkbox"
                                   wire:model="is_featured"
                                   class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                            <span>Featured product</span>
                        </label>
                    </div>

                    @if ($editingId && count($editingVariantMeta) > 0)
                        <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-coffee-700">Variant Prices (IDR)</p>
                                    <p class="text-[11px] text-coffee-500">
                                        Updated prices apply to new orders only &mdash; pending payment and past orders keep their locked checkout total.
                                    </p>
                                </div>
                                @if (count($editingVariantMeta) > 1)
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <div wire:key="idr-bulk-edit-{{ $editingId }}"
                                             x-data="{
                                                 raw: $wire.entangle('bulkEditPrice'),
                                                 display: '',
                                                 fmt(v) { const d = String(v ?? '').replace(/\D/g, '').replace(/^0+(?=\d)/, ''); return d === '' ? '' : d.replace(/\B(?=(\d{3})+(?!\d))/g, '.'); },
                                                 init() {
                                                     this.display = this.fmt(this.raw);
                                                     this.$watch('raw', (val) => {
                                                         const c = this.display.replace(/\D/g, '');
                                                         const cn = c === '' ? null : parseInt(c, 10);
                                                         const nn = (val === null || val === '') ? null : Number(val);
                                                         if (cn !== nn) this.display = this.fmt(val);
                                                     });
                                                 },
                                                 onInput(e) {
                                                     const d = e.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                                                     this.display = this.fmt(d);
                                                     this.raw = d === '' ? null : parseInt(d, 10);
                                                 }
                                             }"
                                             class="flex items-center w-36 rounded-lg border border-coffee-200 bg-white focus-within:border-seaweed-600 focus-within:ring-1 focus-within:ring-seaweed-600 overflow-hidden">
                                            <span class="pl-2.5 pr-1 text-[11px] font-bold text-coffee-500 select-none">Rp.</span>
                                            <input type="text"
                                                   inputmode="numeric"
                                                   x-model="display"
                                                   @input="onInput($event)"
                                                   placeholder="0"
                                                   class="w-full border-0 bg-transparent py-1.5 pr-2.5 pl-0.5 text-xs font-semibold tabular-nums text-right text-coffee-950 focus:ring-0">
                                        </div>
                                        <button type="button"
                                                wire:click="applyBulkVariantPrice"
                                                class="px-3 py-1.5 rounded-lg bg-coffee-900 text-cream-50 text-[11px] font-bold uppercase tracking-wider hover:bg-coffee-800 transition whitespace-nowrap">
                                            Apply All
                                        </button>
                                    </div>
                                @endif
                            </div>

                            @error('bulkEditPrice') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                            @if ($editingPendingOrdersCount > 0)
                                <div class="rounded-xl bg-amber-50 border border-amber-300 px-3.5 py-2 text-xs font-medium text-amber-900">
                                    <strong>{{ $editingPendingOrdersCount }} pending payment {{ $editingPendingOrdersCount === 1 ? 'order' : 'orders' }}</strong> currently include this product &mdash; their locked payment amount will stay at the pre-change price.
                                </div>
                            @endif

                            <div class="divide-y divide-coffee-200/70 rounded-xl border border-coffee-200 bg-white">
                                @foreach ($editingVariantMeta as $vMeta)
                                    <div wire:key="edit-prod-price-{{ $vMeta['id'] }}" class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-coffee-950 truncate">{{ $vMeta['label'] }}</p>
                                            <p class="font-mono text-[10px] text-coffee-500">{{ $vMeta['sku'] }}</p>
                                        </div>
                                        <div class="w-40 shrink-0">
                                            <div wire:key="idr-edit-var-{{ $editingId }}-{{ $vMeta['id'] }}"
                                                 x-data="{
                                                     raw: $wire.entangle('editingVariantPrices.{{ $vMeta['id'] }}'),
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
                                                 class="flex items-center rounded-lg border border-coffee-200 bg-cream-50 focus-within:border-seaweed-600 focus-within:ring-1 focus-within:ring-seaweed-600 overflow-hidden">
                                                <span class="pl-2.5 pr-1 text-[11px] font-bold text-coffee-500 select-none">Rp.</span>
                                                <input type="text"
                                                       inputmode="numeric"
                                                       x-model="display"
                                                       @input="onInput($event)"
                                                       placeholder="0"
                                                       class="w-full border-0 bg-transparent py-1.5 pr-2.5 pl-0.5 text-xs font-semibold tabular-nums text-right text-coffee-950 focus:ring-0">
                                            </div>
                                            @error("editingVariantPrices.{$vMeta['id']}") <p class="text-[11px] text-red-600 mt-0.5">{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (! $editingId)
                        <div class="rounded-2xl bg-seaweed-50/70 border border-seaweed-200 p-4 space-y-3">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox"
                                       wire:model.live="createInitialVariants"
                                       class="mt-0.5 rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                                <span>
                                    <span class="block text-sm font-bold text-coffee-950">Assign initial variant(s) now</span>
                                    <span class="block text-xs text-coffee-600">Products need at least 1 active variant (price &amp; stock) to appear on Shop &amp; Catalogue immediately.</span>
                                </span>
                            </label>

                            @if ($createInitialVariants)
                                <div class="pt-3 border-t border-seaweed-200/80 space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Price (IDR)</label>
                                            <div wire:key="idr-init-price"
                                                 x-data="{
                                                     raw: $wire.entangle('initial_price'),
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
                                                 class="flex items-center rounded-xl border border-coffee-200 bg-white focus-within:border-seaweed-600 focus-within:ring-1 focus-within:ring-seaweed-600 overflow-hidden">
                                                <span class="pl-2.5 pr-1 text-[11px] font-bold text-coffee-500 select-none">Rp.</span>
                                                <input type="text"
                                                       inputmode="numeric"
                                                       x-model="display"
                                                       @input="onInput($event)"
                                                       placeholder="0"
                                                       class="w-full border-0 bg-transparent py-2 pr-2.5 pl-0.5 text-xs font-semibold tabular-nums text-right text-coffee-950 focus:ring-0">
                                            </div>
                                            @error('initial_price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Weight (g)</label>
                                            <input type="number"
                                                   min="0"
                                                   wire:model="initial_weight_grams"
                                                   class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                            @error('initial_weight_grams') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Low-Stock Alert</label>
                                            <input type="number"
                                                   min="0"
                                                   wire:model="initial_low_stock_threshold"
                                                   class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                            @error('initial_low_stock_threshold') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Stock Setup</label>
                                            <select wire:model.live="initial_stock_mode"
                                                    class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                                <option value="shared_new">One shared stock pool for this product</option>
                                                <option value="independent">Separate stock per variant (pre-packed)</option>
                                                <option value="existing_pool">Share from an existing stock pool</option>
                                            </select>
                                        </div>

                                        @if ($initial_stock_mode === 'existing_pool')
                                            <div>
                                                <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Pool Units / Order</label>
                                                <input type="number"
                                                       min="1"
                                                       max="20"
                                                       wire:model="initial_stock_multiplier"
                                                       class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                            </div>
                                        @else
                                            <div>
                                                <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">
                                                    {{ $initial_stock_mode === 'shared_new' ? 'Initial Pool Stock' : 'Initial Stock / Variant' }}
                                                </label>
                                                <input type="number"
                                                       min="0"
                                                       wire:model="initial_stock"
                                                       class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                                @error('initial_stock') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                            </div>
                                        @endif
                                    </div>

                                    @if ($initial_stock_mode === 'existing_pool')
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Existing Stock Pool</label>
                                            <select wire:model="initial_stock_source_variant_id"
                                                    class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                                <option value="">Select stock pool...</option>
                                                @foreach ($stockPoolSources as $source)
                                                    <option value="{{ $source->id }}">{{ $source->product?->name }} &mdash; {{ $source->label }} ({{ $source->sku }})</option>
                                                @endforeach
                                            </select>
                                            @error('initial_stock_source_variant_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                        </div>
                                    @endif

                                    @if ($optionTypes->isNotEmpty())
                                        <div class="space-y-2.5">
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-coffee-700">
                                                Option Combinations (leave unchecked to create 1 standard variant)
                                            </p>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                @foreach ($optionTypes as $type)
                                                    <div wire:key="prod-init-opt-{{ $type->id }}" class="rounded-xl bg-white border border-coffee-200 p-3 space-y-1.5">
                                                        <p class="text-xs font-bold text-coffee-900">{{ $type->name }}</p>
                                                        <div class="flex flex-wrap gap-2">
                                                            @foreach ($type->optionValues as $val)
                                                                <label wire:key="prod-init-opt-val-{{ $val->id }}" class="inline-flex items-center gap-1.5 text-xs text-coffee-800 cursor-pointer">
                                                                    <input type="checkbox"
                                                                           wire:model="initialSelectedOptionIds"
                                                                           value="{{ $val->id }}"
                                                                           class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                                                                    <span>{{ $val->value }}</span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button"
                                wire:click="closeFormModal"
                                class="px-4 py-2.5 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-800 hover:bg-cream-200 transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ $editingId ? 'Save Changes' : 'Create Product' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- In-Place Product Variants & Assign Modal (stays on Products & Images tab) --}}
    @if ($showVariantsModal && $managedVariantsProduct)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-2xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between shrink-0">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-seaweed-200">Product Variants</p>
                        <h3 class="font-serif text-2xl font-bold">{{ $managedVariantsProduct->name }}</h3>
                    </div>
                    <button type="button" wire:click="closeVariantsModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-5 overflow-y-auto">
                    @if ($variantsModalError)
                        <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-semibold text-red-800">
                            {{ $variantsModalError }}
                        </div>
                    @endif

                    @if ($managedVariantsProduct->variants->isNotEmpty())
                        <div class="space-y-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee-700">
                                Current Variants ({{ $managedVariantsProduct->variants->count() }})
                            </p>
                            <div class="divide-y divide-coffee-200/70 rounded-2xl border border-coffee-200 bg-white">
                                @foreach ($managedVariantsProduct->variants as $v)
                                    <div wire:key="prod-var-list-{{ $v->id }}" class="px-4 py-2.5 flex items-center justify-between gap-3 text-xs">
                                        <div class="min-w-0">
                                            <p class="font-bold text-coffee-950 truncate">{{ $v->label }}</p>
                                            <p class="font-mono text-[10px] text-coffee-500">{{ $v->sku }}</p>
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0">
                                            <span class="font-bold text-coffee-950 tabular-nums">Rp {{ number_format($v->price, 0, ',', '.') }}</span>
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $v->available_stock > 0 ? 'bg-seaweed-100 text-seaweed-800' : 'bg-red-100 text-red-800' }}">
                                                {{ $v->available_stock }} avail
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (! $managedVariantsProduct->trashed())
                        <form wire:submit="assignVariantsFromModal" class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 space-y-4">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-coffee-700">
                                    {{ $managedVariantsProduct->variants->isEmpty() ? 'Assign Variants to Publish on Shop' : 'Assign Additional Variants' }}
                                </p>
                                <p class="text-[11px] text-coffee-500 mt-0.5">
                                    Pick options below (or leave unchecked for 1 standard variant). Existing combinations are skipped automatically.
                                </p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Price (IDR)</label>
                                    <div wire:key="idr-modal-assign-{{ $managedVariantsProduct->id }}"
                                         x-data="{
                                             raw: $wire.entangle('modal_assign_price'),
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
                                         class="flex items-center rounded-xl border border-coffee-200 bg-white focus-within:border-seaweed-600 focus-within:ring-1 focus-within:ring-seaweed-600 overflow-hidden">
                                        <span class="pl-2.5 pr-1 text-[11px] font-bold text-coffee-500 select-none">Rp.</span>
                                        <input type="text"
                                               inputmode="numeric"
                                               x-model="display"
                                               @input="onInput($event)"
                                               placeholder="0"
                                               class="w-full border-0 bg-transparent py-2 pr-2.5 pl-0.5 text-xs font-semibold tabular-nums text-right text-coffee-950 focus:ring-0">
                                    </div>
                                    @error('modal_assign_price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Weight (g)</label>
                                    <input type="number"
                                           min="0"
                                           wire:model="modal_assign_weight_grams"
                                           class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                    @error('modal_assign_weight_grams') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Low-Stock Alert</label>
                                    <input type="number"
                                           min="0"
                                           wire:model="modal_assign_low_stock_threshold"
                                           class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                    @error('modal_assign_low_stock_threshold') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Stock Setup</label>
                                    <select wire:model.live="modal_assign_stock_mode"
                                            class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                        <option value="shared_new">One shared stock pool for this product</option>
                                        <option value="independent">Separate stock per variant (pre-packed)</option>
                                        <option value="existing_pool">Share from an existing stock pool</option>
                                    </select>
                                </div>

                                @if ($modal_assign_stock_mode === 'existing_pool')
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Pool Units / Order</label>
                                        <input type="number"
                                               min="1"
                                               max="20"
                                               wire:model="modal_assign_stock_multiplier"
                                               class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                    </div>
                                @else
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">
                                            {{ $modal_assign_stock_mode === 'shared_new' ? 'Initial Pool Stock' : 'Initial Stock / Variant' }}
                                        </label>
                                        <input type="number"
                                               min="0"
                                               wire:model="modal_assign_initial_stock"
                                               class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                        @error('modal_assign_initial_stock') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                @endif
                            </div>

                            @if ($modal_assign_stock_mode === 'existing_pool')
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Existing Stock Pool</label>
                                    <select wire:model="modal_assign_stock_source_variant_id"
                                            class="w-full rounded-xl border-coffee-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                        <option value="">Select stock pool...</option>
                                        @foreach ($stockPoolSources as $source)
                                            <option value="{{ $source->id }}">{{ $source->product?->name }} &mdash; {{ $source->label }} ({{ $source->sku }})</option>
                                        @endforeach
                                    </select>
                                    @error('modal_assign_stock_source_variant_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            @if ($modalOptionTypes->isNotEmpty())
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach ($modalOptionTypes as $type)
                                        <div wire:key="modal-opt-type-{{ $type->id }}" class="rounded-xl bg-white border border-coffee-200 p-3 space-y-1.5">
                                            <p class="text-xs font-bold text-coffee-900">{{ $type->name }}</p>
                                            <div class="flex flex-wrap gap-2.5">
                                                @foreach ($type->optionValues as $val)
                                                    <label wire:key="modal-opt-val-{{ $val->id }}" class="inline-flex items-center gap-1.5 text-xs text-coffee-800 cursor-pointer">
                                                        <input type="checkbox"
                                                               wire:model="modalSelectedOptionIds"
                                                               value="{{ $val->id }}"
                                                               class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                                                        <span>{{ $val->value }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="pt-3 border-t border-coffee-200 flex items-center justify-end gap-3">
                                <button type="button"
                                        wire:click="closeVariantsModal"
                                        class="px-4 py-2 rounded-xl border border-coffee-200 bg-cream-50 text-xs font-bold uppercase tracking-wider text-coffee-800 hover:bg-cream-200 transition">
                                    Cancel
                                </button>
                                <button type="submit"
                                        class="px-5 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                    Assign Variants
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Archive Confirmation Modal --}}
    @if ($showArchiveModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-amber-200">Confirm Archive</p>
                        <h3 class="font-serif text-2xl font-bold">Archive &ldquo;{{ $archivingProductName }}&rdquo;</h3>
                    </div>
                    <button type="button" wire:click="closeArchiveModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <p class="text-sm text-coffee-800 leading-relaxed">
                        Archiving <strong>{{ $archivingProductName }}</strong>
                        @if ($archivingVariantCount > 0)
                            hides this product and its <strong>{{ $archivingVariantCount }} {{ $archivingVariantCount === 1 ? 'variant' : 'variants' }}</strong>
                        @else
                            hides this product
                        @endif
                        from Shop &amp; Catalogue while preserving past orders and inventory logs. You can restore it anytime under <em>Archived Only</em>.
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

    {{-- Product Images Modal --}}
    @if ($showImagesModal && $managedProduct)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-2xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between shrink-0">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-seaweed-200">Product Gallery</p>
                        <h3 class="font-serif text-2xl font-bold">{{ $managedProduct->name }}</h3>
                    </div>
                    <button type="button" wire:click="closeImagesModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-6 overflow-y-auto">
                    {{-- Upload New Image Form --}}
                    <form wire:submit="uploadImage" class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-coffee-700">Upload New Image (JPG, PNG, WebP &mdash; max 2 MB)</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <input type="file"
                                       wire:model="newImage"
                                       accept="image/jpeg,image/png,image/webp"
                                       class="block w-full text-xs text-coffee-800 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-seaweed-100 file:text-seaweed-800 hover:file:bg-seaweed-200">
                                @error('newImage') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <input type="text"
                                       wire:model="newImageAlt"
                                       placeholder="Alt text (optional)"
                                       class="w-full rounded-xl border-coffee-200 bg-cream-50 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                @error('newImageAlt') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="flex items-center justify-end">
                            <button type="submit"
                                    wire:loading.attr="disabled"
                                    class="px-4 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                Upload Image
                            </button>
                        </div>
                    </form>

                    {{-- Existing Images Grid --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @forelse ($managedProduct->images as $image)
                            <div wire:key="product-image-{{ $image->id }}" class="rounded-2xl bg-cream-100 border border-coffee-200 overflow-hidden flex flex-col">
                                <div class="aspect-[4/3] bg-cream-200 relative">
                                    <img src="{{ $image->url }}"
                                         alt="{{ $image->alt_text ?? $managedProduct->name }}"
                                         class="w-full h-full object-cover">
                                    @if ($image->is_primary)
                                        <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-full bg-seaweed-600 text-cream-50 text-[10px] font-bold uppercase tracking-wider shadow">
                                            Primary
                                        </span>
                                    @endif
                                </div>
                                <div class="p-3 flex items-center justify-between gap-2 text-xs">
                                    @if (! $image->is_primary)
                                        <button type="button"
                                                wire:click="setPrimaryImage({{ $image->id }})"
                                                class="px-2.5 py-1 rounded-lg bg-seaweed-100 text-seaweed-800 font-semibold hover:bg-seaweed-200 transition">
                                            Set Primary
                                        </button>
                                    @else
                                        <span class="text-coffee-500 font-medium truncate">{{ $image->alt_text ?? 'Primary image' }}</span>
                                    @endif

                                    <button type="button"
                                            wire:click="deleteImage({{ $image->id }})"
                                            wire:confirm="Remove this product image?"
                                            class="px-2.5 py-1 rounded-lg border border-red-200 bg-red-50 text-red-700 font-semibold hover:bg-red-100 transition shrink-0">
                                        Remove
                                    </button>
                                </div>
                            </div>
                        @empty
                            <p class="sm:col-span-2 text-center text-sm text-coffee-600 py-6">
                                No images uploaded yet for this product.
                            </p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

