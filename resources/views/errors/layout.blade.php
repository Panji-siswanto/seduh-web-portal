@props([
    'code' => '404',
    'showRefresh' => false,
    'showCatalogue' => true,
])

@php
    try {
        $resolvedLocale = request()->hasSession() ? request()->session()->get('locale') : null;
        $resolvedLocale = $resolvedLocale ?: request()->cookie('seduh_locale');
        if (in_array($resolvedLocale, ['en', 'id'], true)) {
            app()->setLocale($resolvedLocale);
        }
    } catch (\Throwable) {
        // Fallback safely to config('app.locale')
    }

    $badge = __("seduh.errors.{$code}.badge");
    $title = __("seduh.errors.{$code}.title");
    $message = __("seduh.errors.{$code}.message");

    $homeHref = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
    $catalogueHref = \Illuminate\Support\Facades\Route::has('catalogue') ? route('catalogue') : url('/catalogue');
    $hasLocaleRoute = \Illuminate\Support\Facades\Route::has('locale.switch');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-theme-init />

        <title>{{ $code }} — {{ $title }} | Seduh</title>
        <x-seo-meta :title="$code.' — '.$title.' | Seduh'" :noindex="true" />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-cream-100 dark:bg-espresso-950 text-coffee-950 dark:text-cream-50 antialiased relative overflow-x-hidden flex flex-col justify-between">
        {{-- Ambient Organic Accents --}}
        <div class="pointer-events-none fixed inset-0 overflow-hidden">
            <div class="absolute -top-32 -right-32 w-96 h-96 rounded-full bg-seaweed-200/35 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-32 w-96 h-96 rounded-full bg-coffee-200/50 blur-3xl"></div>
        </div>

        {{-- Top Utility Bar --}}
        <header class="relative z-10 w-full max-w-5xl mx-auto px-4 sm:px-6 pt-6 flex items-center justify-between gap-4">
            <a href="{{ $homeHref }}" class="flex items-center gap-3 group">
                <x-application-logo class="h-11 w-11 transition-transform duration-300 group-hover:scale-105" />
                <div class="leading-tight">
                    <span class="block font-serif text-2xl font-bold tracking-wide text-coffee-900">SEDUH</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.nav.brand_subtitle') }}</span>
                </div>
            </a>

            <div class="flex items-center gap-2">
                {{-- Temporarily hidden Dark/Light toggle (see Obsidian: Tools/Theme, Errors & SEO.md)
                <x-theme-switcher size="xs" />
                --}}
                @if ($hasLocaleRoute)
                    <x-locale-switcher size="xs" />
                @endif
            </div>
        </header>

        {{-- Error Card --}}
        <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-12">
            <div class="w-full max-w-xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-xl p-8 sm:p-10 text-center space-y-6">
                <div class="space-y-3">
                    <span class="inline-flex px-3.5 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-[11px] font-bold uppercase tracking-[0.2em]">
                        {{ $badge }}
                    </span>

                    <p class="font-serif text-7xl sm:text-8xl font-bold text-coffee-950 leading-none tracking-tight">
                        {{ $code }}
                    </p>

                    <h1 class="font-serif text-2xl sm:text-3xl font-bold text-coffee-950 leading-snug">
                        {{ $title }}
                    </h1>

                    @if ($message !== '')
                        <p class="text-sm text-coffee-700 leading-relaxed max-w-md mx-auto">
                            {{ $message }}
                        </p>
                    @endif
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ $homeHref }}"
                       class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-sm transition">
                        &larr; {{ __('seduh.errors.back_home') }}
                    </a>

                    @if ($showRefresh)
                        <button type="button"
                                onclick="window.location.reload()"
                                class="px-5 py-2.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                            {{ __('seduh.errors.refresh_page') }}
                        </button>
                    @endif

                    @if ($showCatalogue)
                        <a href="{{ $catalogueHref }}"
                           class="px-5 py-2.5 rounded-xl border border-coffee-200 bg-cream-100 text-coffee-900 text-xs font-bold uppercase tracking-wider hover:bg-cream-200 transition">
                            {{ __('seduh.errors.browse_catalogue') }}
                        </a>
                    @endif
                </div>
            </div>
        </main>

        <footer class="relative z-10 pb-6 text-center text-xs text-coffee-500">
            &copy; {{ date('Y') }} Seduh Indonesia &bull; BINUS University Venture Creation
        </footer>
    </body>
</html>
