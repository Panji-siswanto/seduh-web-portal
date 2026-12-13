<x-layouts.guest>
    <h1 class="font-serif text-2xl font-bold text-coffee-950 mb-2">{{ __('Verify your email') }}</h1>
    <p class="mb-4 text-sm text-coffee-600 leading-relaxed">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-xl bg-seaweed-50 border border-seaweed-200 p-3 font-medium text-xs text-seaweed-800">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button>
                {{ __('Resend Verification Email') }}
            </x-button>
        </form>

        <div class="flex items-center gap-4">
            <a href="{{ route('verification.notice') }}" class="text-xs font-semibold text-seaweed-700 hover:text-coffee-950 underline">
                {{ __("I've verified") }}
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="underline text-xs font-semibold text-coffee-600 hover:text-coffee-950">
                    {{ __('Log Out') }}
                </button>
            </form>
        </div>
    </div>
</x-layouts.guest>
