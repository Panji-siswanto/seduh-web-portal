<a href="{{ route('cart') }}"
   title="Shopping Cart"
   aria-label="Shopping Cart ({{ $count }})"
   class="relative inline-flex items-center justify-center w-10 h-10 rounded-xl border transition {{ $isActive ? 'border-seaweed-600 bg-seaweed-100 text-seaweed-800' : 'border-coffee-200 bg-cream-50 text-coffee-900 hover:border-seaweed-500 hover:text-seaweed-700' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
    </svg>
    @if ($count > 0)
        <span class="absolute -top-1.5 -right-1.5 min-w-[20px] h-5 px-1 rounded-full bg-seaweed-600 text-cream-50 text-[10px] font-bold flex items-center justify-center shadow-sm ring-2 ring-cream-100">
            {{ $count > 99 ? '99+' : $count }}
        </span>
    @endif
</a>