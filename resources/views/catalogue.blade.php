<x-layouts.app :title="__('seduh.catalogue.page_title')" :meta-description="__('seduh.catalogue.header_subtitle')">
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.catalogue.header_eyebrow') }}</span>
                <h1 class="font-serif text-4xl font-bold text-coffee-950 mt-1">{{ __('seduh.catalogue.header_title') }}</h1>
                <p class="text-sm text-coffee-600 mt-1">{{ __('seduh.catalogue.header_subtitle') }}</p>
            </div>
            <a href="{{ route('home') }}#shop" class="text-xs font-bold uppercase tracking-wider text-coffee-700 hover:text-seaweed-700 underline">
                &larr; {{ __('seduh.catalogue.back_home') }}
            </a>
        </div>
    </x-slot>

    <section class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <livewire:catalogue-browser :full-mode="true" />
        </div>
    </section>
</x-layouts.app>
