@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'bg-cream-50 border-coffee-200 text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600 rounded-xl shadow-sm transition']) }}>
