<x-layouts.app :title="__('seduh.cart.page_title')">
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.cart.header_eyebrow') }}</span>
                <h1 class="font-serif text-4xl font-bold text-coffee-950 mt-1">{{ __('seduh.cart.header_title') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ route('addresses') }}" class="text-xs font-bold uppercase tracking-wider text-coffee-700 hover:text-seaweed-700 underline">
                    {{ __('seduh.nav.saved_addresses') }}
                </a>
                <a href="{{ route('catalogue') }}" class="text-xs font-bold uppercase tracking-wider text-coffee-700 hover:text-seaweed-700 underline">
                    &larr; {{ __('seduh.cart.continue_shopping') }}
                </a>
            </div>
        </div>
    </x-slot>

    <section class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <livewire:customer.bag-and-orders-hub :initial-stage="$initialStage ?? 'cart'" />
        </div>
    </section>

    @if (filled(config('midtrans.client_key')))
        @push('scripts')
            <script src="{{ app(\App\Services\MidtransService::class)->snapJsUrl() }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
        @endpush
    @endif
</x-layouts.app>
