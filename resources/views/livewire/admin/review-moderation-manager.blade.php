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

    {{-- Summary Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Total Reviews</p>
            <p class="font-serif text-3xl font-bold text-coffee-950 mt-1">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-seaweed-700">Verified Purchases</p>
            <p class="font-serif text-3xl font-bold text-seaweed-700 mt-1">{{ $summary['verified'] }}</p>
        </div>
        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Booth Testimonials</p>
            <p class="font-serif text-3xl font-bold text-coffee-950 mt-1">{{ $summary['manual'] }}</p>
        </div>
    </div>

    {{-- Filters & Create Action --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 flex-1">
            <input type="search"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search reviewer, product, or comment..."
                   class="flex-1 min-w-[200px] rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600">

            <select wire:model.live="sourceFilter" class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                <option value="all">All Sources</option>
                <option value="verified">Verified Purchases</option>
                <option value="manual">Booth Testimonials</option>
            </select>

            <select wire:model.live="statusFilter" class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                <option value="all">All Statuses</option>
                <option value="published">Published Only</option>
                <option value="hidden">Hidden / Pending</option>
                <option value="featured">Featured Only</option>
            </select>

            <select wire:model.live="ratingFilter" class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                <option value="">All Ratings</option>
                @foreach ([5, 4, 3, 2, 1] as $stars)
                    <option value="{{ $stars }}">{{ $stars }} Stars</option>
                @endforeach
            </select>
        </div>

        <button type="button"
                wire:click="openCreateModal"
                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-sm transition shrink-0">
            + Add Booth Testimonial
        </button>
    </div>

    {{-- Reviews Table --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-coffee-700 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-bold">Reviewer &amp; Source</th>
                        <th class="px-5 py-3.5 text-center font-bold">Rating</th>
                        <th class="px-5 py-3.5 text-left font-bold">Comment</th>
                        <th class="px-5 py-3.5 text-center font-bold">Published</th>
                        <th class="px-5 py-3.5 text-center font-bold">Featured</th>
                        <th class="px-5 py-3.5 text-right font-bold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($reviews as $review)
                        <tr wire:key="review-{{ $review->id }}" class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-coffee-950">{{ $review->display_author }}</span>
                                    @if ($review->is_verified_purchase)
                                        <span class="px-2 py-0.5 rounded-full bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase tracking-wider">
                                            Verified Purchase
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-cream-200 text-coffee-800 text-[10px] font-bold uppercase tracking-wider">
                                            Booth Testimonial
                                        </span>
                                    @endif
                                    @if (filled($review->comment_id) || filled($review->reviewer_role_id))
                                        <span class="px-2 py-0.5 rounded-full bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase tracking-wider">
                                            ID
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-coffee-600 mt-0.5">{{ $review->display_product_name }}</div>
                                <div class="text-[11px] text-coffee-500">
                                    @if ($review->is_verified_purchase)
                                        <span class="font-mono">{{ $review->orderItem?->order?->order_number }}</span>
                                    @else
                                        {{ $review->reviewer_role ?: 'Booth Testimonial' }}
                                        @if (filled($review->reviewer_role_id))
                                            <span class="text-seaweed-700">&middot; ID: {{ $review->reviewer_role_id }}</span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full bg-cream-200 text-coffee-900 text-xs font-bold">
                                    {{ $review->rating }} / 5
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs text-coffee-700 max-w-md leading-relaxed">
                                <div>{{ $review->comment ?: 'No written comment.' }}</div>
                                @if (filled($review->comment_id))
                                    <div class="mt-1 text-[11px] text-coffee-600 italic">
                                        ID: {{ \Illuminate\Support\Str::limit($review->comment_id, 120) }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                <button type="button"
                                        wire:click="togglePublished({{ $review->id }})"
                                        class="px-3 py-1 rounded-full text-xs font-bold transition {{ $review->is_published ? 'bg-seaweed-100 text-seaweed-800 hover:bg-seaweed-200' : 'bg-coffee-200/70 text-coffee-700 hover:bg-coffee-200' }}">
                                    {{ $review->is_published ? 'Published' : 'Hidden' }}
                                </button>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <button type="button"
                                        wire:click="toggleFeatured({{ $review->id }})"
                                        class="px-3 py-1 rounded-full text-xs font-bold transition {{ $review->is_featured ? 'bg-coffee-900 text-cream-50 hover:bg-coffee-800' : 'bg-cream-200 text-coffee-700 hover:bg-cream-300' }}">
                                    {{ $review->is_featured ? 'Featured' : 'Standard' }}
                                </button>
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                @if (! $review->is_verified_purchase)
                                    <button type="button"
                                            wire:click="openEditModal({{ $review->id }})"
                                            class="px-3 py-1.5 rounded-lg border border-coffee-200 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                                        Edit
                                    </button>
                                @else
                                    <button type="button"
                                            wire:click="openTranslationModal({{ $review->id }})"
                                            class="px-3 py-1.5 rounded-lg border border-seaweed-200 bg-seaweed-50 text-xs font-semibold text-seaweed-800 hover:bg-seaweed-100 transition">
                                        Translate ID
                                    </button>
                                @endif
                                <button type="button"
                                        wire:click="deleteReview({{ $review->id }})"
                                        wire:confirm="Permanently delete this review by {{ $review->display_author }}?"
                                        class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-coffee-600">
                                No customer reviews or booth testimonials match this filter yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reviews->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $reviews->links() }}
            </div>
        @endif
    </div>

    {{-- Create / Edit Booth Testimonial Modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm overflow-y-auto">
            <div class="w-full max-w-xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden my-8">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-seaweed-200">Booth Testimonial</p>
                        <h3 class="font-serif text-2xl font-bold">{{ $editingId ? 'Edit Booth Testimonial' : 'Add Booth Testimonial' }}</h3>
                    </div>
                    <button type="button" wire:click="closeModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">Close</button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4 overflow-y-auto max-h-[80vh]">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Reviewer Name *</label>
                            <input type="text" wire:model="reviewer_name" placeholder="Nelly" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('reviewer_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Role / Context (EN)</label>
                            <input type="text" wire:model="reviewer_role" placeholder="BINUS Anggrek Student" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('reviewer_role') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Product (Optional)</label>
                            <select wire:model="product_id" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                <option value="">General Seduh Brand</option>
                                @foreach ($products as $prod)
                                    <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                                @endforeach
                            </select>
                            @error('product_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Rating *</label>
                            <select wire:model="rating" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                @foreach ([5, 4, 3, 2, 1] as $stars)
                                    <option value="{{ $stars }}">{{ $stars }} / 5 Stars</option>
                                @endforeach
                            </select>
                            @error('rating') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Review Comment (EN) *</label>
                        <textarea rows="3" wire:model="comment" placeholder="What did the customer love at the BINUS Anggrek West Lobby booth?" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600"></textarea>
                        @error('comment') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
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
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Role / Context (ID)</label>
                            <input type="text"
                                   wire:model="reviewer_role_id"
                                   placeholder="Mahasiswa BINUS Anggrek..."
                                   class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('reviewer_role_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Review Comment (ID)</label>
                            <textarea rows="3"
                                      wire:model="comment_id"
                                      placeholder="Testimoni dalam Bahasa Indonesia..."
                                      class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600"></textarea>
                            @error('comment_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-6">
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-coffee-900 cursor-pointer">
                            <input type="checkbox" wire:model="is_published" class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                            <span>Published on Storefront</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-coffee-900 cursor-pointer">
                            <input type="checkbox" wire:model="is_featured" class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                            <span>Featured on Homepage</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button" wire:click="closeModal" class="px-4 py-2.5 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-800 hover:bg-cream-200 transition">Cancel</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ $editingId ? 'Save Testimonial' : 'Add Testimonial' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Dedicated Verified Review Translation (ID) Modal --}}
    @if ($showTranslationModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm overflow-y-auto">
            <div class="w-full max-w-lg rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden my-8">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-seaweed-200">Verified Review Translation</p>
                        <h3 class="font-serif text-2xl font-bold">Translate Comment (ID)</h3>
                    </div>
                    <button type="button" wire:click="closeTranslationModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">Close</button>
                </div>

                <form wire:submit="saveTranslation" class="p-6 space-y-4">
                    <div class="rounded-2xl border border-coffee-200 bg-white p-4 space-y-1">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-coffee-500">Original Customer Review (Read-Only)</p>
                        <p class="text-sm text-coffee-900 leading-relaxed">{{ $translatingSourceComment ?: 'No written comment.' }}</p>
                    </div>

                    <div class="rounded-2xl border border-seaweed-200 bg-seaweed-50/60 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-seaweed-800">Indonesian Translation (ID)</p>
                                <p class="text-[11px] text-coffee-600">Only the Indonesian translation is saved; original rating &amp; review stay untouched.</p>
                            </div>
                            <button type="button"
                                    wire:click="autoFillTranslationModal"
                                    wire:loading.attr="disabled"
                                    wire:target="autoFillTranslationModal"
                                    class="px-3 py-1.5 rounded-lg bg-coffee-900 text-cream-50 text-[11px] font-bold uppercase tracking-wider hover:bg-coffee-800 transition shrink-0">
                                <span wire:loading.remove wire:target="autoFillTranslationModal">Auto-fill ID</span>
                                <span wire:loading wire:target="autoFillTranslationModal">Translating...</span>
                            </button>
                        </div>

                        @if ($translationModalNotice)
                            <p class="text-[11px] font-medium text-coffee-800 bg-white border border-seaweed-200 rounded-lg px-3 py-1.5">{{ $translationModalNotice }}</p>
                        @endif

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Comment (ID)</label>
                            <textarea rows="3"
                                      wire:model="translatingCommentId"
                                      placeholder="Terjemahan ulasan dalam Bahasa Indonesia..."
                                      class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600"></textarea>
                            @error('translatingCommentId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button" wire:click="closeTranslationModal" class="px-4 py-2.5 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-800 hover:bg-cream-200 transition">Cancel</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            Save Translation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
