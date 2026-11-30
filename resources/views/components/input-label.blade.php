@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-semibold text-sm text-coffee-900']) }}>
    {{ $value ?? $slot }}
</label>
