@php
    $isHome = request()->routeIs('home');
    $anchorPrefix = $isHome ? '' : route('home');
    $cartItemCount = 0;

    if (Auth::check() && \Illuminate\Support\Facades\Schema::hasTable('carts') && \Illuminate\Support\Facades\Schema::hasTable('cart_items')) {
        $cartItemCount = (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', Auth::id()))->sum('quantity');
    }
@endphp

<header x-data="{ mobileOpen: false, accountOpen: false, cartCount: {{ $cartItemCount }} }"
        x-on:cart-count-synced.window="cartCount = $event.detail?.count ?? $event.detail?.[0]?.count ?? cartCount"
        class="sticky top-0 z-50 bg-cream-100/90 backdrop-blur-md border-b border-coffee-200/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 h-20">
            <a href="{{ route('home') }}#home" class="flex items-center gap-3 group shrink-0">
                <x-application-logo class="h-11 w-11 transition-transform duration-300 group-hover:scale-105" />
                <div class="leading-tight">
                    <span class="block font-serif text-2xl font-bold tracking-wide text-coffee-900">SEDUH</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.nav.brand_subtitle') }}</span>
                </div>
            </a>

            <nav class="hidden lg:flex items-center gap-5 xl:gap-6 text-sm font-semibold text-coffee-800 whitespace-nowrap">
                <a href="{{ $anchorPrefix }}#home" class="hover:text-seaweed-600 transition-colors">{{ __('seduh.nav.home') }}</a>
                <a href="{{ $anchorPrefix }}#about" class="hover:text-seaweed-600 transition-colors">{{ __('seduh.nav.about') }}</a>
                <a href="{{ $anchorPrefix }}#catalogue" class="hover:text-seaweed-600 transition-colors">{{ __('seduh.nav.catalogue') }}</a>
                <a href="{{ $anchorPrefix }}#how-it-works" class="hover:text-seaweed-600 transition-colors">{{ __('seduh.nav.how_it_works') }}</a>
                <a href="{{ $anchorPrefix }}#shop" class="hover:text-seaweed-600 transition-colors">{{ __('seduh.nav.shop') }}</a>
                <a href="{{ $anchorPrefix }}#reviews" class="hover:text-seaweed-600 transition-colors">{{ __('seduh.nav.reviews') }}</a>
                <a href="{{ $anchorPrefix }}#contact-faq" class="hover:text-seaweed-600 transition-colors">{{ __('seduh.nav.contact_faq') }}</a>
            </nav>

            <div class="flex items-center gap-2.5 shrink-0">
                {{-- Temporarily hidden Dark/Light toggle (see Obsidian: Tools/Theme, Errors & SEO.md)
                <x-theme-switcher size="xs" class="hidden sm:inline-flex" />
                --}}
                <x-locale-switcher size="xs" class="hidden sm:inline-flex" />

                @auth
                    <livewire:customer.cart-badge />

                    <div class="hidden lg:block relative" @click.outside="accountOpen = false">
                        <button @click="accountOpen = !accountOpen"
                                type="button"
                                class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl bg-cream-50 border border-coffee-200 text-sm font-semibold text-coffee-900 hover:border-coffee-400 transition">
                            <span class="w-7 h-7 rounded-full bg-seaweed-600 text-cream-50 flex items-center justify-center text-xs font-bold">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </span>
                            <span class="max-w-[120px] truncate">{{ Auth::user()->name }}</span>
                            <svg class="w-4 h-4 text-coffee-500 transition-transform" :class="{ 'rotate-180': accountOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="accountOpen"
                             x-cloak
                             x-transition.origin.top.right
                             class="absolute right-0 mt-2 w-56 rounded-2xl bg-cream-50 border border-coffee-200 shadow-xl py-2 z-50">
                            <div class="px-4 py-2 border-b border-coffee-200/70">
                                <p class="text-xs font-semibold text-coffee-950 truncate">{{ Auth::user()->name }}</p>
                                <p class="text-[11px] text-coffee-500 truncate">{{ Auth::user()->email }}</p>
                            </div>

                            <a href="{{ route('catalogue') }}" class="block px-4 py-2 text-sm text-coffee-800 hover:bg-cream-200/70 hover:text-seaweed-700 transition">
                                {{ __('seduh.nav.catalogue_shop') }}
                            </a>
                            <a href="{{ route('cart') }}" class="block px-4 py-2 text-sm text-coffee-800 hover:bg-cream-200/70 hover:text-seaweed-700 transition">
                                {{ __('seduh.nav.shopping_cart') }} (<span x-text="cartCount">{{ $cartItemCount }}</span>)
                            </a>
                            <a href="{{ route('orders.index') }}" class="block px-4 py-2 text-sm text-coffee-800 hover:bg-cream-200/70 hover:text-seaweed-700 transition">
                                {{ __('seduh.nav.my_orders') }}
                            </a>
                            <a href="{{ route('track.index') }}" class="block px-4 py-2 text-sm text-coffee-800 hover:bg-cream-200/70 hover:text-seaweed-700 transition {{ request()->routeIs('track.*') ? 'font-semibold text-seaweed-700' : '' }}">
                                {{ __('seduh.nav.track_order') }}
                            </a>
                            <a href="{{ route('addresses') }}" class="block px-4 py-2 text-sm text-coffee-800 hover:bg-cream-200/70 hover:text-seaweed-700 transition">
                                {{ __('seduh.nav.saved_addresses') }}
                            </a>
                            @if (Auth::user()->isStaff())
                                <a href="{{ route('manage.dashboard') }}" class="block px-4 py-2 text-sm font-semibold text-seaweed-700 hover:bg-cream-200/70 transition">
                                    {{ __('seduh.nav.backoffice') }}
                                </a>
                            @endif
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-coffee-800 hover:bg-cream-200/70 hover:text-seaweed-700 transition">
                                {{ __('seduh.nav.profile_settings') }}
                            </a>

                            <form method="POST" action="{{ route('logout') }}" class="border-t border-coffee-200/70 mt-1 pt-1">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50 transition">
                                    {{ __('seduh.nav.log_out') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="hidden lg:flex items-center gap-3">
                        <a href="{{ route('login') }}"
                           class="px-4 py-2.5 rounded-xl text-sm font-semibold text-coffee-900 hover:bg-cream-200 transition">
                            {{ __('seduh.nav.log_in') }}
                        </a>
                        <a href="{{ route('register') }}"
                           class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-seaweed-600 text-cream-50 hover:bg-seaweed-700 shadow-sm transition">
                            {{ __('seduh.nav.register') }}
                        </a>
                    </div>
                @endauth

                <button @click="mobileOpen = !mobileOpen"
                        type="button"
                        class="lg:hidden inline-flex items-center justify-center p-2.5 rounded-xl text-coffee-900 border border-coffee-200 bg-cream-50 hover:bg-cream-200 focus:outline-none transition"
                        aria-label="{{ __('seduh.nav.toggle_menu') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path x-show="!mobileOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        <path x-show="mobileOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div x-show="mobileOpen" x-cloak x-transition class="lg:hidden border-t border-coffee-200 bg-cream-50">
        <div class="px-4 py-4 space-y-2 text-sm font-semibold text-coffee-900">
            <div class="flex items-center justify-between px-3 py-1.5 pb-2 border-b border-coffee-200/70">
                <span class="text-xs font-bold uppercase tracking-wider text-coffee-600">{{ __('seduh.nav.language') }}</span>
                <div class="flex items-center gap-2">
                    {{-- Temporarily hidden Dark/Light toggle (see Obsidian: Tools/Theme, Errors & SEO.md)
                    <x-theme-switcher size="xs" />
                    --}}
                    <x-locale-switcher size="xs" />
                </div>
            </div>
            <a @click="mobileOpen = false" href="{{ $anchorPrefix }}#home" class="block px-3 py-2 rounded-lg hover:bg-cream-200">{{ __('seduh.nav.home') }}</a>
            <a @click="mobileOpen = false" href="{{ $anchorPrefix }}#about" class="block px-3 py-2 rounded-lg hover:bg-cream-200">{{ __('seduh.nav.about_full') }}</a>
            <a @click="mobileOpen = false" href="{{ $anchorPrefix }}#catalogue" class="block px-3 py-2 rounded-lg hover:bg-cream-200">{{ __('seduh.nav.catalogue') }}</a>
            <a @click="mobileOpen = false" href="{{ $anchorPrefix }}#how-it-works" class="block px-3 py-2 rounded-lg hover:bg-cream-200">{{ __('seduh.nav.how_it_works') }}</a>
            <a @click="mobileOpen = false" href="{{ $anchorPrefix }}#shop" class="block px-3 py-2 rounded-lg hover:bg-cream-200">{{ __('seduh.nav.shop') }}</a>
            <a @click="mobileOpen = false" href="{{ $anchorPrefix }}#reviews" class="block px-3 py-2 rounded-lg hover:bg-cream-200">{{ __('seduh.nav.reviews_full') }}</a>
            <a @click="mobileOpen = false" href="{{ $anchorPrefix }}#contact-faq" class="block px-3 py-2 rounded-lg hover:bg-cream-200">{{ __('seduh.nav.contact_faq') }}</a>
        </div>

        <div class="px-4 py-4 border-t border-coffee-200 space-y-2">
            @auth
                <div class="px-3 pb-2">
                    <div class="font-bold text-sm text-coffee-950">{{ Auth::user()->name }}</div>
                    <div class="text-xs text-coffee-500">{{ Auth::user()->email }}</div>
                </div>
                <a href="{{ route('catalogue') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold bg-seaweed-100 text-seaweed-800">{{ __('seduh.nav.catalogue_shop') }}</a>
                <a href="{{ route('cart') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-coffee-800 hover:bg-cream-200">{{ __('seduh.nav.shopping_cart') }} (<span x-text="cartCount">{{ $cartItemCount }}</span>)</a>
                <a href="{{ route('orders.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-coffee-800 hover:bg-cream-200">{{ __('seduh.nav.my_orders') }}</a>
                <a href="{{ route('track.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-coffee-800 hover:bg-cream-200">{{ __('seduh.nav.track_order') }}</a>
                <a href="{{ route('addresses') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-coffee-800 hover:bg-cream-200">{{ __('seduh.nav.saved_addresses') }}</a>
                @if (Auth::user()->isStaff())
                    <a href="{{ route('manage.dashboard') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold text-seaweed-700 hover:bg-cream-200">{{ __('seduh.nav.backoffice') }}</a>
                @endif
                <a href="{{ route('profile.edit') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-coffee-800 hover:bg-cream-200">{{ __('seduh.nav.profile') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold text-red-700 hover:bg-red-50">{{ __('seduh.nav.log_out') }}</button>
                </form>
            @else
                <div class="grid grid-cols-2 gap-3">
                    <a href="{{ route('login') }}" class="text-center py-2.5 rounded-xl border border-coffee-300 text-sm font-semibold text-coffee-900 bg-cream-100">{{ __('seduh.nav.log_in') }}</a>
                    <a href="{{ route('register') }}" class="text-center py-2.5 rounded-xl text-sm font-semibold bg-seaweed-600 text-cream-50">{{ __('seduh.nav.register') }}</a>
                </div>
            @endauth
        </div>
    </div>
</header>