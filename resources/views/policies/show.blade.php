@php
    $sections = (array) __("seduh.policies.{$policyKey}.sections");
    $policyTitle = __("seduh.policies.{$policyKey}.title");
    $policyIntro = __("seduh.policies.{$policyKey}.intro");
@endphp

<x-layouts.app :title="$pageTitle" :meta-description="$metaDescription">
    <x-slot:header>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.policies.eyebrow') }}</p>
                <h1 class="font-serif text-4xl font-bold text-coffee-950 mt-1">{{ $policyTitle }}</h1>
                <p class="text-xs text-coffee-600 mt-2">{{ __('seduh.policies.last_updated') }}: 2026-12-13</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                <a href="{{ route('policy.terms') }}"
                   class="px-3.5 py-2 rounded-full border transition {{ $policyKey === 'terms' ? 'bg-coffee-900 text-cream-50 border-coffee-900' : 'bg-cream-50 text-coffee-800 border-coffee-200 hover:bg-cream-100' }}">
                    {{ __('seduh.footer.terms') }}
                </a>
                <a href="{{ route('policy.privacy') }}"
                   class="px-3.5 py-2 rounded-full border transition {{ $policyKey === 'privacy' ? 'bg-coffee-900 text-cream-50 border-coffee-900' : 'bg-cream-50 text-coffee-800 border-coffee-200 hover:bg-cream-100' }}">
                    {{ __('seduh.footer.privacy') }}
                </a>
                <a href="{{ route('policy.refund') }}"
                   class="px-3.5 py-2 rounded-full border transition {{ $policyKey === 'refund' ? 'bg-coffee-900 text-cream-50 border-coffee-900' : 'bg-cream-50 text-coffee-800 border-coffee-200 hover:bg-cream-100' }}">
                    {{ __('seduh.footer.refund_policy') }}
                </a>
            </div>
        </div>
    </x-slot:header>

    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">
        <article class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 sm:p-10 shadow-sm space-y-6">
            <p class="text-base text-coffee-800 leading-relaxed">{{ $policyIntro }}</p>

            <div class="divide-y divide-coffee-200/70 space-y-6">
                @foreach ($sections as $section)
                    <section class="pt-6 first:pt-0 space-y-2">
                        <h2 class="font-serif text-2xl font-bold text-coffee-950">{{ $section['heading'] ?? '' }}</h2>
                        <p class="text-sm text-coffee-700 leading-relaxed">{{ $section['body'] ?? '' }}</p>
                    </section>
                @endforeach
            </div>
        </article>

        <aside class="rounded-3xl bg-coffee-900 text-cream-50 p-6 sm:p-8 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div class="space-y-1.5 text-sm">
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-seaweed-200">{{ __('seduh.policies.contact_title') }}</p>
                <h2 class="font-serif text-2xl font-bold">{{ $storeName }} &middot; {{ $origin['name'] ?? 'BINUS Kampus Anggrek' }}</h2>
                <p class="text-cream-200/85">{{ __('seduh.policies.contact_subtitle') }}</p>
                <p class="text-xs text-cream-200/75 pt-1">
                    {{ $origin['street'] ?? '' }}, {{ $origin['city'] ?? '' }}, {{ $origin['province'] ?? '' }} {{ $origin['postal_code'] ?? '' }}
                </p>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-seaweed-200 pt-1">
                    <span>Email: {{ $contactEmail }}</span>
                    @if ($whatsapp !== '')
                        <span>WhatsApp: {{ $whatsapp }}</span>
                    @endif
                    <span>{{ $storeLocation }}</span>
                </div>
            </div>

            <a href="{{ route('home') }}#contact-faq"
               class="inline-flex shrink-0 px-5 py-3 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                {{ __('seduh.policies.contact_us_btn') }} &rarr;
            </a>
        </aside>
    </section>
</x-layouts.app>
