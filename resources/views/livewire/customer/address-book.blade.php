<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-100 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-900">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-2xl bg-red-50 border border-red-200 px-5 py-3.5 text-sm font-medium text-red-800">
            {{ $errorMessage }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-coffee-600">
            {{ __('Manage delivery addresses across Indonesia (38 provinces & 514 Kabupaten/Kota) for faster courier checkout.') }}
        </p>

        <button type="button"
                wire:click="openCreateModal"
                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
            + {{ __('Add New Address') }}
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse ($addresses as $address)
            <div wire:key="address-{{ $address->id }}"
                 class="rounded-3xl bg-cream-50 border {{ $address->is_default ? 'border-seaweed-500 ring-1 ring-seaweed-500/20' : 'border-coffee-200' }} p-6 shadow-sm flex flex-col justify-between space-y-4">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-serif text-2xl font-bold text-coffee-950">{{ $address->label }}</h3>
                        @if ($address->is_default)
                            <span class="px-2.5 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-[11px] font-bold uppercase">
                                {{ __('Default') }}
                            </span>
                        @endif
                    </div>

                    <p class="text-sm font-semibold text-coffee-900">
                        {{ $address->recipient_name }} &middot; {{ $address->recipient_phone }}
                    </p>
                    <p class="text-xs text-coffee-700 leading-relaxed">
                        {{ $address->full_address }}
                    </p>
                </div>

                <div class="pt-4 border-t border-coffee-200/70 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        @if (! $address->is_default)
                            <button type="button"
                                    wire:click="setDefault({{ $address->id }})"
                                    class="text-xs font-bold text-seaweed-700 hover:underline">
                                {{ __('Set as Default') }}
                            </button>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button"
                                wire:click="openEditModal({{ $address->id }})"
                                class="px-3 py-1.5 rounded-lg border border-coffee-300 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                            {{ __('Edit') }}
                        </button>
                        <button type="button"
                                wire:click="deleteAddress({{ $address->id }})"
                                wire:confirm="{{ __('Delete this saved address?') }}"
                                class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">
                            {{ __('Delete') }}
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-3xl bg-cream-50 border border-coffee-200 p-10 text-center text-coffee-600">
                {{ __('No saved addresses yet. Click "+ Add New Address" to add a delivery location.') }}
            </div>
        @endforelse
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="w-full max-w-xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden my-8">
                <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <h3 class="font-serif text-2xl font-bold">
                        {{ $editingId ? __('Edit Saved Address') : __('Add Delivery Address') }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        {{ __('Close') }}
                    </button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('Address Label') }} *</label>
                            <input type="text"
                                   wire:model="label"
                                   placeholder="{{ __('e.g., Kos BINUS Anggrek, Home') }}"
                                   class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('label') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('Recipient Phone') }} *</label>
                            <input type="text"
                                   wire:model="recipient_phone"
                                   placeholder="0812-xxxx-xxxx"
                                   class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('recipient_phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('Recipient Full Name') }} *</label>
                        <input type="text"
                               wire:model="recipient_name"
                               class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        @error('recipient_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('Province') }} *</label>
                            <select wire:model.live="province_id"
                                    class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                                <option value="">{{ __('Select province...') }}</option>
                                @foreach ($provinces as $province)
                                    <option value="{{ $province->id }}">{{ $province->name }}</option>
                                @endforeach
                            </select>
                            @error('province_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('City / Kabupaten') }} *</label>
                            <select wire:model="city_id"
                                    @disabled($province_id === '')
                                    class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500 disabled:bg-cream-100">
                                <option value="">{{ __('Select city...') }}</option>
                                @foreach ($cities as $city)
                                    <option value="{{ $city->id }}">{{ $city->full_name }}</option>
                                @endforeach
                            </select>
                            @error('city_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('District (Kecamatan)') }} *</label>
                            <input type="text"
                                   wire:model="district"
                                   placeholder="{{ __('e.g., Kebon Jeruk') }}"
                                   class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('district') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('Postal Code') }} *</label>
                            <input type="text"
                                   wire:model="postal_code"
                                   placeholder="{{ __('e.g., 11530') }}"
                                   class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('postal_code') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('Street Address') }} *</label>
                        <textarea rows="2"
                                  wire:model="street_line"
                                  placeholder="{{ __('Street name, house/kos number, landmarks...') }}"
                                  class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                        @error('street_line') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-1">
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-coffee-900 cursor-pointer">
                            <input type="checkbox" wire:model="is_default" class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-500" />
                            <span>{{ __('Set as default delivery address') }}</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-coffee-200 flex justify-end gap-3">
                        <button type="button"
                                wire:click="closeModal"
                                class="px-4 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ $editingId ? __('Save Changes') : __('Save Address') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>