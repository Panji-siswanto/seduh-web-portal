<x-layouts.backoffice :title="$meta['title'].' — Seduh Back-Office'" :heading="$meta['title']">
    <div class="max-w-4xl mx-auto">
        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-8 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-xs font-bold uppercase tracking-wider">
                    {{ $meta['group'] }}
                </span>
                <span class="px-3 py-1 rounded-full bg-cream-200 text-coffee-800 text-xs font-bold uppercase tracking-wider">
                    Scheduled for {{ $meta['milestone'] }}
                </span>
            </div>

            <h2 class="font-serif text-3xl font-bold text-coffee-950">
                {{ $meta['title'] }} Module
            </h2>

            <p class="text-sm text-coffee-700 leading-relaxed">
                {{ $meta['description'] }}
            </p>

            <div class="pt-2">
                <a href="{{ route('manage.dashboard') }}"
                   class="inline-flex items-center px-5 py-2.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                    &larr; Back to Overview
                </a>
            </div>
        </div>
    </div>
</x-layouts.backoffice>
