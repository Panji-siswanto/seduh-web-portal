@props([
    'size' => 'sm',
])

@php
    $paddingClass = $size === 'xs'
        ? 'h-8 w-8 rounded-xl'
        : 'h-9 w-9 rounded-xl';
    $iconClass = $size === 'xs' ? 'w-4 h-4' : 'w-[18px] h-[18px]';
    $toDarkLabel = __('seduh.theme.switch_to_dark');
    $toLightLabel = __('seduh.theme.switch_to_light');
@endphp

<button type="button"
        x-data="{ dark: document.documentElement.classList.contains('dark') }"
        x-on:seduh-theme-changed.window="dark = $event.detail.dark"
        onclick="window.seduhToggleTheme()"
        aria-label="{{ $toDarkLabel }} / {{ $toLightLabel }}"
        title="{{ __('seduh.theme.label') }}"
        :aria-label="dark ? @js($toLightLabel) : @js($toDarkLabel)"
        :title="dark ? @js($toLightLabel) : @js($toDarkLabel)"
        :aria-pressed="dark ? 'true' : 'false'"
        {{ $attributes->merge(['class' => "{$paddingClass} inline-flex items-center justify-center border border-coffee-200 dark:border-espresso-700 bg-cream-50 dark:bg-espresso-900 text-coffee-800 dark:text-cream-100 hover:border-seaweed-500 dark:hover:border-seaweed-500 hover:text-seaweed-700 shadow-sm transition shrink-0"]) }}>
    {{-- Moon Icon (shown in Light Mode -> switch to Dark) --}}
    <svg class="{{ $iconClass }} block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
    </svg>

    {{-- Sun Icon (shown in Dark Mode -> switch to Light) --}}
    <svg class="{{ $iconClass }} hidden dark:block text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
    </svg>
</button>
