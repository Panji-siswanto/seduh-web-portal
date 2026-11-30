@props(['disabled' => false])

<div x-data="{ show: false }" class="relative">
    <input @disabled($disabled)
           :type="show ? 'text' : 'password'"
           {{ $attributes->merge(['class' => 'bg-cream-50 border-coffee-200 text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600 rounded-xl shadow-sm pr-10 transition']) }}>

    <button type="button"
            @click="show = !show"
            tabindex="-1"
            class="absolute inset-y-0 right-0 pr-3 flex items-center text-coffee-500 hover:text-coffee-900 focus:outline-none"
            aria-label="Toggle password visibility">
        <svg x-show="!show" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
        </svg>

        <svg x-show="show" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
        </svg>
    </button>
</div>
