<div class="space-y-6">
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 sm:p-8 shadow-sm space-y-4">
        <div class="space-y-1">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.track.lookup_eyebrow') }}</p>
            <h2 class="font-serif text-3xl font-bold text-coffee-950">{{ __('seduh.track.lookup_title') }}</h2>
            <p class="text-sm text-coffee-600">
                {{ __('seduh.track.lookup_subtitle_prefix') }} <span class="font-mono font-semibold">SDH-20261213-ABCD</span>{{ __('seduh.track.lookup_subtitle_suffix') }}
            </p>
        </div>

        <form wire:submit="track" class="flex flex-col sm:flex-row gap-3">
            <input type="text"
                   wire:model="orderCode"
                   placeholder="{{ __('seduh.track.input_placeholder') }}"
                   class="flex-1 rounded-xl border-coffee-300 bg-white font-mono text-sm uppercase text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
            <button type="submit"
                    class="px-6 py-3 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition shrink-0">
                {{ __('seduh.track.track_btn') }}
            </button>
        </form>

        @if ($errorMessage)
            <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-semibold text-red-800">
                {{ $errorMessage }}
            </div>
        @endif
    </div>

    @if ($searchedCode && ! $order)
        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-10 text-center space-y-2 shadow-sm">
            <p class="font-serif text-2xl font-bold text-coffee-950">{{ __('seduh.track.not_found_title') }}</p>
            <p class="text-sm text-coffee-600">
                {{ __('seduh.track.not_found_prefix') }} <span class="font-mono font-bold text-coffee-900">{{ $searchedCode }}</span>{{ __('seduh.track.not_found_suffix') }}
            </p>
        </div>
    @elseif ($order)
        @php
            $statusBadgeClass = match ($order->status->value) {
                'finished' => 'bg-seaweed-100 text-seaweed-800',
                'paid', 'processing', 'ready_for_pickup', 'shipped' => 'bg-amber-100 text-amber-900',
                'cancelled', 'expired' => 'bg-red-100 text-red-800',
                default => 'bg-coffee-200 text-coffee-800',
            };
        @endphp

        <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
            <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-seaweed-200">
                        {{ $order->fulfillment_method->label() }} &middot; {{ __('seduh.track.customer_prefix') }} {{ $maskedBuyer }}
                    </p>
                    <h3 class="font-serif text-3xl font-bold mt-0.5">{{ $order->order_number }}</h3>
                    <p class="text-xs text-cream-200/80 mt-0.5">
                        {{ __('seduh.track.placed_prefix') }} {{ ($order->placed_at ?? $order->created_at)?->format('d M Y, H:i') }}
                    </p>
                </div>

                <span class="px-3.5 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider {{ $statusBadgeClass }}">
                    {{ $order->status->label() }}
                </span>
            </div>

            <div class="p-6 space-y-6 text-sm">
                @if (! in_array($order->status->value, ['cancelled', 'expired'], true))
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                        @foreach ($progressSteps as $idx => $step)
                            <div class="rounded-2xl border px-3 py-2.5 text-xs {{ $step['current'] ? 'border-seaweed-600 bg-seaweed-50 text-seaweed-900 font-bold' : ($step['completed'] ? 'border-seaweed-200 bg-white text-seaweed-800 font-semibold' : 'border-coffee-200 bg-cream-100/60 text-coffee-500') }}">
                                <span class="block text-[10px] uppercase tracking-wider opacity-75">{{ __('seduh.track.step_label', ['number' => $idx + 1]) }}</span>
                                <span class="block mt-0.5">{{ $step['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-semibold text-red-800">
                        {{ __('seduh.track.closed_status_notice', ['status' => $order->status->label()]) }}
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 text-xs space-y-1">
                        @if ($order->pickupPoint)
                            <p class="font-bold uppercase tracking-wider text-coffee-600">{{ __('seduh.enums.fulfillment_method.pickup') }}</p>
                            <p class="font-semibold text-coffee-950 text-sm">{{ $order->pickupPoint->name }}</p>
                            @if ($order->pickupPoint->location_detail)
                                <p class="text-coffee-600">{{ $order->pickupPoint->location_detail }}</p>
                            @endif
                            @if ($order->pickup_scheduled_at)
                                <p class="text-seaweed-800 font-semibold pt-1">
                                    {{ __('seduh.orders.scheduled_pickup') }}: {{ $order->pickup_scheduled_at->format('d M Y, H:i') }}
                                </p>
                            @endif
                        @elseif ($order->shipment)
                            <p class="font-bold uppercase tracking-wider text-coffee-600">{{ __('seduh.enums.fulfillment_method.delivery') }}</p>
                            <p class="font-semibold text-coffee-950 text-sm">
                                {{ $order->shipment->courier }} {{ $order->shipment->service ? '('.$order->shipment->service.')' : '' }}
                            </p>
                            <p class="font-mono text-coffee-800">
                                {{ __('seduh.track.tracking_resi') }}: {{ $order->shipment->tracking_number ?: __('seduh.orders.pending_dispatch') }}
                            </p>
                            <p class="text-coffee-600">{{ __('seduh.track.destination_area') }}: {{ $publicDestination }}</p>
                        @endif
                    </div>

                    <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 text-xs space-y-1.5">
                        <p class="font-bold uppercase tracking-wider text-coffee-600">{{ __('seduh.track.items_summary') }}</p>
                        @foreach ($order->items as $item)
                            <div class="flex items-center justify-between gap-2 text-coffee-900">
                                <span>{{ $item->product_name }} ({{ $item->variant_label }}) &times; {{ $item->quantity }}</span>
                                <span class="font-semibold">Rp {{ number_format($item->line_total, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                        <div class="pt-1.5 border-t border-coffee-200 flex items-center justify-between font-bold text-coffee-950 text-sm">
                            <span>{{ __('seduh.checkout.grand_total') }}</span>
                            <span>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-2 pt-2 border-t border-coffee-200">
                    <p class="text-xs font-bold uppercase tracking-wider text-coffee-600">{{ __('seduh.track.public_timeline') }}</p>
                    <div class="space-y-2 text-xs">
                        @forelse ($order->statusHistories as $history)
                            <div class="rounded-xl bg-white border border-coffee-200/80 px-4 py-2.5 flex items-center justify-between gap-2">
                                <div>
                                    <p class="font-bold text-coffee-950">
                                        {{ $history->from_status?->label() ?? __('seduh.orders.order_created') }} &rarr; {{ $history->to_status->label() }}
                                    </p>
                                    @if ($history->note)
                                        <p class="text-coffee-600 mt-0.5">{{ $history->note }}</p>
                                    @endif
                                </div>
                                <span class="text-coffee-500 shrink-0">{{ $history->created_at?->format('d M, H:i') }}</span>
                            </div>
                        @empty
                            <p class="text-coffee-500">{{ __('seduh.track.timeline_empty') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
