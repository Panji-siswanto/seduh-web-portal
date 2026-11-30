<section x-data="{ confirmingDeletion: {{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }} }" class="space-y-5">
    <header>
        <h2 class="font-serif text-2xl font-bold text-coffee-950">{{ __('Delete Account') }}</h2>
        <p class="mt-1 text-sm text-coffee-600">{{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}</p>
    </header>

    <x-button type="button" variant="danger" @click="confirmingDeletion = true">
        {{ __('Delete Account') }}
    </x-button>

    <div x-show="confirmingDeletion"
         x-cloak
         @keydown.escape.window="confirmingDeletion = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
        <div @click.outside="confirmingDeletion = false" class="w-full max-w-md bg-cream-50 border border-coffee-200 rounded-3xl shadow-2xl p-6">
            <form method="post" action="{{ route('profile.destroy') }}">
                @csrf
                @method('delete')

                <h3 class="font-serif text-2xl font-bold text-coffee-950">
                    {{ __('Are you sure you want to delete your account?') }}
                </h3>

                <p class="mt-2 text-sm text-coffee-600">
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                </p>

                <div class="mt-5">
                    <x-input-label for="delete_password" value="{{ __('Password') }}" class="sr-only" />
                    <x-password-input id="delete_password" name="password" class="mt-1 block w-full" placeholder="{{ __('Password') }}" />
                    <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <x-button type="button" variant="secondary" @click="confirmingDeletion = false">
                        {{ __('Cancel') }}
                    </x-button>

                    <x-button variant="danger">
                        {{ __('Delete Account') }}
                    </x-button>
                </div>
            </form>
        </div>
    </div>
</section>
