<x-guest-layout>
    <div class="text-center mb-6">
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-indigo-50 text-indigo-600 mb-3">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
            </svg>
        </div>
        <h2 class="text-xl font-bold text-gray-900">{{ __('Link Google Account') }}</h2>
        <p class="text-sm text-gray-600 mt-1">
            {{ __('An existing account was found matching your Google email.') }}
        </p>
    </div>

    <!-- Account Details Card -->
    <div class="bg-gray-50 rounded-lg p-4 mb-6 border border-gray-200">
        <div class="flex items-center space-x-3">
            @if(!empty($pending['google_avatar']))
                <img class="w-10 h-10 rounded-full" src="{{ $pending['google_avatar'] }}" alt="Google Avatar">
            @else
                <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 font-bold">
                    {{ strtoupper(substr($pending['name'], 0, 1)) }}
                </div>
            @endif
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-gray-900 truncate">
                    {{ $pending['name'] }}
                </p>
                <p class="text-xs text-gray-500 truncate">
                    {{ $pending['email'] }}
                </p>
            </div>
            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                {{ __('Google Match') }}
            </span>
        </div>
    </div>

    <!-- Explanation -->
    <div class="text-sm text-gray-600 mb-6 space-y-2">
        <p>
            {{ __('Would you like to link this Google account to your existing profile?') }}
        </p>
        <p class="text-xs text-gray-500">
            {{ __('After linking, your email will automatically be marked as verified, and you can log in using either your existing password or Google.') }}
        </p>
    </div>

    <!-- Actions -->
    <div class="space-y-3">
        <!-- Confirm Form -->
        <form method="POST" action="{{ route('google.confirm-link.submit') }}">
            @csrf
            <button type="submit"
                    class="w-full flex items-center justify-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition duration-150 ease-in-out">
                <svg class="w-4 h-4 mr-2" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                {{ __('Confirm & Link Account') }}
            </button>
        </form>

        <!-- Cancel Form -->
        <form method="POST" action="{{ route('google.cancel-link') }}">
            @csrf
            <button type="submit"
                    class="w-full flex items-center justify-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition duration-150 ease-in-out">
                {{ __('Cancel') }}
            </button>
        </form>
    </div>
</x-guest-layout>
