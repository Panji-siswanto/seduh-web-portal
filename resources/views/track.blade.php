<x-layouts.app :title="__('seduh.track.page_title')" :meta-description="__('seduh.track.subtitle')">
    <x-slot:header>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.track.eyebrow') }}</p>
                <h1 class="font-serif text-4xl font-bold text-coffee-950 mt-1">{{ __('seduh.track.title') }}</h1>
            </div>

            @auth
                <a href="{{ route('orders.index') }}" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">
                    {{ __('seduh.nav.my_orders') }} &rarr;
                </a>
            @else
                <a href="{{ route('home') }}" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">
                    &larr; {{ __('seduh.track.back_home') }}
                </a>
            @endauth
        </div>
    </x-slot:header>

    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <livewire:customer.public-order-tracker :initial-order-number="$orderNumber" />
    </section>
</x-layouts.app>
