<x-layouts.app :title="$product->name.' — Seduh Catalogue'">
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">Product Detail</span>
                <h1 class="font-serif text-4xl font-bold text-coffee-950 mt-1">{{ $product->name }}</h1>
            </div>
            <a href="{{ route('catalogue') }}" class="text-xs font-bold uppercase tracking-wider text-coffee-700 hover:text-seaweed-700 underline">
                &larr; Back to Catalogue
            </a>
        </div>
    </x-slot>

    <section class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <livewire:customer.product-detail :product="$product" />
        </div>
    </section>
</x-layouts.app>