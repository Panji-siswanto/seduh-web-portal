<div>
    <!-- Filter & Search Controls -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-10">
        <div class="flex flex-wrap items-center gap-2">
            @foreach ([
                'all' => 'All Menu',
                'sachet' => 'Sachet Pouches',
                'ready' => 'Ready-to-Drink',
                'bundling' => 'Bundling Deals',
            ] as $key => $label)
                <button wire:click="setCategory('{{ $key }}')"
                        type="button"
                        class="px-4 py-2 rounded-full text-xs font-bold uppercase tracking-wider transition border
                        {{ $activeCategory === $key
                            ? 'bg-seaweed-600 text-cream-50 border-seaweed-600 shadow-sm'
                            : 'bg-cream-50 text-coffee-800 border-coffee-200 hover:border-coffee-400 hover:bg-cream-200/70' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($fullMode)
            <div class="w-full md:w-72">
                <input wire:model.live.debounce.250ms="search"
                       type="search"
                       placeholder="Search Seduh pack or coffee..."
                       class="w-full rounded-xl bg-cream-50 border-coffee-200 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600">
            </div>
        @else
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('catalogue') }}"
                       class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:text-coffee-950 transition">
                        Open Full Catalogue View &rarr;
                    </a>
                @else
                    <a href="{{ route('catalogue') }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-coffee-600 hover:text-seaweed-700 transition">
                        <svg class="w-4 h-4 text-seaweed-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        Login required to shop full catalogue
                    </a>
                @endauth
            </div>
        @endif
    </div>

    @if (session()->has('bag_notice'))
        <div class="mb-8 rounded-2xl bg-seaweed-100 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-900 flex items-center justify-between">
            <span>{{ session('bag_notice') }}</span>
            <span class="text-xs font-bold uppercase tracking-wider text-seaweed-700">Preview Bag Updated</span>
        </div>
    @endif

    <!-- Product Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @forelse ($this->products as $product)
            <article wire:key="prod-{{ $product['slug'] }}"
                     class="group bg-cream-50 border border-coffee-200 rounded-3xl overflow-hidden shadow-sm hover:shadow-xl hover:border-seaweed-500/50 transition-all duration-300 flex flex-col">
                <div class="relative aspect-[4/5] overflow-hidden bg-cream-200">
                    <img src="{{ asset($product['image']) }}"
                         alt="{{ $product['name'] }}"
                         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                    <div class="absolute top-3 left-3 flex items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-seaweed-600 text-cream-50 shadow">
                            {{ $product['badge'] }}
                        </span>
                    </div>
                    <span class="absolute bottom-3 left-3 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-cream-100/95 text-coffee-900 backdrop-blur-sm">
                        {{ $product['category_label'] }}
                    </span>
                </div>

                <div class="p-5 flex-1 flex flex-col">
                    <h3 class="font-serif text-2xl font-bold text-coffee-950 leading-snug">
                        {{ $product['name'] }}
                    </h3>
                    <p class="text-xs font-semibold text-seaweed-700 mt-1">
                        {{ $product['subtitle'] }}
                    </p>
                    <p class="text-sm text-coffee-600 mt-3 leading-relaxed flex-1">
                        {{ $product['notes'] }}
                    </p>

                    <div class="mt-5 pt-4 border-t border-coffee-200/80 flex items-end justify-between gap-2">
                        <div>
                            <span class="block font-serif text-2xl font-bold text-coffee-950">{{ $product['price_display'] }}</span>
                            <span class="block text-[11px] text-coffee-500">{{ $product['unit'] }}</span>
                        </div>

                        <button wire:click="inspectProduct('{{ $product['slug'] }}')"
                                type="button"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition
                                @auth
                                    bg-coffee-900 text-cream-50 hover:bg-seaweed-600
                                @else
                                    bg-seaweed-600 text-cream-50 hover:bg-seaweed-700
                                @endauth">
                            @auth
                                Show / Order
                            @else
                                Show Details
                            @endauth
                        </button>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full text-center py-12 bg-cream-50 border border-coffee-200 rounded-3xl">
                <p class="font-serif text-2xl font-bold text-coffee-900">No items match your filter.</p>
                <button wire:click="setCategory('all')" type="button" class="mt-3 text-sm font-semibold text-seaweed-700 underline">
                    Reset filters
                </button>
            </div>
        @endforelse
    </div>

    <!-- Bag Preview Strip (Full Authenticated Catalogue Only) -->
    @if ($fullMode && !empty($bag))
        <div class="mt-10 bg-coffee-900 text-cream-50 rounded-3xl p-6 shadow-xl">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-coffee-700 pb-4 mb-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-seaweed-200">Order Draft Estimator</p>
                    <h4 class="font-serif text-2xl font-bold">Your Selected Seduh Items</h4>
                </div>
                <div class="text-right">
                    <span class="text-xs text-cream-200/80 block">Estimated Subtotal</span>
                    <span class="font-serif text-3xl font-bold text-cream-50">Rp {{ number_format($this->bagTotal, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="space-y-3">
                @foreach ($bag as $key => $item)
                    <div class="flex items-center justify-between text-sm bg-coffee-800/70 rounded-2xl px-4 py-3">
                        <div>
                            <span class="font-bold text-cream-50">{{ $item['name'] }}</span>
                            <span class="text-xs text-cream-200/80 ml-2">({{ $item['prep'] }}) &times; {{ $item['qty'] }}</span>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="font-semibold">Rp {{ number_format($item['price'] * $item['qty'], 0, ',', '.') }}</span>
                            <button wire:click="removeFromBag('{{ $key }}')" type="button" class="text-xs text-red-300 hover:text-red-100 underline">
                                Remove
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Auth Gate Modal (When Guest Clicks "Show / Order" from Catalogue) -->
    @if ($showAuthModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/65 backdrop-blur-sm">
            <div class="relative w-full max-w-md bg-cream-50 border border-coffee-200 rounded-3xl shadow-2xl p-7 text-center">
                <button wire:click="closeModals" type="button" class="absolute top-4 right-4 text-coffee-400 hover:text-coffee-900 p-1" aria-label="Close modal">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>

                <div class="w-14 h-14 mx-auto rounded-full bg-seaweed-100 text-seaweed-700 flex items-center justify-center mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>

                <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-seaweed-700">Members Only Catalogue</span>
                <h3 class="font-serif text-3xl font-bold text-coffee-950 mt-1">Sign in to Continue</h3>
                <p class="text-sm text-coffee-600 mt-2 leading-relaxed">
                    Please log in or register an account first to view full product specifications, customize variants, and shop directly from the Seduh Catalogue.
                </p>

                <div class="mt-6 space-y-3">
                    <a href="{{ route('login') }}" class="block w-full py-3 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition shadow-sm">
                        Log in to Your Account
                    </a>
                    <a href="{{ route('register') }}" class="block w-full py-3 rounded-xl bg-cream-100 border border-coffee-300 text-coffee-900 text-xs font-bold uppercase tracking-wider hover:bg-cream-200 transition">
                        Create a New Account
                    </a>
                    <a href="{{ route('google.redirect') }}" class="flex items-center justify-center gap-2 w-full py-2.5 rounded-xl border border-coffee-200 bg-cream-50 text-xs font-semibold text-coffee-800 hover:bg-cream-200/60 transition">
                        Continue with Google
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- Authenticated Product Detail & Variant Modal -->
    @if ($selectedProduct)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/65 backdrop-blur-sm">
            <div class="relative w-full max-w-2xl bg-cream-50 border border-coffee-200 rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-2">
                <button wire:click="closeModals" type="button" class="absolute top-4 right-4 z-10 w-8 h-8 rounded-full bg-cream-50/90 text-coffee-900 flex items-center justify-center hover:bg-cream-200" aria-label="Close">
                    &times;
                </button>

                <div class="aspect-square md:aspect-auto bg-cream-200">
                    <img src="{{ asset($selectedProduct['image']) }}" alt="{{ $selectedProduct['name'] }}" class="w-full h-full object-cover">
                </div>

                <div class="p-6 flex flex-col justify-between">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-seaweed-100 text-seaweed-800 text-[11px] font-bold uppercase tracking-wider">
                            {{ $selectedProduct['category_label'] }}
                        </span>
                        <h3 class="font-serif text-3xl font-bold text-coffee-950 mt-2">{{ $selectedProduct['name'] }}</h3>
                        <p class="font-serif text-xl font-bold text-seaweed-700 mt-1">{{ $selectedProduct['price_display'] }} <span class="font-sans text-xs font-normal text-coffee-500">{{ $selectedProduct['unit'] }}</span></p>
                        <p class="text-sm text-coffee-600 mt-3 leading-relaxed">{{ $selectedProduct['details'] }}</p>

                        <ul class="mt-4 space-y-1.5 text-xs text-coffee-800">
                            @foreach ($selectedProduct['specs'] as $spec)
                                <li class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-seaweed-600"></span>
                                    {{ $spec }}
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-5">
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-800 mb-1.5">Serving / Pack Option</label>
                            <select wire:model="selectedPrep" class="w-full rounded-xl bg-cream-100 border-coffee-200 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                @if ($selectedProduct['category'] === 'sachet')
                                    <option value="20-Bag Box (Sealed)">20-Bag Pouch (Sealed)</option>
                                    <option value="Gift Sleeve Edition">Campus Gift Edition</option>
                                @else
                                    <option value="Iced Latte Style">Iced Latte Style</option>
                                    <option value="Hot Comfort Serve">Hot Comfort Serve</option>
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-coffee-200 flex items-center gap-3">
                        <div class="inline-flex items-center border border-coffee-200 rounded-xl bg-cream-100">
                            <button wire:click="decrementQty" type="button" class="px-3 py-2 text-sm font-bold text-coffee-900 hover:bg-cream-200 rounded-l-xl">-</button>
                            <span class="px-3 text-sm font-bold text-coffee-950">{{ $selectedQuantity }}</span>
                            <button wire:click="incrementQty" type="button" class="px-3 py-2 text-sm font-bold text-coffee-900 hover:bg-cream-200 rounded-r-xl">+</button>
                        </div>

                        <button wire:click="addToBag" type="button" class="flex-1 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            Add to Preview Bag
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
