@props([
    'title' => 'Seduh — Dissolvable Seaweed Coffee Milk',
    'metaDescription' => null,
    'metaImage' => null,
    'ogType' => 'website',
    'noindex' => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-theme-init />

        <title>{{ $title ?? config('app.name', 'Seduh') }}</title>
        <x-seo-meta :title="$title ?? config('app.name', 'Seduh')" :description="$metaDescription" :image="$metaImage" :type="$ogType" :noindex="$noindex" />

        <!-- Typography -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

        <!-- Assets & Livewire -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen flex flex-col bg-cream-100 dark:bg-espresso-950 text-coffee-950 dark:text-cream-50 antialiased">
        <x-academic-notice />
        <x-navbar />

        @isset($header)
            <section class="bg-cream-50 border-b border-coffee-200">
                <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </section>
        @endisset

        <main class="flex-1">
            {{ $slot }}
        </main>

        <x-footer />

        @livewireScripts
        @stack('scripts')
    </body>
</html>
