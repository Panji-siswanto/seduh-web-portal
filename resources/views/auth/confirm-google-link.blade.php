<x-layouts.guest>
    <div class="text-center mb-5">
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-seaweed-100 text-seaweed-700 mb-3">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
            </svg>
        </div>
        <h2 class="font-serif text-2xl font-bold text-coffee-950">{{ __('Link Google Account') }}</h2>
        <p class="text-sm text-coffee-600 mt-1">
            {{ __('An existing account was found matching your Google email.') }}
        </p>
    </div>

    <div class="bg-cream-100 rounded-2xl p-4 mb-5 border border-coffee-200">
        <div class="flex items-center space-x-3">
            @if(!empty($pending['google_avatar']))
                <img class="w-10 h-10 rounded-full border border-coffee-200" src="{{ $pending['google_avatar'] }}" alt="Google Avatar">
            @else
                <div class="w-10 h-10 rounded-full bg-seaweed-100 flex items-center justify-center text-seaweed-700 font-bold">
                    {{ strtoupper(substr($pending['name'], 0, 1)) }}
                </div>
            @endif
            <div class="flex-1 min-w-0">
                <p class="text-sm font-bold text-coffee-950 truncate">{{ $pending['name'] }}</p>
                <p class="text-xs text-coffee-500 truncate">{{ $pending['email'] }}</p>
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-seaweed-100 text-seaweed-800">
                {{ __('Google Match') }}
            </span>
        </div>
    </div>

    <div class="text-sm text-coffee-600 mb-6 space-y-2">
        <p>{{ __('Would you like to link this Google account to your existing profile?') }}</p>
        <p class="text-xs text-coffee-500">{{ __('After linking, your email will automatically be marked as verified, and you can log in using either your existing password or Google.') }}</p>
    </div>

    <div class="space-y-3">
        <form method="POST" action="{{ route('google.confirm-link.submit') }}">
            @csrf
            <x-button class="w-full py-3">
                {{ __('Confirm & Link Account') }}
            </x-button>
        </form>

        <form method="POST" action="{{ route('google.cancel-link') }}">
            @csrf
            <x-button variant="secondary" class="w-full py-2.5">
                {{ __('Cancel') }}
            </x-button>
        </form>
    </div>
</x-layouts.guest>
