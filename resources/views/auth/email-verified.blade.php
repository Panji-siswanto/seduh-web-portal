<x-layouts.guest>
    <div class="text-center space-y-4">
        <div class="w-14 h-14 mx-auto rounded-full bg-seaweed-100 text-seaweed-700 flex items-center justify-center">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <h1 class="font-serif text-2xl font-bold text-coffee-950">{{ __('Email Verified') }}</h1>
        <p class="text-sm text-coffee-600 leading-relaxed">
            <strong class="text-coffee-950">{{ $verifiedEmail }}</strong> {{ __('has been verified. You can now return to your other browser or device and continue, or close this tab.') }}
        </p>

        <div class="pt-2 flex justify-center">
            <a href="{{ route('home') }}"
               class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                {{ __('Back to Seduh') }}
            </a>
        </div>
    </div>
</x-layouts.guest>
