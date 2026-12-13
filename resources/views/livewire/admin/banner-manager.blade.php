<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-50 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-800 flex items-center justify-between gap-4">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', null)" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">
                Dismiss
            </button>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-coffee-700">
            Manage visual homepage <strong>Hero</strong> and <strong>Catalogue Top (Menu Board)</strong> banners.
            Text-only <strong>Promo Strip</strong> announcements are managed under <strong>Homepage Sections</strong>.
        </p>
        <button type="button"
                wire:click="openCreateModal"
                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-sm transition shrink-0">
            + Add Banner
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @forelse ($banners as $banner)
            <div wire:key="banner-{{ $banner->id }}" class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden flex flex-col">
                <div class="aspect-[16/8] bg-cream-200 relative">
                    <img src="{{ $banner->url }}" alt="{{ $banner->title }}" class="w-full h-full object-cover">
                    <div class="absolute top-3 left-3 flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-full bg-coffee-900/90 text-cream-50 text-[10px] font-bold uppercase tracking-wider">
                            {{ $banner->placement->value === 'catalogue_top' ? 'Menu Board' : str_replace('_', ' ', $banner->placement->value) }}
                        </span>
                        <span class="px-2.5 py-1 rounded-full bg-cream-50/90 text-coffee-900 text-[10px] font-bold">
                            Order #{{ $banner->sort_order }}
                        </span>
                    </div>
                </div>

                <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <h3 class="font-serif text-2xl font-bold text-coffee-950">{{ $banner->title }}</h3>
                            @if (filled($banner->title_id))
                                <span class="px-1.5 py-0.5 rounded bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase" title="Indonesian translation saved">ID</span>
                            @endif
                        </div>
                        @if ($banner->subtitle)
                            <p class="text-xs text-coffee-600 leading-relaxed">{{ $banner->subtitle }}</p>
                        @endif
                        @if ($banner->link_url)
                            <p class="font-mono text-[11px] text-seaweed-700 pt-1">Link: {{ $banner->link_url }}</p>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-coffee-200/70 flex items-center justify-between gap-2">
                        <button type="button"
                                wire:click="toggleActive({{ $banner->id }})"
                                class="px-3 py-1 rounded-full text-xs font-bold transition {{ $banner->is_active ? 'bg-seaweed-100 text-seaweed-800 hover:bg-seaweed-200' : 'bg-coffee-200/70 text-coffee-700 hover:bg-coffee-200' }}">
                            {{ $banner->is_active ? 'Active' : 'Hidden' }}
                        </button>

                        <div class="space-x-2">
                            <button type="button"
                                    wire:click="openEditModal({{ $banner->id }})"
                                    class="px-3 py-1.5 rounded-lg border border-coffee-200 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                                Edit
                            </button>
                            <button type="button"
                                    wire:click="deleteBanner({{ $banner->id }})"
                                    wire:confirm="Delete banner {{ $banner->title }}?"
                                    class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="lg:col-span-2 rounded-3xl bg-cream-50 border border-coffee-200 p-10 text-center text-coffee-600">
                No banners configured yet.
            </div>
        @endforelse
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-2xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between shrink-0">
                    <h3 class="font-serif text-2xl font-bold">{{ $editingId ? 'Edit Banner' : 'New Banner' }}</h3>
                    <button type="button" wire:click="closeModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">Close</button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4 overflow-y-auto">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Title (EN)</label>
                        <input type="text" wire:model="title" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Subtitle (EN)</label>
                        <input type="text" wire:model="subtitle" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        @error('subtitle') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-2xl border border-seaweed-200 bg-seaweed-50/60 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-seaweed-800">Indonesian Translation (ID)</p>
                                <p class="text-[11px] text-coffee-600">Optional — edit freely before clicking Save.</p>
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
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Title (ID)</label>
                            <input type="text" wire:model="title_id" placeholder="Judul banner dalam Bahasa Indonesia..." class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('title_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Subtitle (ID)</label>
                            <input type="text" wire:model="subtitle_id" placeholder="Subjudul banner dalam Bahasa Indonesia..." class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('subtitle_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Upload Image (Optional)</label>
                            <input type="file" wire:model="imageUpload" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-coffee-800 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-seaweed-100 file:text-seaweed-800">
                            @error('imageUpload') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Or Asset Path / URL</label>
                            <input type="text" wire:model="image_path" placeholder="seduh-assets/seduh-menu.jpg" class="w-full rounded-xl border-coffee-200 bg-cream-100 font-mono text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('image_path') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Placement</label>
                            <select wire:model="placement" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                @foreach ($placements as $p)
                                    <option value="{{ $p->value }}">
                                        {{ $p->value === 'catalogue_top' ? 'Catalogue Top (Menu Board)' : ucfirst($p->value) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Sort Order</label>
                            <input type="number" min="0" wire:model="sort_order" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Link URL</label>
                            <input type="text" wire:model="link_url" placeholder="/catalogue" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Starts At (Optional)</label>
                            <input type="datetime-local" wire:model="starts_at" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Ends At (Optional)</label>
                            <input type="datetime-local" wire:model="ends_at" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('ends_at') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-coffee-900 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                        <span>Active banner</span>
                    </label>

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button" wire:click="closeModal" class="px-4 py-2.5 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-800 hover:bg-cream-200 transition">Cancel</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ $editingId ? 'Save Changes' : 'Create Banner' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
