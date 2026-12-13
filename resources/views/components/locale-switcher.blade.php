@props([
    'size' => 'sm',
])

@php
    $currentLocale = app()->getLocale();
    $btnBase = $size === 'xs'
        ? 'px-2 py-1 text-[10px]'
        : 'px-2.5 py-1 text-[11px]';
@endphp

<form method="POST"
      action="{{ route('locale.switch') }}"
      {{ $attributes->merge(['class' => 'inline-flex items-center rounded-xl border border-coffee-200 dark:border-espresso-700 bg-cream-50 dark:bg-espresso-900 p-0.5 shadow-sm shrink-0']) }}
      aria-label="{{ __('seduh.nav.language') }}">
    @csrf
    <button type="submit"
            name="locale"
            value="en"
            class="{{ $btnBase }} rounded-lg font-bold uppercase tracking-wider transition {{ $currentLocale === 'en' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950' }}">
        EN
    </button>
    <button type="submit"
            name="locale"
            value="id"
            class="{{ $btnBase }} rounded-lg font-bold uppercase tracking-wider transition {{ $currentLocale === 'id' ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950' }}">
        ID
    </button>
</form>
