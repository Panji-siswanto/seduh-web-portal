<div class="space-y-8" @if (! $selectedProduct && ! $showAuthModal) wire:poll.visible.10s @endif>
    @if (count($this->categories) > 0 || $fullMode)
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($this->categories as $slug => $label)
                    <button type="button"
                            wire:click="setCategory('{{ $slug }}')"
                            class="px-4 py-2 rounded-full text-xs font-bold uppercase tracking-wider transition {{ $activeCategory === $slug ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'bg-cream-50 text-coffee-800 border border-coffee-200 hover:bg-cream-200' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            @if ($fullMode)
                <div class="relative w-full md:w-72">
                    <input type="text"
                           wire:model.live.debounce.250ms="search"
                           placeholder="{{ __('seduh.catalogue.search_placeholder') }}"
                           class="w-full rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
            @endif
        </div>
    @endif

    @if (session('bag_notice'))
        <div class="rounded-2xl bg-seaweed-100 border border-seaweed-200 px-5 py-3.5 text-sm text-seaweed-900 font-medium flex flex-wrap items-center justify-between gap-3">
            <span>{{ session('bag_notice') }}</span>
            @if (\Illuminate\Support\Facades\Route::has('cart'))
                <a href="{{ route('cart') }}" class="text-xs font-bold uppercase tracking-wider text-seaweed-800 underline">
                    {{ __('seduh.catalogue.view_cart') }} &rarr;
                </a>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @forelse ($this->products as $product)
            <article class="group rounded-3xl bg-cream-50 border border-coffee-200 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col">
                <div class="relative aspect-[4/3] overflow-hidden bg-cream-200">
                    <img src="{{ $product['image_url'] }}"
                         alt="{{ $product['name'] }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition duration-500" />
                    <span class="absolute top-3 left-3 px-3 py-1 rounded-full bg-coffee-900/85 text-cream-50 text-[10px] font-bold uppercase tracking-wider backdrop-blur-sm">
                        {{ $product['badge'] }}
                    </span>
                    <span class="absolute bottom-3 right-3 px-2.5 py-1 rounded-full bg-cream-50/90 text-coffee-900 text-[10px] font-bold">
                        {{ $product['category_label'] }}
                    </span>
                </div>

                <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                    <div class="space-y-1.5">
                        <h3 class="font-serif text-2xl font-bold text-coffee-950 leading-snug">
                            {{ $product['name'] }}
                        </h3>
                        <p class="text-xs font-semibold text-seaweed-700">{{ $product['subtitle'] }}</p>
                        @if ($product['notes'])
                            <p class="text-xs text-coffee-600 leading-relaxed pt-1">{{ $product['notes'] }}</p>
                        @endif

                        @if (($product['other_carts_count'] ?? 0) > 0)
                            <p class="text-[11px] font-bold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1 inline-block mt-2">
                                {{ __('seduh.catalogue.in_other_carts', [
                                    'count' => $product['other_carts_count'],
                                    'unit' => $product['other_carts_count'] === 1 ? __('seduh.catalogue.cart_singular') : __('seduh.catalogue.cart_plural'),
                                ]) }}
                            </p>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-coffee-200/70 space-y-3">
                        <div class="flex items-baseline justify-between gap-2">
                            <div>
                                <div class="text-lg font-bold text-coffee-950">{{ $product['price_display'] }}</div>
                                <div class="text-[11px] text-coffee-500">{{ $product['unit'] }}</div>
                            </div>
                            <span class="text-[11px] font-bold {{ ($product['total_available'] ?? 0) > 0 ? 'text-seaweed-700' : 'text-red-700' }}">
                                {{ ($product['total_available'] ?? 0) > 0 ? __('seduh.catalogue.in_stock_count', ['count' => $product['total_available']]) : __('seduh.catalogue.out_of_stock') }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button"
                                    wire:click="inspectProduct('{{ $product['slug'] }}')"
                                    class="flex-1 px-3.5 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                @auth {{ __('seduh.catalogue.quick_add') }} @else {{ __('seduh.catalogue.view') }} @endauth
                            </button>

                            @if (\Illuminate\Support\Facades\Route::has('catalogue.show'))
                                @auth
                                    <a href="{{ route('catalogue.show', $product['slug']) }}"
                                       class="px-3.5 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-coffee-900 text-xs font-bold uppercase tracking-wider hover:bg-cream-200 transition">
                                        {{ __('seduh.catalogue.details') }}
                                    </a>
                                @endauth
                            @endif
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-3xl bg-cream-50 border border-coffee-200 p-10 text-center text-coffee-600">
                {{ __('seduh.catalogue.no_products') }}
            </div>
        @endforelse
    </div>

    @if ($fullMode && count($this->bagItems) > 0)
        <div class="rounded-3xl bg-coffee-900 text-cream-50 p-6 sm:p-8 shadow-lg space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-coffee-700 pb-4">
                <div>
                    <h3 class="font-serif text-2xl font-bold">{{ __('seduh.catalogue.mini_cart_title') }}</h3>
                    <p class="text-xs text-cream-200/75">{{ __('seduh.catalogue.mini_cart_notice') }}</p>
                </div>
                <div class="text-right">
                    <span class="text-xs uppercase tracking-wider text-seaweed-200 block">{{ __('seduh.catalogue.estimated_subtotal') }}</span>
                    <span class="text-2xl font-bold">Rp {{ number_format($this->bagTotal, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="divide-y divide-coffee-800">
                @foreach ($this->bagItems as $key => $item)
                    <div class="py-3 flex items-center justify-between gap-4 text-sm">
                        <div>
                            <span class="font-bold">{{ $item['name'] }}</span>
                            <span class="text-cream-200/75 text-xs block">{{ $item['prep'] }} &times; {{ $item['qty'] }}</span>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="font-semibold">Rp {{ number_format($item['price'] * $item['qty'], 0, ',', '.') }}</span>
                            <button type="button"
                                    wire:click="removeFromBag('{{ $key }}')"
                                    class="text-xs text-red-300 hover:text-red-200 underline">
                                {{ __('seduh.catalogue.remove') }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if (\Illuminate\Support\Facades\Route::has('cart'))
                <div class="pt-2 flex justify-end">
                    <a href="{{ route('cart') }}"
                       class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                        {{ __('seduh.catalogue.open_full_cart') }} &rarr;
                    </a>
                </div>
            @endif
        </div>
    @endif

    @if ($showAuthModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/60 backdrop-blur-sm p-4">
            <div class="w-full max-w-md rounded-3xl bg-cream-50 border border-coffee-200 p-7 shadow-2xl space-y-5 relative">
                <button type="button"
                        wire:click="closeModals"
                        class="absolute top-4 right-4 text-coffee-500 hover:text-coffee-900 p-1 text-sm font-bold"
                        aria-label="{{ __('seduh.catalogue.close') }}">
                    X
                </button>

                <div class="w-12 h-12 rounded-2xl bg-seaweed-100 text-seaweed-700 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>

                <div>
                    <h3 class="font-serif text-3xl font-bold text-coffee-950">{{ __('seduh.catalogue.auth_modal_title') }}</h3>
                    <p class="text-sm text-coffee-600 mt-1.5 leading-relaxed">
                        {{ __('seduh.catalogue.auth_modal_body') }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <a href="{{ route('login') }}"
                       class="text-center py-3 rounded-xl border border-coffee-300 bg-cream-100 text-coffee-900 text-xs font-bold uppercase tracking-wider hover:bg-cream-200 transition">
                        {{ __('seduh.catalogue.log_in') }}
                    </a>
                    <a href="{{ route('register') }}"
                       class="text-center py-3 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                        {{ __('seduh.catalogue.register_free') }}
                    </a>
                </div>
            </div>
        </div>
    @endif

    @if ($selectedProduct)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="w-full max-w-2xl rounded-3xl bg-cream-50 border border-coffee-200 overflow-hidden shadow-2xl relative">
                <button type="button"
                        wire:click="closeModals"
                        class="absolute top-4 right-4 z-10 px-3 py-1 rounded-full bg-cream-50/90 text-coffee-900 text-xs font-bold shadow hover:bg-cream-200"
                        aria-label="{{ __('seduh.catalogue.close') }}">
                    {{ __('seduh.catalogue.close') }}
                </button>

                <div class="grid grid-cols-1 md:grid-cols-12">
                    <div class="md:col-span-5 bg-cream-200">
                        <img src="{{ $selectedProduct['image_url'] }}"
                             alt="{{ $selectedProduct['name'] }}"
                             class="w-full h-64 md:h-full object-cover" />
                    </div>

                    <div class="md:col-span-7 p-6 sm:p-7 space-y-4">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-seaweed-700">{{ $selectedProduct['category_label'] }}</span>
                            <h3 class="font-serif text-3xl font-bold text-coffee-950 mt-0.5">{{ $selectedProduct['name'] }}</h3>
                            <p class="text-sm text-coffee-600 mt-2 leading-relaxed">{{ $selectedProduct['details'] }}</p>
                        </div>

                        @if ($bagError)
                            <div class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs font-medium text-red-800">
                                {{ $bagError }}
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">{{ __('seduh.catalogue.choose_variant') }}</label>
                            <div class="space-y-2">
                                @foreach ($selectedProduct['variants'] as $variant)
                                    <label class="flex items-center justify-between gap-3 rounded-xl border px-3.5 py-2.5 cursor-pointer text-xs {{ $selectedVariantId === $variant['id'] ? 'border-seaweed-600 bg-seaweed-50' : 'border-coffee-200 bg-white' }}">
                                        <span class="flex items-center gap-2">
                                            <input type="radio"
                                                   wire:model.live="selectedVariantId"
                                                   value="{{ $variant['id'] }}"
                                                   class="text-seaweed-600 focus:ring-seaweed-500" />
                                            <span class="font-bold text-coffee-950">{{ $variant['label'] }}</span>
                                        </span>
                                        <span class="text-right">
                                            <span class="font-bold text-coffee-950 block">{{ $variant['price_display'] }}</span>
                                            <span class="{{ $variant['available'] > 0 ? 'text-seaweed-700' : 'text-red-600' }}">
                                                {{ $variant['available'] > 0 ? __('seduh.catalogue.left_count', ['count' => $variant['available']]) : __('seduh.catalogue.out_of_stock') }}
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        @php
                            $activeQuickVariant = collect($selectedProduct['variants'])->firstWhere('id', $selectedVariantId);
                        @endphp
                        <div class="space-y-2.5 pt-2 border-t border-coffee-200/70">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <button type="button" wire:click="decrementQty" class="w-8 h-8 rounded-lg border border-coffee-300 bg-cream-100 font-bold text-coffee-900 hover:bg-cream-200 transition">-</button>
                                        <span class="w-8 text-center font-bold text-coffee-950">{{ $selectedQuantity }}</span>
                                        <button type="button" wire:click="incrementQty" class="w-8 h-8 rounded-lg border border-coffee-300 bg-cream-100 font-bold text-coffee-900 hover:bg-cream-200 transition">+</button>
                                    </div>
                                    @if ($activeQuickVariant)
                                        <p class="text-[11px] text-coffee-600 mt-1">
                                            {{ __('seduh.catalogue.stock_label') }} <strong class="{{ $activeQuickVariant['available'] > 0 ? 'text-seaweed-700' : 'text-red-700' }}">{{ $activeQuickVariant['available'] }}</strong> {{ __('seduh.catalogue.available_word') }}
                                        </p>
                                    @endif
                                </div>

                                <button type="button"
                                        wire:click="addToBag"
                                        @disabled(($activeQuickVariant['available'] ?? 0) <= 0)
                                        class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 disabled:opacity-50 transition">
                                    {{ __('seduh.catalogue.add_to_cart') }}
                                </button>
                            </div>

                            @if ($stockWarning)
                                <div class="rounded-xl bg-amber-50 border border-amber-300 px-3 py-2 text-xs font-semibold text-amber-900">
                                    {{ $stockWarning }}
                                </div>
                            @endif
                        </div>

                        @if (\Illuminate\Support\Facades\Route::has('catalogue.show'))
                            <div class="pt-1 text-right">
                                <a href="{{ route('catalogue.show', $selectedProduct['slug']) }}" class="text-xs font-bold text-seaweed-700 hover:underline">
                                    {{ __('seduh.catalogue.view_full_details') }} &rarr;
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>