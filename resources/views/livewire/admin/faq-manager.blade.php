<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-50 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-800 flex items-center justify-between gap-4">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', null)" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">Dismiss</button>
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-2xl bg-red-50 border border-red-200 px-5 py-3.5 text-sm font-medium text-red-800 flex items-center justify-between gap-4">
            <span>{{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', null)" class="text-xs font-bold uppercase tracking-wider text-red-700 hover:underline">Dismiss</button>
        </div>
    @endif

    {{-- FAQ Categories Quick Manager --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <form wire:submit="createCategory" class="flex-1 flex flex-col sm:flex-row sm:items-end gap-3">
                <div class="flex-1">
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Add FAQ Category (EN)</label>
                    <input type="text" wire:model="newCategoryName" placeholder="e.g., Shipping &amp; Payment" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                    @error('newCategoryName') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="flex-1">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-seaweed-700">Category Name (ID)</label>
                        <button type="button" wire:click="autoFillCategoryIndonesian" class="text-[11px] font-bold text-coffee-800 hover:underline">Auto-fill ID</button>
                    </div>
                    <input type="text" wire:model="newCategoryNameId" placeholder="cth., Pengiriman &amp; Pembayaran" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                    @error('newCategoryNameId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition shrink-0">
                    + Add Category
                </button>
            </form>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach ($categories as $cat)
                <div wire:key="faq-cat-{{ $cat->id }}" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-cream-200 border border-coffee-200 text-xs font-semibold text-coffee-900">
                    <span>{{ $cat->name }} ({{ $cat->faqs_count }})</span>
                    <button type="button"
                            wire:click="deleteCategory({{ $cat->id }})"
                            wire:confirm="Delete FAQ category {{ $cat->name }}?"
                            class="text-red-700 hover:text-red-900 font-bold"
                            title="Delete category">
                        &times;
                    </button>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Filter + Create FAQ --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <select wire:model.live="categoryFilter" class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600 sm:max-w-xs w-full">
            <option value="">All FAQ Categories</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
            @endforeach
        </select>

        <button type="button"
                wire:click="openCreateModal"
                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-sm transition shrink-0">
            + Add FAQ
        </button>
    </div>

    {{-- FAQs List --}}
    <div class="space-y-3">
        @forelse ($faqs as $faq)
            <div wire:key="faq-{{ $faq->id }}" class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm space-y-2.5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1 flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-cream-200 text-coffee-800 text-[10px] font-bold uppercase tracking-wider">
                                {{ $faq->faqCategory?->name ?? 'General' }}
                            </span>
                            <span class="text-[11px] font-mono text-coffee-500">#{{ $faq->sort_order }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <h4 class="font-bold text-coffee-950 text-base">{{ $faq->question }}</h4>
                            @if (filled($faq->question_id))
                                <span class="px-1.5 py-0.5 rounded bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase" title="Indonesian translation saved">ID</span>
                            @endif
                        </div>
                        <p class="text-sm text-coffee-700 leading-relaxed">{{ $faq->answer }}</p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button"
                                wire:click="togglePublished({{ $faq->id }})"
                                class="px-3 py-1 rounded-full text-xs font-bold transition {{ $faq->is_published ? 'bg-seaweed-100 text-seaweed-800 hover:bg-seaweed-200' : 'bg-coffee-200/70 text-coffee-700 hover:bg-coffee-200' }}">
                            {{ $faq->is_published ? 'Published' : 'Hidden' }}
                        </button>
                        <button type="button" wire:click="openEditModal({{ $faq->id }})" class="px-3 py-1.5 rounded-lg border border-coffee-200 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">Edit</button>
                        <button type="button" wire:click="deleteFaq({{ $faq->id }})" wire:confirm="Delete this FAQ?" class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">Delete</button>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-10 text-center text-coffee-600">
                No FAQs found for this filter.
            </div>
        @endforelse
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-2xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between shrink-0">
                    <h3 class="font-serif text-2xl font-bold">{{ $editingId ? 'Edit FAQ' : 'New FAQ' }}</h3>
                    <button type="button" wire:click="closeModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">Close</button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4 overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Category</label>
                            <select wire:model="faq_category_id" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                <option value="">Select category...</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('faq_category_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Order</label>
                            <input type="number" min="0" wire:model="sort_order" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Question (EN)</label>
                        <input type="text" wire:model="question" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        @error('question') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Answer (EN)</label>
                        <textarea wire:model="answer" rows="3" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600"></textarea>
                        @error('answer') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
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
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Question (ID)</label>
                            <input type="text" wire:model="question_id" placeholder="Pertanyaan dalam Bahasa Indonesia..." class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('question_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Answer (ID)</label>
                            <textarea wire:model="answer_id" rows="3" placeholder="Jawaban dalam Bahasa Indonesia..." class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600"></textarea>
                            @error('answer_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-coffee-900 cursor-pointer">
                        <input type="checkbox" wire:model="is_published" class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                        <span>Published on homepage</span>
                    </label>

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button" wire:click="closeModal" class="px-4 py-2.5 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-800 hover:bg-cream-200 transition">Cancel</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ $editingId ? 'Save Changes' : 'Create FAQ' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
