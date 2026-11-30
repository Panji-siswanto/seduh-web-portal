@props(['variant' => 'primary'])

@php
    $variants = [
        'primary' => 'bg-seaweed-600 text-cream-50 hover:bg-seaweed-700 focus:ring-seaweed-600 border-transparent shadow-sm',
        'coffee' => 'bg-coffee-900 text-cream-50 hover:bg-coffee-800 focus:ring-coffee-800 border-transparent shadow-sm',
        'secondary' => 'bg-cream-50 text-coffee-900 border-coffee-300 hover:bg-cream-200 focus:ring-seaweed-600 shadow-sm',
        'danger' => 'bg-red-700 text-cream-50 hover:bg-red-800 focus:ring-red-600 border-transparent shadow-sm',
    ];

    $classes = $variants[$variant] ?? $variants['primary'];
@endphp

<button {{ $attributes->merge(['type' => 'submit', 'class' => "inline-flex items-center justify-center gap-2 px-5 py-2.5 border rounded-xl font-semibold text-xs uppercase tracking-wider focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-cream-100 disabled:opacity-50 transition ease-in-out duration-150 {$classes}"]) }}>
    {{ $slot }}
</button>
