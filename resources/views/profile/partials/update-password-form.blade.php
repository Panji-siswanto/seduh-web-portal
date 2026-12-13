@php($hasPassword = filled(auth()->user()?->password))

<section>
    <header>
        <h2 class="font-serif text-2xl font-bold text-coffee-950">
            {{ $hasPassword ? __('Update Password') : __('Set Password') }}
        </h2>
        <p class="mt-1 text-sm text-coffee-600">
            {{ $hasPassword
                ? __('Ensure your account is using a long, random password to stay secure.')
                : __('Your account was created with Google Sign-In. Set a password below if you would also like to sign in with email and password.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')

        @if ($hasPassword)
            <div>
                <x-input-label for="update_password_current_password" :value="__('Current Password')" />
                <x-password-input id="update_password_current_password" name="current_password" class="mt-1.5 block w-full" autocomplete="current-password" />
                <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
            </div>
        @endif

        <div>
            <x-input-label for="update_password_password" :value="__('New Password')" />
            <x-password-input id="update_password_password" name="password" class="mt-1.5 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('Confirm Password')" />
            <x-password-input id="update_password_password_confirmation" name="password_confirmation" class="mt-1.5 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1.5" />
        </div>

        <div class="flex items-center gap-4">
            <x-button>{{ __('Save') }}</x-button>

            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)" class="text-sm font-medium text-seaweed-700">
                    {{ __('Saved.') }}
                </p>
            @endif
        </div>
    </form>
</section>
