<x-layouts.app :title="__('Profile — Seduh')">
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('Account Settings') }}</p>
            <h1 class="font-serif text-3xl font-bold text-coffee-950">{{ __('Profile & Security') }}</h1>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="p-6 sm:p-8 bg-cream-50 border border-coffee-200 shadow-sm rounded-3xl">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-6 sm:p-8 bg-cream-50 border border-coffee-200 shadow-sm rounded-3xl">
                <div class="max-w-xl">
                    <livewire:customer.user-info-form />
                </div>
            </div>

            <div class="p-6 sm:p-8 bg-cream-50 border border-coffee-200 shadow-sm rounded-3xl">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-6 sm:p-8 bg-cream-50 border border-coffee-200 shadow-sm rounded-3xl">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
