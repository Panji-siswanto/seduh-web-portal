<x-layouts.guest>
    <h1 class="font-serif text-2xl font-bold text-coffee-950 mb-2">{{ __('Security check') }}</h1>
    <p class="mb-5 text-sm text-coffee-600">
        {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
    </p>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-password-input id="password" class="block mt-1.5 w-full" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="flex justify-end">
            <x-button>
                {{ __('Confirm') }}
            </x-button>
        </div>
    </form>
</x-layouts.guest>
