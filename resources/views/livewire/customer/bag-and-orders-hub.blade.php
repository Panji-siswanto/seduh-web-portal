<div class="space-y-8">
    <div class="flex flex-wrap items-center gap-2 pb-4 border-b border-coffee-200/80">
        @foreach ($stages as $item)
            @php
                $isActive = $stage === $item['key'];
                $isPendingHighlight = ! $isActive && $item['key'] === 'pending_payment' && $item['count'] > 0;
            @endphp
            <button type="button"
                    wire:key="stage-pill-{{ $item['key'] }}"
                    wire:click="setStage('{{ $item['key'] }}')"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold uppercase tracking-wider whitespace-nowrap transition {{ $isActive ? 'bg-coffee-900 text-cream-50 shadow-sm' : ($isPendingHighlight ? 'bg-amber-50 text-amber-900 border border-amber-300 hover:bg-amber-100' : 'bg-cream-50 text-coffee-800 border border-coffee-200 hover:bg-cream-200') }}">
                <span>{{ $item['label'] }}</span>
                <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[10px] font-bold {{ $isActive ? 'bg-seaweed-600 text-cream-50' : ($isPendingHighlight ? 'bg-amber-200 text-amber-950' : 'bg-cream-200 text-coffee-800') }}">
                    {{ $item['count'] }}
                </span>
            </button>
        @endforeach
    </div>

    @if ($stage === 'cart')
        <livewire:customer.shopping-cart wire:key="hub-stage-cart" />
    @else
        <livewire:customer.order-history :initial-status="$stage" :embedded="true" wire:key="hub-stage-orders-{{ $stage }}" />
    @endif
</div>