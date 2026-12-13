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

    {{-- Toolbar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="w-full sm:max-w-sm">
            <input type="search"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search category name or slug..."
                   class="w-full rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600">
        </div>

        <button type="button"
                wire:click="openCreateModal"
                class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-sm transition">
            + Add Category
        </button>
    </div>

    {{-- Categories Table --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-coffee-700 text-xs uppercase tracking-wider">
                    <tr>
                        <th wire:click="sortBy('sort_order')"
                            title="Click to sort by order"
                            class="px-5 py-3.5 text-left font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'sort_order' ? 'text-coffee-950' : '' }}">
                            Order
                        </th>
                        <th wire:click="sortBy('name')"
                            title="Click to sort by category name"
                            class="px-5 py-3.5 text-left font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'name' ? 'text-coffee-950' : '' }}">
                            Category
                        </th>
                        <th wire:click="sortBy('slug')"
                            title="Click to sort by slug"
                            class="px-5 py-3.5 text-left font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'slug' ? 'text-coffee-950' : '' }}">
                            Slug
                        </th>
                        <th wire:click="sortBy('active_products_count')"
                            title="Click to sort by product count"
                            class="px-5 py-3.5 text-center font-bold cursor-pointer select-none hover:text-coffee-950 transition {{ $sortField === 'active_products_count' ? 'text-coffee-950' : '' }}">
                            Products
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
                    @forelse ($categories as $category)
                        <tr wire:key="category-{{ $category->id }}" class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-4 font-semibold text-coffee-700">{{ $category->sort_order }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <div class="font-bold text-coffee-950">{{ $category->name }}</div>
                                    @if (filled($category->name_id))
                                        <span class="px-1.5 py-0.5 rounded bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase" title="Indonesian translation saved">ID</span>
                                    @endif
                                </div>
                                @if ($category->description)
                                    <div class="text-xs text-coffee-600 line-clamp-1 max-w-md mt-0.5">{{ $category->description }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-coffee-600">{{ $category->slug }}</td>
                            <td class="px-5 py-4 text-center">
                                <span class="px-2.5 py-1 rounded-full bg-cream-200 text-coffee-800 text-xs font-semibold">
                                    {{ $category->active_products_count }}
                                    @if ($category->total_products_count > $category->active_products_count)
                                        <span class="text-coffee-500">({{ $category->total_products_count }} total)</span>
                                    @endif
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <button type="button"
                                        wire:click="toggleActive({{ $category->id }})"
                                        class="px-3 py-1 rounded-full text-xs font-bold transition {{ $category->is_active ? 'bg-seaweed-100 text-seaweed-800 hover:bg-seaweed-200' : 'bg-coffee-200/70 text-coffee-700 hover:bg-coffee-200' }}">
                                    {{ $category->is_active ? 'Active' : 'Hidden' }}
                                </button>
                            </td>
                            <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                                <button type="button"
                                        wire:click="openEditModal({{ $category->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-coffee-200 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                                    Edit
                                </button>
                                <button type="button"
                                        wire:click="deleteCategory({{ $category->id }})"
                                        wire:confirm="Delete category {{ $category->name }}?"
                                        class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-coffee-600">
                                No categories match your search.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $categories->links() }}
            </div>
        @endif
    </div>

    {{-- Create / Edit Modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <h3 class="font-serif text-2xl font-bold">
                        {{ $editingId ? 'Edit Category' : 'New Category' }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4 overflow-y-auto max-h-[80vh]">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Name (EN)</label>
                        <input type="text"
                               wire:model.live="name"
                               class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Slug</label>
                        <input type="text"
                               wire:model="slug"
                               class="w-full rounded-xl border-coffee-200 bg-cream-100 font-mono text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        @error('slug') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Description (EN)</label>
                        <textarea wire:model="description"
                                  rows="2"
                                  class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600"></textarea>
                        @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-2xl border border-seaweed-200 bg-seaweed-50/60 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-seaweed-800">Indonesian Translation (ID)</p>
                                <p class="text-[11px] text-coffee-600">Optional — falls back to English if blank. Edit anytime after auto-fill.</p>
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
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Name (ID)</label>
                            <input type="text"
                                   wire:model="name_id"
                                   placeholder="Nama kategori dalam Bahasa Indonesia..."
                                   class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('name_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Description (ID)</label>
                            <textarea wire:model="description_id"
                                      rows="2"
                                      placeholder="Deskripsi kategori dalam Bahasa Indonesia..."
                                      class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600"></textarea>
                            @error('description_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Sort Order</label>
                            <input type="number"
                                   min="0"
                                   wire:model="sort_order"
                                   class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('sort_order') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <label class="inline-flex items-center gap-2.5 pt-5 text-sm font-semibold text-coffee-900 cursor-pointer">
                            <input type="checkbox"
                                   wire:model="is_active"
                                   class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                            <span>Active on storefront</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button"
                                wire:click="closeModal"
                                class="px-4 py-2.5 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-800 hover:bg-cream-200 transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ $editingId ? 'Save Changes' : 'Create Category' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
