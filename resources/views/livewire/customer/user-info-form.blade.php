<section class="space-y-6">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="font-serif text-2xl font-bold text-coffee-950">{{ __('seduh.user_info.title') }}</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase tracking-wider">
                    {{ __('seduh.user_info.optional_badge') }}
                </span>
            </div>
            <p class="mt-1 text-sm text-coffee-600">{{ __('seduh.user_info.subtitle') }}</p>
        </div>
    </header>

    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-50 border border-seaweed-200 px-4 py-3 text-sm font-medium text-seaweed-800 flex items-center justify-between gap-4">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', null)" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">
                &times;
            </button>
        </div>
    @endif

    <form wire:submit="save" class="space-y-5">
        <div>
            <label for="user-info-phone" class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">
                {{ __('seduh.user_info.phone_label') }}
            </label>
            <input id="user-info-phone"
                   type="tel"
                   wire:model.live.debounce.300ms="phone_number"
                   placeholder="{{ __('seduh.user_info.phone_placeholder') }}"
                   class="w-full rounded-xl border-coffee-300 bg-white font-mono text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
            <p class="mt-1 text-xs text-coffee-500">{{ __('seduh.user_info.phone_help') }}</p>
            @error('phone_number') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="user-info-gender" class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">
                    {{ __('seduh.user_info.gender_label') }}
                </label>
                <select id="user-info-gender"
                        wire:model="gender"
                        class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                    <option value="">{{ __('seduh.user_info.gender_placeholder') }}</option>
                    @foreach ($genders as $genderCase)
                        <option value="{{ $genderCase->value }}">{{ $genderCase->label() }}</option>
                    @endforeach
                </select>
                @error('gender') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="user-info-birth-date" class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">
                    {{ __('seduh.user_info.birth_date_label') }}
                </label>
                <input id="user-info-birth-date"
                       type="date"
                       max="{{ now()->subDay()->format('Y-m-d') }}"
                       wire:model="birth_date"
                       class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                <p class="mt-1 text-xs text-coffee-500">{{ __('seduh.user_info.birth_date_help') }}</p>
                @error('birth_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <x-button type="submit">{{ __('seduh.user_info.save_btn') }}</x-button>

            @if ($hasPersistedInfo || $phone_number !== '' || $gender !== '' || $birth_date !== '')
                <button type="button"
                        wire:click="clearInfo"
                        class="px-4 py-2 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-700 hover:bg-cream-200 transition">
                    {{ __('seduh.user_info.clear_btn') }}
                </button>
            @endif
        </div>
    </form>
</section>
