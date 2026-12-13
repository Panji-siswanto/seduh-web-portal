<div class="bg-cream-50 border border-coffee-200 rounded-3xl p-7 sm:p-8 shadow-sm">
    @if ($submitted)
        <div class="text-center py-8 space-y-4">
            <div class="w-14 h-14 mx-auto rounded-full bg-seaweed-100 text-seaweed-700 flex items-center justify-center">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <h3 class="font-serif text-3xl font-bold text-coffee-950">{{ __('seduh.contact.received_title') }}</h3>
            <p class="text-sm text-coffee-600 max-w-sm mx-auto leading-relaxed">
                {{ __('seduh.contact.received_body') }}
            </p>
            <button wire:click="resetForm" type="button" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                {{ __('seduh.contact.send_another') }}
            </button>
        </div>
    @else
        <div class="mb-6">
            <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.contact.eyebrow') }}</span>
            <h3 class="font-serif text-3xl font-bold text-coffee-950 mt-1">{{ __('seduh.contact.title') }}</h3>
            <p class="text-sm text-coffee-600 mt-1">{{ __('seduh.contact.subtitle') }}</p>
        </div>

        <form wire:submit="submit" class="space-y-4">
            <div>
                <x-input-label for="contact_name" :value="__('seduh.contact.name_label')" />
                <x-text-input wire:model="name" id="contact_name" type="text" class="mt-1.5 w-full" :placeholder="__('seduh.contact.name_placeholder')" />
                @error('name') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <x-input-label for="contact_email" :value="__('seduh.contact.email_label')" />
                <x-text-input wire:model="email" id="contact_email" type="email" class="mt-1.5 w-full" :placeholder="__('seduh.contact.email_placeholder')" />
                @error('email') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <x-input-label for="contact_topic" :value="__('seduh.contact.topic_label')" />
                <select wire:model="topic" id="contact_topic" class="mt-1.5 w-full rounded-xl bg-cream-50 border-coffee-200 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                    <option value="Product & Seaweed Sachet">{{ __('seduh.enums.contact_topic.product') }}</option>
                    <option value="Campus Pick-Up / BiFest Booth">{{ __('seduh.enums.contact_topic.pickup') }}</option>
                    <option value="Partnership & Bulk Orders">{{ __('seduh.enums.contact_topic.partnership') }}</option>
                </select>
                @error('topic') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <x-input-label for="contact_message" :value="__('seduh.contact.message_label')" />
                <textarea wire:model="message" id="contact_message" rows="4" class="mt-1.5 w-full rounded-xl bg-cream-50 border-coffee-200 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600" placeholder="{{ __('seduh.contact.message_placeholder') }}"></textarea>
                @error('message') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <x-button class="w-full py-3">
                <span wire:loading.remove wire:target="submit">{{ __('seduh.contact.send_button') }}</span>
                <span wire:loading wire:target="submit">{{ __('seduh.contact.sending') }}</span>
            </x-button>
        </form>
    @endif
</div>
