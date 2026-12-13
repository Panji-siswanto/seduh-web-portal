<div class="space-y-12" wire:poll.visible.5s>
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-100 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-900 flex flex-wrap items-center justify-between gap-3">
            <span>{{ $statusMessage }}</span>
            @if (\Illuminate\Support\Facades\Route::has('cart'))
                <a href="{{ route('cart') }}" class="text-xs font-bold uppercase tracking-wider text-seaweed-800 underline">
                    Go to Cart &rarr;
                </a>
            @endif
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-2xl bg-red-50 border border-red-200 px-5 py-3.5 text-sm font-medium text-red-800">
            {{ $errorMessage }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div class="lg:col-span-6 space-y-4">
            <div class="aspect-[4/3] rounded-3xl overflow-hidden bg-cream-200 border border-coffee-200 shadow-sm">
                <img src="{{ $activeImageUrl }}"
                     alt="{{ $product->name }}"
                     class="w-full h-full object-cover" />
            </div>

            @if ($product->images->count() > 1)
                <div class="grid grid-cols-4 gap-3">
                    @foreach ($product->images as $img)
                        <button type="button"
                                wire:click="selectImage('{{ $img->url }}')"
                                class="aspect-square rounded-2xl overflow-hidden border-2 transition {{ $activeImageUrl === $img->url ? 'border-seaweed-600' : 'border-coffee-200 hover:border-coffee-400' }}">
                            <img src="{{ $img->url }}"
                                 alt="{{ $img->alt_text ?? $product->name }}"
                                 class="w-full h-full object-cover" />
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="lg:col-span-6 rounded-3xl bg-cream-50 border border-coffee-200 p-6 sm:p-8 shadow-sm space-y-6">
            <div>
                <span class="inline-flex px-3 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-[11px] font-bold uppercase tracking-wider">
                    {{ $product->category?->name ?? 'Seduh Menu' }}
                </span>
                <h2 class="font-serif text-4xl font-bold text-coffee-950 mt-2">{{ $product->name }}</h2>
                @if ($product->short_description)
                    <p class="text-sm font-medium text-seaweed-700 mt-1">{{ $product->short_description }}</p>
                @endif
                @if ($product->description)
                    <p class="text-sm text-coffee-700 leading-relaxed mt-3">{{ $product->description }}</p>
                @endif
            </div>

            @if ($selectedVariant)
                @php
                    $available = $selectedStockContext['available'] ?? $selectedVariant->available_stock;
                    $inCartQty = $selectedStockContext['in_cart'] ?? 0;
                @endphp
                <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Selected Variant Price</p>
                        <p class="font-serif text-3xl font-bold text-coffee-950 mt-0.5">
                            Rp {{ number_format($selectedVariant->price, 0, ',', '.') }}
                        </p>
                        <p class="text-xs text-coffee-600 mt-0.5">
                            {{ $selectedVariant->label }} &middot; {{ $selectedVariant->weight_grams }}g
                        </p>
                    </div>
                    <div class="text-right space-y-1">
                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold {{ $available > 0 ? 'bg-seaweed-100 text-seaweed-800' : 'bg-red-100 text-red-800' }}">
                            {{ $available > 0 ? $available.' available' : 'Out of Stock' }}
                        </span>
                        @if ($inCartQty > 0)
                            <p class="text-[11px] font-semibold text-coffee-700">
                                {{ $inCartQty }} already in your cart
                            </p>
                        @endif
                        @if ($otherCartsCount > 0)
                            <p class="text-[11px] font-bold text-amber-800">
                                In {{ $otherCartsCount }} other {{ $otherCartsCount === 1 ? 'cart' : 'carts' }}
                            </p>
                        @endif
                    </div>
                </div>
            @endif

            <div class="space-y-2.5">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-700">Select Variant</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @forelse ($product->variants as $variant)
                        @php
                            $vAvail = $variant->available_stock;
                            $isSelected = $selectedVariantId === $variant->id;
                        @endphp
                        <button type="button"
                                wire:click="selectVariant({{ $variant->id }})"
                                class="text-left rounded-2xl border p-3.5 transition {{ $isSelected ? 'border-seaweed-600 bg-seaweed-50 shadow-sm' : 'border-coffee-200 bg-white hover:border-coffee-400' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-sm text-coffee-950">{{ $variant->label }}</span>
                                <span class="text-xs font-bold text-seaweed-700">Rp {{ number_format($variant->price, 0, ',', '.') }}</span>
                            </div>
                            <p class="text-[11px] mt-1 {{ $vAvail > 0 ? 'text-coffee-600' : 'text-red-600 font-semibold' }}">
                                {{ $vAvail > 0 ? $vAvail.' left in stock' : 'Sold out' }}
                            </p>
                        </button>
                    @empty
                        <p class="text-sm text-coffee-600 col-span-full">No active variants available for this product.</p>
                    @endforelse
                </div>
            </div>

            @if ($selectedVariant)
                @php
                    $available = $selectedStockContext['available'] ?? $selectedVariant->available_stock;
                    $maxAddable = $selectedStockContext['max_addable'] ?? $available;
                @endphp
                <form wire:submit="addToCart" class="space-y-4 pt-3 border-t border-coffee-200">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Optional Order Note</label>
                        <input type="text"
                               wire:model="notes"
                               placeholder="e.g., Less ice or pickup after 11:00"
                               class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-coffee-600 mr-1">Qty</span>
                                <button type="button" wire:click="decrementQty" class="w-9 h-9 rounded-xl border border-coffee-300 bg-cream-100 font-bold text-coffee-900 hover:bg-cream-200 transition">-</button>
                                <span class="w-10 text-center font-bold text-coffee-950">{{ $quantity }}</span>
                                <button type="button" wire:click="incrementQty" class="w-9 h-9 rounded-xl border border-coffee-300 bg-cream-100 font-bold text-coffee-900 hover:bg-cream-200 transition">+</button>
                            </div>
                            <p class="text-[11px] text-coffee-600">
                                Stock: <strong class="{{ $available > 0 ? 'text-seaweed-700' : 'text-red-700' }}">{{ $available }}</strong> available
                                @if (($selectedStockContext['base_used_in_cart'] ?? 0) > 0)
                                    &middot; max <strong>{{ $maxAddable }}</strong> more addable
                                @endif
                            </p>
                        </div>

                        <button type="submit"
                                @disabled($available <= 0)
                                class="px-6 py-3 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 disabled:opacity-50 transition">
                            Add to Cart
                        </button>
                    </div>

                    @if ($stockWarning)
                        <div class="rounded-xl bg-amber-50 border border-amber-300 px-3.5 py-2.5 text-xs font-semibold text-amber-900">
                            {{ $stockWarning }}
                        </div>
                    @endif
                </form>
            @endif
        </div>
    </div>

    <section class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 sm:p-8 shadow-sm space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-coffee-200 pb-4">
            <div>
                <h3 class="font-serif text-3xl font-bold text-coffee-950">Customer Reviews &amp; Testimonials</h3>
                <p class="text-xs text-coffee-600 mt-0.5">Verified online purchases and BINUS Anggrek booth testimonials</p>
            </div>
            @if ($averageRating !== null)
                <div class="px-4 py-2 rounded-2xl bg-seaweed-100 text-seaweed-900 text-sm font-bold">
                    {{ number_format($averageRating, 1) }} / 5.0 ({{ $reviews->count() }})
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($reviews as $review)
                <div class="rounded-2xl bg-white border border-coffee-200/80 p-5 space-y-2">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-bold text-coffee-950">{{ $review->display_author }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $review->is_verified_purchase ? 'bg-seaweed-100 text-seaweed-800' : 'bg-cream-200 text-coffee-800' }}">
                                {{ $review->is_verified_purchase ? 'Verified Purchase' : 'Booth Testimonial' }}
                            </span>
                        </div>
                        <span class="font-bold text-seaweed-700 shrink-0">{{ $review->rating }} / 5</span>
                    </div>
                    <p class="text-sm text-coffee-700 leading-relaxed">{{ $review->comment }}</p>
                    <p class="text-[11px] text-coffee-500">
                        {{ $review->display_subtitle }} &middot; {{ $review->created_at?->format('d M Y') }}
                    </p>
                </div>
            @empty
                <p class="text-sm text-coffee-600 col-span-full">
                    No published reviews for this product yet. Complete an order to leave the first verified review.
                </p>
            @endforelse
        </div>
    </section>
</div>
