@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-xl bg-seaweed-50 border border-seaweed-200 px-4 py-3 font-medium text-sm text-seaweed-800']) }}>
        {{ $status }}
    </div>
@endif
