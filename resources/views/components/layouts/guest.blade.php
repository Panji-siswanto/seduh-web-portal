<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-theme-init />

        <title>{{ config('app.name', 'Seduh') }} — {{ __('Account') }}</title>
        <x-seo-meta :title="config('app.name', 'Seduh').' — '.__('Account')" :noindex="true" />

        <!-- Typography -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

        <!-- Assets & Livewire -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen flex flex-col bg-cream-100 dark:bg-espresso-950 text-coffee-950 dark:text-cream-50 antialiased relative overflow-x-hidden">
        <x-academic-notice />

        <!-- Ambient Organic Accents -->
        <div class="pointer-events-none fixed inset-0 overflow-hidden">
            <div class="absolute -top-32 -right-32 w-96 h-96 rounded-full bg-seaweed-200/35 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-32 w-96 h-96 rounded-full bg-coffee-200/50 blur-3xl"></div>
        </div>

        <div class="relative flex-1 flex flex-col justify-center items-center px-4 py-10">
            <!-- Top-Right Theme & Language Controls -->
            <div class="absolute top-4 right-4 z-20 flex items-center gap-2">
                {{-- Temporarily hidden Dark/Light toggle (see Obsidian: Tools/Theme, Errors & SEO.md)
                <x-theme-switcher size="xs" />
                --}}
                <x-locale-switcher size="xs" />
            </div>
            <a href="{{ route('home') }}" class="flex items-center gap-3 mb-6 group">
                <x-application-logo class="w-14 h-14 transition-transform group-hover:scale-105" />
                <div>
                    <span class="block font-serif text-3xl font-bold text-coffee-900 leading-none">SEDUH</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-seaweed-700 mt-1">{{ __('seduh.nav.brand_subtitle') }}</span>
                </div>
            </a>

            <div class="w-full sm:max-w-md bg-cream-50 border border-coffee-200 shadow-xl shadow-coffee-900/5 rounded-3xl px-7 py-7">
                {{ $slot }}
            </div>

            <p class="mt-6 text-xs text-coffee-500">
                &copy; {{ date('Y') }} Seduh Indonesia &bull; BINUS University Venture Creation
            </p>
        </div>

        @livewireScripts
    </body>
</html>
