<x-layouts.guest>
    <div class="mb-5 flex items-center justify-between">
        <a href="{{ route('home') }}" class="inline-flex items-center text-xs font-semibold text-coffee-600 hover:text-seaweed-700 transition">
            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            {{ __('Back to home') }}
        </a>
        <span class="text-[11px] font-bold uppercase tracking-widest text-seaweed-700 bg-seaweed-100 px-2.5 py-0.5 rounded-full">{{ __('Member Access') }}</span>
    </div>

    <div class="mb-6">
        <h1 class="font-serif text-3xl font-bold text-coffee-950">{{ __('Welcome back') }}</h1>
        <p class="text-sm text-coffee-500 mt-1">{{ __('Sign in to browse full Seduh packs, variants, and place your order.') }}</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email', session('verified_email'))" required autofocus autocomplete="username" placeholder="you@binus.ac.id" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-password-input id="password" class="block mt-1.5 w-full" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input id="remember_me" type="checkbox" class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600" name="remember">
                <span class="ms-2 text-xs font-medium text-coffee-700">{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-xs font-semibold text-seaweed-700 hover:text-coffee-900 underline" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <x-button class="w-full py-3 mt-2">
            {{ __('Log in') }}
        </x-button>
    </form>

    <div class="flex items-center my-5">
        <div class="flex-grow border-t border-coffee-200"></div>
        <span class="mx-3 text-xs font-semibold uppercase tracking-wider text-coffee-400">{{ __('or') }}</span>
        <div class="flex-grow border-t border-coffee-200"></div>
    </div>

    <a href="{{ route('google.redirect') }}"
       class="flex items-center justify-center w-full px-4 py-2.5 text-sm font-semibold text-coffee-900 bg-cream-100 border border-coffee-200 rounded-xl shadow-sm hover:bg-cream-200/70 transition">
        <svg class="w-5 h-5 mr-2.5" viewBox="0 0 24 24">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z"/>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
        </svg>
        {{ __('Sign in with Google') }}
    </a>

    <div class="mt-6 text-center text-sm text-coffee-600">
        {{ __("Don't have an account?") }}
        <a href="{{ route('register') }}" class="font-bold text-seaweed-700 hover:text-coffee-900 underline ml-1">
            {{ __('Register') }}
        </a>
    </div>
</x-layouts.guest>
