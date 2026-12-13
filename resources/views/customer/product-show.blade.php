@php
    $seoDescription = $product->localized('short_description') ?: $product->localized('description');
    $seoImage = $product->primaryImage?->url ?? $product->images()->first()?->url;
@endphp

<x-layouts.app :title="$product->localized('name').' — '.__('seduh.product.page_title_suffix')"
               :meta-description="$seoDescription"
               :meta-image="$seoImage"
               og-type="product">
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.product.eyebrow') }}</span>
                <h1 class="font-serif text-4xl font-bold text-coffee-950 mt-1">{{ $product->localized('name') }}</h1>
            </div>
            <a href="{{ route('catalogue') }}" class="text-xs font-bold uppercase tracking-wider text-coffee-700 hover:text-seaweed-700 underline">
                &larr; {{ __('seduh.product.back_to_catalogue') }}
            </a>
        </div>
    </x-slot>

    <section class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <livewire:customer.product-detail :product="$product" />
        </div>
    </section>
</x-layouts.app>
