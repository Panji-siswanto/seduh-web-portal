@php
    $isHome = request()->routeIs('home');
    $prefix = $isHome ? '' : route('home');

    $hasSettings = \Illuminate\Support\Facades\Schema::hasTable('site_settings');
    $footerStoreName = $hasSettings ? (string) \App\Models\SiteSetting::getValue('store.name', 'SEDUH') : 'SEDUH';
    $footerTagline = $hasSettings ? (string) \App\Models\SiteSetting::getLocalizedValue('store.tagline', '') : '';
    $footerDescription = $hasSettings ? (string) \App\Models\SiteSetting::getLocalizedValue('store.footer_description', '') : '';
    $footerBadge = $hasSettings ? (string) \App\Models\SiteSetting::getLocalizedValue('store.footer_badge', '') : '';
    $footerLocation = $hasSettings ? (string) \App\Models\SiteSetting::getLocalizedValue('store.location', '') : '';
    $footerEmail = $hasSettings ? (string) \App\Models\SiteSetting::getValue('store.contact_email', '') : '';
    $footerWhatsapp = $hasSettings ? trim((string) \App\Models\SiteSetting::getValue('store.whatsapp', '')) : '';
@endphp

<footer class="bg-coffee-950 text-cream-100 border-t border-coffee-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-10">
            <div class="md:col-span-2 space-y-4">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('seduh-assets/seduh-logo.jpg') }}" alt="{{ $footerStoreName }}" class="h-12 w-12 rounded-full object-cover border border-cream-300/30">
                    <div>
                        <span class="block font-serif text-2xl font-bold tracking-wider text-cream-50">{{ strtoupper($footerStoreName) }}</span>
                        @if ($footerTagline !== '')
                            <span class="block text-xs uppercase tracking-[0.2em] text-seaweed-200">{{ $footerTagline }}</span>
                        @endif
                    </div>
                </div>

                @if ($footerDescription !== '')
                    <p class="text-sm text-cream-200/80 max-w-md leading-relaxed">
                        {{ $footerDescription }}
                    </p>
                @endif

                @if ($footerBadge !== '')
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-seaweed-800/80 border border-seaweed-600/50 text-xs font-medium text-seaweed-100">
                        <span class="w-2 h-2 rounded-full bg-seaweed-500"></span>
                        {{ $footerBadge }}
                    </div>
                @endif
            </div>

            <div>
                <h4 class="font-serif text-lg font-bold text-cream-50 mb-4">{{ __('seduh.footer.explore') }}</h4>
                <ul class="space-y-2.5 text-sm text-cream-200/80">
                    <li><a href="{{ $prefix }}#home" class="hover:text-cream-50 transition">{{ __('seduh.nav.home') }}</a></li>
                    <li><a href="{{ $prefix }}#about" class="hover:text-cream-50 transition">{{ __('seduh.nav.about') }}</a></li>
                    <li><a href="{{ $prefix }}#catalogue" class="hover:text-cream-50 transition">{{ __('seduh.nav.catalogue') }}</a></li>
                    <li><a href="{{ $prefix }}#how-it-works" class="hover:text-cream-50 transition">{{ __('seduh.nav.how_it_works') }}</a></li>
                    <li><a href="{{ $prefix }}#shop" class="hover:text-cream-50 transition">{{ __('seduh.nav.shop') }}</a></li>
                    <li><a href="{{ $prefix }}#reviews" class="hover:text-cream-50 transition">{{ __('seduh.nav.reviews') }}</a></li>
                    <li><a href="{{ route('track.index') }}" class="hover:text-cream-50 transition">{{ __('seduh.nav.track_order') }}</a></li>
                    <li><a href="{{ $prefix }}#contact-faq" class="hover:text-cream-50 transition">{{ __('seduh.nav.contact_faq') }}</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-serif text-lg font-bold text-cream-50 mb-4">{{ __('seduh.footer.visit_account') }}</h4>
                <ul class="space-y-2.5 text-sm text-cream-200/80">
                    @if ($footerLocation !== '')
                        <li>{{ $footerLocation }}</li>
                    @endif
                    @if ($footerEmail !== '')
                        <li>{{ $footerEmail }}</li>
                    @endif
                    @if ($footerWhatsapp !== '')
                        <li>WhatsApp: {{ $footerWhatsapp }}</li>
                    @endif
                    <li class="pt-2">
                        @auth
                            <a href="{{ route('catalogue') }}" class="inline-flex items-center gap-1.5 font-semibold text-seaweed-200 hover:text-cream-50 transition">
                                {{ __('seduh.footer.open_catalogue') }} &rarr;
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 font-semibold text-seaweed-200 hover:text-cream-50 transition">
                                {{ __('seduh.footer.sign_in_shop') }} &rarr;
                            </a>
                        @endauth
                    </li>
                </ul>
            </div>
        </div>

        <p class="mt-10 text-xs text-cream-300/70 leading-relaxed">
            {{ __('seduh.academic_notice.footer_disclaimer') }}
        </p>

        <div class="mt-6 pt-6 border-t border-coffee-800/80 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-cream-300/70">
            <p>&copy; {{ date('Y') }} {{ $footerStoreName }}.</p>
            <nav class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2">
                <a href="{{ route('policy.terms') }}" class="hover:text-cream-50 transition">{{ __('seduh.footer.terms') }}</a>
                <a href="{{ route('policy.privacy') }}" class="hover:text-cream-50 transition">{{ __('seduh.footer.privacy') }}</a>
                <a href="{{ route('policy.refund') }}" class="hover:text-cream-50 transition">{{ __('seduh.footer.refund_policy') }}</a>
            </nav>
            @if ($footerTagline !== '')
                <p>{{ $footerTagline }}</p>
            @endif
        </div>
    </div>
</footer>