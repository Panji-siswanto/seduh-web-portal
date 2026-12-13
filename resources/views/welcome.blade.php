@php
    $pageTitle = $storeTagline !== '' ? "{$storeName} — {$storeTagline}" : $storeName;
@endphp

<x-layouts.app :title="$pageTitle">
    @if (! empty($promoBanner))
        <div class="bg-coffee-900 text-cream-50 border-b border-coffee-800">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-wrap items-center justify-center gap-3 text-xs">
                <span class="px-2.5 py-0.5 rounded-full bg-seaweed-600 text-cream-50 font-bold uppercase tracking-wider">{{ __('seduh.home.promo_badge') }}</span>
                <span class="font-semibold">{{ $promoBanner->localized('title') }}</span>
                @if ($promoBanner->localized('subtitle'))
                    <span class="text-cream-200/80 hidden sm:inline">&mdash; {{ $promoBanner->localized('subtitle') }}</span>
                @endif
                @if ($promoBanner->link_url)
                    <a href="{{ $promoBanner->link_url }}" class="font-bold text-seaweed-200 underline hover:text-cream-50">{{ __('seduh.home.explore_link') }} &rarr;</a>
                @endif
            </div>
        </div>
    @endif

    @if (! $hasAnyContent)
        {{-- EMPTY DATABASE STATE --}}
        <section id="home" class="py-24">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-10 text-center shadow-sm space-y-4">
                    <span class="inline-flex px-3.5 py-1 rounded-full bg-coffee-100 text-coffee-800 text-xs font-bold uppercase tracking-wider">
                        {{ __('seduh.home.empty_badge') }}
                    </span>
                    <h1 class="font-serif text-4xl font-bold text-coffee-950">
                        {{ __('seduh.home.empty_title') }}
                    </h1>
                    <p class="text-sm text-coffee-600 leading-relaxed max-w-xl mx-auto">
                        {{ __('seduh.home.empty_body') }}
                    </p>
                    <div class="pt-3 flex flex-wrap justify-center gap-3">
                        @auth
                            @if (Auth::user()->isStaff())
                                <a href="{{ route('manage.dashboard') }}"
                                   class="px-6 py-3 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                    {{ __('seduh.home.empty_open_cms') }} &rarr;
                                </a>
                            @endif
                        @else
                            <a href="{{ route('login') }}"
                               class="px-6 py-3 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                {{ __('seduh.home.empty_login') }} &rarr;
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- SECTION 1: HOME / HERO (DB: Hero Banner + hero.* settings) --}}
    @if (! empty($heroSection))
        <section id="home" class="relative overflow-hidden pt-10 pb-20 lg:pt-16 lg:pb-28">
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="absolute -top-24 right-0 w-[34rem] h-[34rem] rounded-full bg-seaweed-200/35 blur-3xl"></div>
                <div class="absolute bottom-0 -left-24 w-[28rem] h-[28rem] rounded-full bg-coffee-200/60 blur-3xl"></div>
            </div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                    <div class="lg:col-span-6 space-y-6">
                        @if ($heroSection['badge'] !== '')
                            <div class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-seaweed-100 border border-seaweed-200 text-xs font-bold uppercase tracking-[0.18em] text-seaweed-800">
                                <span class="w-2 h-2 rounded-full bg-seaweed-600 animate-pulse"></span>
                                {{ $heroSection['badge'] }}
                            </div>
                        @endif

                        <h1 class="font-serif text-5xl sm:text-6xl lg:text-7xl font-bold text-coffee-950 leading-[1.02]">
                            {{ $heroSection['banner']->localized('title') }}
                        </h1>

                        @if ($heroSection['banner']->localized('subtitle'))
                            <p class="text-base sm:text-lg text-coffee-700 leading-relaxed max-w-xl">
                                {{ $heroSection['banner']->localized('subtitle') }}
                            </p>
                        @endif

                        <div class="flex flex-wrap items-center gap-4 pt-2">
                            @if ($heroSection['banner']->link_url)
                                <a href="{{ $heroSection['banner']->link_url }}"
                                   class="px-7 py-3.5 rounded-2xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-lg shadow-seaweed-700/20 transition">
                                    {{ __('seduh.home.explore_catalogue_cta') }}
                                </a>
                            @endif
                            @if (! empty($howItWorksSection))
                                <a href="#how-it-works"
                                   class="px-7 py-3.5 rounded-2xl bg-cream-50 border border-coffee-300 text-coffee-900 text-xs font-bold uppercase tracking-wider hover:bg-cream-200 transition">
                                    {{ __('seduh.home.see_how_it_works_cta') }}
                                </a>
                            @endif
                        </div>

                        @if (count($heroSection['metrics']) > 0)
                            <div class="grid grid-cols-3 gap-4 pt-6 border-t border-coffee-200/80 max-w-lg">
                                @foreach ($heroSection['metrics'] as $metric)
                                    <div>
                                        <span class="block font-serif text-3xl font-bold text-coffee-950">{{ $metric['value'] ?? '' }}</span>
                                        <span class="text-xs text-coffee-600">{{ $metric['label'] ?? '' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="lg:col-span-6 relative">
                        <div class="relative max-w-lg mx-auto">
                            <div class="rounded-[2rem] overflow-hidden border-4 border-cream-50 shadow-2xl shadow-coffee-950/15 aspect-[4/5] bg-cream-200">
                                <img src="{{ $heroSection['banner']->url }}"
                                     alt="{{ $heroSection['banner']->localized('title') }}"
                                     class="w-full h-full object-cover">
                            </div>

                            @if ($heroSection['secondary_image_url'])
                                <div class="hidden sm:block absolute -bottom-8 -left-10 w-48 rounded-2xl overflow-hidden border-4 border-cream-50 shadow-2xl rotate-[-3deg] bg-coffee-900">
                                    <img src="{{ $heroSection['secondary_image_url'] }}"
                                         alt="{{ $heroSection['banner']->localized('title') }}"
                                         class="w-full h-56 object-cover">
                                </div>
                            @endif

                            @if ($heroSection['innovation_title'] !== '')
                                <div class="absolute top-6 -right-3 sm:-right-6 bg-coffee-900 text-cream-50 px-5 py-3.5 rounded-2xl shadow-xl border border-coffee-700">
                                    @if ($heroSection['innovation_label'] !== '')
                                        <span class="block text-[10px] font-bold uppercase tracking-[0.2em] text-seaweed-200">{{ $heroSection['innovation_label'] }}</span>
                                    @endif
                                    <span class="block font-serif text-lg font-bold">{{ $heroSection['innovation_title'] }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- SECTION 2: ABOUT SEDUH & BRAND GALLERY (DB: about.* settings) --}}
    @if (! empty($aboutSection))
        <section id="about" class="py-20 bg-cream-50 border-y border-coffee-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
                    @if (count($aboutSection['gallery']) > 0)
                        <div x-data="{
                                activeIndex: 0,
                                photos: @js($aboutSection['gallery'])
                            }"
                             class="lg:col-span-6 space-y-4">
                            <div class="relative rounded-3xl overflow-hidden border border-coffee-200 shadow-lg aspect-[4/4] bg-cream-200">
                                <template x-for="(photo, idx) in photos" :key="idx">
                                    <img x-show="activeIndex === idx"
                                         x-transition.opacity.duration.300ms
                                         :src="photo.src"
                                         :alt="photo.caption"
                                         class="w-full h-full object-cover">
                                </template>
                                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-coffee-950/90 via-coffee-950/40 to-transparent p-6">
                                    <p x-text="photos[activeIndex]?.caption || ''" class="text-sm font-medium text-cream-50"></p>
                                </div>
                            </div>

                            @if (count($aboutSection['gallery']) > 1)
                                <div class="grid grid-cols-5 gap-3">
                                    <template x-for="(photo, idx) in photos" :key="'thumb-'+idx">
                                        <button @click="activeIndex = idx"
                                                type="button"
                                                class="aspect-square rounded-2xl overflow-hidden border-2 transition focus:outline-none"
                                                :class="activeIndex === idx ? 'border-seaweed-600 ring-2 ring-seaweed-600/30 scale-95' : 'border-coffee-200 opacity-75 hover:opacity-100'">
                                            <img :src="photo.src" :alt="'Gallery ' + (idx+1)" class="w-full h-full object-cover">
                                        </button>
                                    </template>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="{{ count($aboutSection['gallery']) > 0 ? 'lg:col-span-6' : 'lg:col-span-12 max-w-3xl mx-auto' }} space-y-6">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ $aboutSection['eyebrow'] }}</span>
                            <h2 class="font-serif text-4xl sm:text-5xl font-bold text-coffee-950 mt-2">
                                {{ $aboutSection['title'] }}
                            </h2>
                        </div>

                        <div class="space-y-4 text-coffee-700 leading-relaxed">
                            @if ($aboutSection['body_1'] !== '')
                                <p>{{ $aboutSection['body_1'] }}</p>
                            @endif
                            @if ($aboutSection['body_2'] !== '')
                                <p>{{ $aboutSection['body_2'] }}</p>
                            @endif
                        </div>

                        @if ($aboutSection['sustainability_enabled'])
                            <div x-data="{ cupsPerWeek: 5, gramsPerSachet: {{ $aboutSection['grams_per_sachet'] }}, unitSuffix: @js(__('seduh.home.cups_per_week_suffix')) }"
                                 class="rounded-3xl bg-coffee-900 text-cream-50 p-6 sm:p-7 shadow-xl space-y-4">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-seaweed-200">{{ __('seduh.home.sustainability_eyebrow') }}</span>
                                        <h3 class="font-serif text-2xl font-bold mt-0.5">{{ __('seduh.home.sustainability_title') }}</h3>
                                    </div>
                                    <span class="px-3 py-1 rounded-full bg-seaweed-600 text-xs font-bold" x-text="cupsPerWeek + ' ' + unitSuffix"></span>
                                </div>

                                <input type="range" min="1" max="21" x-model="cupsPerWeek"
                                       class="w-full accent-seaweed-500 cursor-pointer">

                                <div class="grid grid-cols-2 gap-4 pt-2">
                                    <div class="rounded-2xl bg-coffee-800/80 p-4 border border-coffee-700">
                                        <span class="block font-serif text-3xl font-bold text-seaweed-200" x-text="(cupsPerWeek * 52)"></span>
                                        <span class="text-xs text-cream-200/80">{{ __('seduh.home.sachets_eliminated') }}</span>
                                    </div>
                                    <div class="rounded-2xl bg-coffee-800/80 p-4 border border-coffee-700">
                                        <span class="block font-serif text-3xl font-bold text-cream-50" x-text="((cupsPerWeek * 52) * gramsPerSachet).toFixed(0) + 'g'"></span>
                                        <span class="text-xs text-cream-200/80">{{ __('seduh.home.waste_avoided') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- SECTION 3: CATALOGUE (DB: Product::sellable() + active variants) --}}
    @if ($hasCatalogueProducts)
        <section id="catalogue" class="py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl mb-10">
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.home.catalogue_eyebrow') }}</span>
                    <h2 class="font-serif text-4xl sm:text-5xl font-bold text-coffee-950 mt-2">
                        {{ __('seduh.home.catalogue_title') }}
                    </h2>
                    <p class="text-coffee-600 mt-3 leading-relaxed">
                        {{ __('seduh.home.catalogue_subtitle') }}
                    </p>
                </div>

                <livewire:catalogue-browser :full-mode="false" />
            </div>
        </section>
    @endif

    {{-- SECTION 4: HOW IT WORKS (DB: how_it_works.* settings) --}}
    @if (! empty($howItWorksSection))
        <section id="how-it-works" class="py-20 bg-coffee-900 text-cream-50 relative overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"
                 x-data="{ method: 'iced' }">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12">
                    <div class="max-w-xl">
                        <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-200">{{ $howItWorksSection['eyebrow'] }}</span>
                        <h2 class="font-serif text-4xl sm:text-5xl font-bold mt-2">{{ $howItWorksSection['title'] }}</h2>
                        @if ($howItWorksSection['subtitle'] !== '')
                            <p class="text-cream-200/80 mt-3">{{ $howItWorksSection['subtitle'] }}</p>
                        @endif
                    </div>

                    <div class="inline-flex p-1.5 rounded-2xl bg-coffee-800 border border-coffee-700 self-start">
                        <button @click="method = 'hot'"
                                type="button"
                                class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition"
                                :class="method === 'hot' ? 'bg-seaweed-600 text-cream-50 shadow' : 'text-cream-200 hover:text-cream-50'">
                            {{ __('seduh.home.how_hot_brew') }}
                        </button>
                        <button @click="method = 'iced'"
                                type="button"
                                class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition"
                                :class="method === 'iced' ? 'bg-seaweed-600 text-cream-50 shadow' : 'text-cream-200 hover:text-cream-50'">
                            {{ __('seduh.home.how_iced_latte') }}
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                    <div class="{{ ($howItWorksSection['hot_image_url'] || $howItWorksSection['iced_image_url']) ? 'lg:col-span-7' : 'lg:col-span-12' }} grid grid-cols-1 sm:grid-cols-3 gap-5">
                        @foreach ($howItWorksSection['steps'] as $idx => $step)
                            <div class="rounded-3xl bg-coffee-800/80 border border-coffee-700 p-6 space-y-3">
                                <span class="inline-flex w-10 h-10 rounded-full bg-seaweed-600 text-cream-50 font-serif text-xl font-bold items-center justify-center">
                                    {{ $step['number'] ?? str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}
                                </span>
                                <h3 class="font-serif text-2xl font-bold" x-show="method === 'hot'" x-cloak>{{ $step['title_hot'] ?? '' }}</h3>
                                <h3 class="font-serif text-2xl font-bold" x-show="method === 'iced'">{{ $step['title_iced'] ?? '' }}</h3>
                                <p class="text-sm text-cream-200/80 leading-relaxed" x-show="method === 'hot'" x-cloak>{{ $step['desc_hot'] ?? '' }}</p>
                                <p class="text-sm text-cream-200/80 leading-relaxed" x-show="method === 'iced'">{{ $step['desc_iced'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if ($howItWorksSection['hot_image_url'] || $howItWorksSection['iced_image_url'])
                        @php
                            $hotImg = $howItWorksSection['hot_image_url'] ?? $howItWorksSection['iced_image_url'];
                            $icedImg = $howItWorksSection['iced_image_url'] ?? $howItWorksSection['hot_image_url'];
                        @endphp
                        <div class="lg:col-span-5">
                            <div class="rounded-3xl overflow-hidden border-2 border-coffee-700 shadow-2xl aspect-[4/3]">
                                <img :src="method === 'hot' ? @js($hotImg) : @js($icedImg)"
                                     alt="{{ __('seduh.home.how_prep_alt') }}"
                                     class="w-full h-full object-cover">
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- SECTION 5: SHOP & OFFICIAL MENU (DB: shop.* + CatalogueTop banner + Featured Products + Pickup Points) --}}
    @if (! empty($shopSection))
        <section id="shop" class="py-20 bg-cream-50 border-b border-coffee-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                    @if ($shopSection['banner'])
                        <div class="lg:col-span-5">
                            <div class="rounded-3xl overflow-hidden border border-coffee-200 shadow-xl bg-cream-100">
                                <img src="{{ $shopSection['banner']->url }}"
                                     alt="{{ $shopSection['banner']->localized('title') }}"
                                     class="w-full h-auto object-cover">
                            </div>
                        </div>
                    @endif

                    <div class="{{ $shopSection['banner'] ? 'lg:col-span-7' : 'lg:col-span-12' }} min-w-0 space-y-6">
                        @if ($shopSection['title'] !== '')
                            <div>
                                <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ $shopSection['eyebrow'] }}</span>
                                <h2 class="font-serif text-4xl sm:text-5xl font-bold text-coffee-950 mt-2">
                                    {{ $shopSection['title'] }}
                                </h2>
                                @if ($shopSection['subtitle'] !== '')
                                    <p class="text-coffee-700 mt-3 leading-relaxed">
                                        {{ $shopSection['subtitle'] }}
                                    </p>
                                @endif
                            </div>
                        @endif

                        @if ($shopSection['featured_products']->isNotEmpty())
                            @php
                                $featuredCount = $shopSection['featured_products']->count();
                                $scrollFeatured = $featuredCount > 6;
                            @endphp

                            <div @if ($scrollFeatured) x-data @endif class="space-y-3">
                                @if ($scrollFeatured)
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-xs font-semibold text-coffee-600">
                                            {{ __('seduh.home.shop_featured_sideways', ['count' => $featuredCount]) }}
                                        </span>
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    @click="$refs.shopProductsTrack.scrollBy({ left: -240, behavior: 'smooth' })"
                                                    aria-label="{{ __('seduh.home.shop_scroll_left') }}"
                                                    class="w-8 h-8 rounded-full bg-cream-100 border border-coffee-200 text-coffee-900 hover:bg-seaweed-600 hover:text-cream-50 hover:border-seaweed-600 transition flex items-center justify-center font-bold">
                                                &lsaquo;
                                            </button>
                                            <button type="button"
                                                    @click="$refs.shopProductsTrack.scrollBy({ left: 240, behavior: 'smooth' })"
                                                    aria-label="{{ __('seduh.home.shop_scroll_right') }}"
                                                    class="w-8 h-8 rounded-full bg-cream-100 border border-coffee-200 text-coffee-900 hover:bg-seaweed-600 hover:text-cream-50 hover:border-seaweed-600 transition flex items-center justify-center font-bold">
                                                &rsaquo;
                                            </button>
                                        </div>
                                    </div>
                                @endif

                                <div @if ($scrollFeatured) x-ref="shopProductsTrack" @endif
                                     class="{{ $scrollFeatured ? 'grid grid-rows-2 grid-flow-col auto-cols-[minmax(195px,215px)] sm:auto-cols-[minmax(205px,220px)] gap-3.5 overflow-x-auto pb-3 scroll-smooth snap-x snap-mandatory' : 'grid grid-cols-1 sm:grid-cols-3 gap-4' }}">
                                    @foreach ($shopSection['featured_products'] as $idx => $featProduct)
                                        @php
                                            $minPrice = $featProduct->variants->min('price') ?? 0;
                                            $highlight = $idx === 2;
                                        @endphp
                                        <div class="{{ $scrollFeatured ? 'snap-start h-full flex flex-col justify-between ' : '' }}rounded-2xl p-4 {{ $highlight ? 'bg-seaweed-600 text-cream-50 shadow-md' : 'bg-cream-100 border border-coffee-200' }}">
                                            <div>
                                                <span class="text-xs font-bold uppercase {{ $highlight ? 'text-seaweed-100' : 'text-seaweed-700' }}">
                                                    {{ $featProduct->category?->localized('name') ?? __('seduh.catalogue.featured') }}
                                                </span>
                                                <h3 class="font-serif text-2xl font-bold mt-1 {{ $highlight ? 'text-cream-50' : 'text-coffee-950' }}">
                                                    {{ $featProduct->localized('name') }}
                                                </h3>
                                                <p class="font-bold mt-1 {{ $highlight ? 'text-cream-50' : 'text-coffee-900' }}">
                                                    Rp {{ number_format($minPrice, 0, ',', '.') }}
                                                </p>
                                            </div>
                                            @if ($featProduct->localized('short_description'))
                                                <p class="text-xs mt-1 line-clamp-2 {{ $highlight ? 'text-seaweed-100' : 'text-coffee-600' }}">
                                                    {{ $featProduct->localized('short_description') }}
                                                </p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($shopSection['pickup_points']->isNotEmpty())
                            <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 space-y-2">
                                <p class="text-xs font-bold uppercase tracking-wider text-seaweed-700">{{ __('seduh.home.active_pickup_booths') }}</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                                    @foreach ($shopSection['pickup_points'] as $booth)
                                        <div class="rounded-xl bg-cream-50 border border-coffee-200/80 px-3.5 py-2.5">
                                            <p class="font-bold text-coffee-950">{{ $booth->name }}</p>
                                            <p class="text-coffee-600 mt-0.5">
                                                {{ $booth->open_time ? substr($booth->open_time, 0, 5) : '08:00' }}&ndash;{{ $booth->close_time ? substr($booth->close_time, 0, 5) : '17:00' }}
                                                @if ($booth->location_detail)
                                                    &middot; {{ $booth->location_detail }}
                                                @endif
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-4 pt-2">
                            @auth
                                <a href="{{ route('shop') }}"
                                   class="px-7 py-3.5 rounded-2xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-md transition">
                                    {{ __('seduh.home.enter_shop') }} &rarr;
                                </a>
                            @else
                                <a href="{{ route('shop') }}"
                                   class="px-7 py-3.5 rounded-2xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-md transition">
                                    {{ __('seduh.home.login_shop_now') }} &rarr;
                                </a>
                                <a href="{{ route('register') }}"
                                   class="px-6 py-3.5 rounded-2xl border border-coffee-300 bg-cream-100 text-coffee-900 text-xs font-bold uppercase tracking-wider hover:bg-cream-200 transition">
                                    {{ __('seduh.home.register_free_account') }}
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- SECTION 6: CUSTOMERS REVIEW (DB: Review::featured() / Review::published() ONLY) --}}
    @if (! empty($reviewsSection))
        @php
            $reviewCount = $reviewsSection['items']->count();
            $useTwoRows = $reviewCount >= 6;
        @endphp
        <section id="reviews" class="py-20" x-data>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.home.reviews_eyebrow') }}</span>
                        <h2 class="font-serif text-4xl sm:text-5xl font-bold text-coffee-950 mt-2">{{ __('seduh.home.reviews_title') }}</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="inline-flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-cream-50 border border-coffee-200">
                            <span class="font-serif text-3xl font-bold text-seaweed-700">{{ number_format($reviewsSection['average_rating'], 1) }}</span>
                            <div class="text-xs text-coffee-700 leading-tight">
                                <strong class="block text-coffee-950">{{ __('seduh.home.reviews_avg_label') }}</strong>
                                {{ __('seduh.home.reviews_across_count', [
                                    'count' => $reviewsSection['total_count'],
                                    'unit' => $reviewsSection['total_count'] === 1 ? __('seduh.home.review_unit_one') : __('seduh.home.review_unit_many'),
                                ]) }}
                            </div>
                        </div>

                        @if ($reviewCount > 3)
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                        @click="$refs.reviewsTrack.scrollBy({ left: -400, behavior: 'smooth' })"
                                        aria-label="{{ __('seduh.home.reviews_scroll_left') }}"
                                        class="w-10 h-10 rounded-full bg-cream-50 border border-coffee-200 text-coffee-900 hover:bg-seaweed-600 hover:text-cream-50 hover:border-seaweed-600 transition flex items-center justify-center font-bold">
                                    &lsaquo;
                                </button>
                                <button type="button"
                                        @click="$refs.reviewsTrack.scrollBy({ left: 400, behavior: 'smooth' })"
                                        aria-label="{{ __('seduh.home.reviews_scroll_right') }}"
                                        class="w-10 h-10 rounded-full bg-cream-50 border border-coffee-200 text-coffee-900 hover:bg-seaweed-600 hover:text-cream-50 hover:border-seaweed-600 transition flex items-center justify-center font-bold">
                                    &rsaquo;
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                <div x-ref="reviewsTrack"
                     class="grid {{ $useTwoRows ? 'grid-rows-2' : 'grid-rows-1' }} grid-flow-col auto-cols-[minmax(300px,360px)] sm:auto-cols-[minmax(340px,380px)] gap-5 overflow-x-auto pb-4 scroll-smooth snap-x snap-mandatory">
                    @foreach ($reviewsSection['items'] as $review)
                        <blockquote class="snap-start h-full bg-cream-50 border border-coffee-200 rounded-3xl p-7 shadow-sm flex flex-col justify-between space-y-6">
                            <div class="space-y-4">
                                <div class="flex items-center gap-1 text-seaweed-600 text-sm">
                                    @for ($star = 0; $star < $review->rating; $star++)
                                        &#9733;
                                    @endfor
                                </div>
                                <p class="text-sm text-coffee-800 leading-relaxed">
                                    &ldquo;{{ $review->localized('comment') }}&rdquo;
                                </p>
                            </div>
                            <footer class="pt-4 border-t border-coffee-200/80 flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-sm text-coffee-950">{{ $review->display_author }}</div>
                                    <div class="text-xs text-coffee-500">
                                        {{ $review->is_verified_purchase ? __('seduh.home.verified_purchase') : $review->display_subtitle }}
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-[10px] font-bold shrink-0">
                                    {{ $review->display_product_name }}
                                </span>
                            </footer>
                        </blockquote>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- SECTION 7: CONTACT US & LIVE PUBLISHED FAQS --}}
    <section id="contact-faq" class="py-20 bg-cream-200/60 border-t border-coffee-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
                @if (! empty($cmsFaqs) && $cmsFaqs->isNotEmpty())
                    <div class="lg:col-span-6 space-y-4" x-data="{ openFaq: 0 }">
                        <div class="mb-6">
                            <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.home.faq_eyebrow') }}</span>
                            <h2 class="font-serif text-4xl font-bold text-coffee-950 mt-2">{{ __('seduh.home.faq_title') }}</h2>
                        </div>

                        @foreach ($cmsFaqs as $idx => $faq)
                            <div class="rounded-2xl bg-cream-50 border border-coffee-200 overflow-hidden">
                                <button @click="openFaq = openFaq === {{ $idx }} ? null : {{ $idx }}"
                                        type="button"
                                        class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm text-coffee-950 hover:bg-cream-100/70 transition">
                                    <span>{{ $faq->localized('question') }}</span>
                                    <span class="text-seaweed-700 text-lg font-bold shrink-0" x-text="openFaq === {{ $idx }} ? '−' : '+'"></span>
                                </button>
                                <div x-show="openFaq === {{ $idx }}" x-transition x-cloak class="px-6 pb-5 text-sm text-coffee-600 leading-relaxed border-t border-coffee-200/60 pt-3">
                                    {{ $faq->localized('answer') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="{{ (! empty($cmsFaqs) && $cmsFaqs->isNotEmpty()) ? 'lg:col-span-6' : 'lg:col-span-8 lg:col-start-3' }}">
                    <livewire:contact-form />
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>