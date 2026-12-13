<x-layouts.guest>
    <div class="mb-4">
        <a href="{{ route('login') }}" class="inline-flex items-center text-xs font-semibold text-coffee-600 hover:text-seaweed-700 transition">
            &larr; {{ __('Back to login') }}
        </a>
    </div>

    <h1 class="font-serif text-2xl font-bold text-coffee-950 mb-2">{{ __('Reset your password') }}</h1>
    <p class="mb-5 text-sm text-coffee-600 leading-relaxed">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
    </p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <x-button class="w-full py-3">
            {{ __('Email Password Reset Link') }}
        </x-button>
    </form>
</x-layouts.guest>
