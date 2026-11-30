<div class="bg-cream-50 border border-coffee-200 rounded-3xl p-7 sm:p-8 shadow-sm">
    @if ($submitted)
        <div class="text-center py-8 space-y-4">
            <div class="w-14 h-14 mx-auto rounded-full bg-seaweed-100 text-seaweed-700 flex items-center justify-center">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <h3 class="font-serif text-3xl font-bold text-coffee-950">Message Received</h3>
            <p class="text-sm text-coffee-600 max-w-sm mx-auto leading-relaxed">
                Thank you for reaching out to Seduh! Our team at BINUS Venture Creation will respond to your inquiry shortly.
            </p>
            <button wire:click="resetForm" type="button" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                Send Another Inquiry
            </button>
        </div>
    @else
        <div class="mb-6">
            <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">Direct Inquiry</span>
            <h3 class="font-serif text-3xl font-bold text-coffee-950 mt-1">Contact Seduh Team</h3>
            <p class="text-sm text-coffee-600 mt-1">Questions about BiFest booth pick-ups, bulk sachets, or partnerships?</p>
        </div>

        <form wire:submit="submit" class="space-y-4">
            <div>
                <x-input-label for="contact_name" value="Your Name" />
                <x-text-input wire:model="name" id="contact_name" type="text" class="mt-1.5 w-full" placeholder="e.g., Nadia Pratama" />
                @error('name') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <x-input-label for="contact_email" value="Email Address" />
                <x-text-input wire:model="email" id="contact_email" type="email" class="mt-1.5 w-full" placeholder="you@binus.ac.id" />
                @error('email') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <x-input-label for="contact_topic" value="Topic" />
                <select wire:model="topic" id="contact_topic" class="mt-1.5 w-full rounded-xl bg-cream-50 border-coffee-200 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                    <option value="Product & Seaweed Sachet">Product &amp; Seaweed Sachet</option>
                    <option value="Campus Pick-Up / BiFest Booth">Campus Pick-Up / BiFest Booth</option>
                    <option value="Partnership & Bulk Orders">Partnership &amp; Bulk Orders</option>
                </select>
                @error('topic') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <x-input-label for="contact_message" value="Message" />
                <textarea wire:model="message" id="contact_message" rows="4" class="mt-1.5 w-full rounded-xl bg-cream-50 border-coffee-200 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600" placeholder="Tell us how we can brew for you..."></textarea>
                @error('message') <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <x-button class="w-full py-3">
                <span wire:loading.remove wire:target="submit">Send Message</span>
                <span wire:loading wire:target="submit">Sending...</span>
            </x-button>
        </form>
    @endif
</div>
