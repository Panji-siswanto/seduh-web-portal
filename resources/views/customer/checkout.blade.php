<x-layouts.app :title="__('seduh.checkout.page_title')">
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.checkout.eyebrow') }}</span>
                <h1 class="font-serif text-4xl font-bold text-coffee-950 mt-1">{{ __('seduh.checkout.title') }}</h1>
            </div>
            <a href="{{ route('cart') }}" class="text-xs font-bold uppercase tracking-wider text-coffee-700 hover:text-seaweed-700 underline">
                &larr; {{ __('seduh.checkout.back_to_cart') }}
            </a>
        </div>
    </x-slot>

    <section class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <livewire:customer.checkout-form />
        </div>
    </section>
</x-layouts.app>
