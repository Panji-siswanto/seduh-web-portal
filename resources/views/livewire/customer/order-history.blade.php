<div class="space-y-6"
     x-data="{
         snapModalOpen: false,
         snapOrderId: null,
         snapRedirectUrl: null,
         closeSnapModal(shouldSync = false) {
             const closedOrderId = this.snapOrderId;
             if (window.snap && typeof window.snap.hide === 'function') {
                 try { window.snap.hide(); } catch (e) {}
             }
             this.snapModalOpen = false;
             this.snapOrderId = null;
             this.snapRedirectUrl = null;
             const container = document.getElementById('seduh-snap-embed');
             if (container) container.innerHTML = '';
             if (shouldSync && closedOrderId) {
                 $wire.syncPaymentAfterModalClose(closedOrderId);
             }
         },
         openSnap(token, orderId, redirectUrl) {
             if (!token) return;
             if (window.snap && typeof window.snap.embed === 'function') {
                 this.snapOrderId = orderId;
                 this.snapRedirectUrl = redirectUrl || null;
                 this.snapModalOpen = true;
                 this.$nextTick(() => {
                     if (window.snap && typeof window.snap.hide === 'function') {
                         try { window.snap.hide(); } catch (e) {}
                     }
                     const container = document.getElementById('seduh-snap-embed');
                     if (container) container.innerHTML = '';
                     window.snap.embed(token, {
                         embedId: 'seduh-snap-embed',
                         onSuccess: () => { this.closeSnapModal(false); $wire.checkPaymentStatus(orderId); },
                         onPending: (result) => { this.closeSnapModal(false); $wire.handleSnapPending(orderId, result?.payment_type || null, result?.transaction_id || null); },
                         onError: () => { $wire.checkPaymentStatus(orderId); },
                         onClose: () => { this.closeSnapModal(true); }
                     });
                 });
             } else if (window.snap && typeof window.snap.pay === 'function') {
                 window.snap.pay(token, {
                     onSuccess: () => $wire.checkPaymentStatus(orderId),
                     onPending: (result) => $wire.handleSnapPending(orderId, result?.payment_type || null, result?.transaction_id || null),
                     onError: () => $wire.checkPaymentStatus(orderId),
                     onClose: () => $wire.syncPaymentAfterModalClose(orderId)
                 });
             } else if (redirectUrl) {
                 window.open(redirectUrl, '_blank', 'noopener');
             }
         }
     }"
     x-on:midtrans-open-snap.window="openSnap($event.detail.token, $event.detail.orderId, $event.detail.redirectUrl)"
     x-on:keydown.escape.window="if (snapModalOpen) closeSnapModal(true)"
     x-init="
         @if ($autoOpenSnapToken && $autoOpenSnapOrderId)
             window.__seduhAutoSnapOpened = window.__seduhAutoSnapOpened || {};
             if (!window.__seduhAutoSnapOpened[@js($autoOpenSnapToken)]) {
                 window.__seduhAutoSnapOpened[@js($autoOpenSnapToken)] = true;
                 setTimeout(() => openSnap(@js($autoOpenSnapToken), {{ (int) $autoOpenSnapOrderId }}, @js($autoOpenSnapRedirectUrl)), 350);
             }
         @endif
     ">
    @if (session('order_placed'))
        <div class="rounded-2xl bg-seaweed-100 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-900">
            {{ session('order_placed') }}
        </div>
    @endif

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

    @if (! $embedded)
        <div class="flex flex-wrap items-center justify-between gap-4">
            <select wire:model.live="statusFilter"
                    class="rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                <option value="all">{{ __('seduh.orders.all_statuses') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>

            <a href="{{ route('catalogue') }}"
               class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                {{ __('seduh.orders.new_order') }}
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="{{ $selectedOrder ? 'lg:col-span-6' : 'lg:col-span-12' }} space-y-4">
            @forelse ($orders as $order)
                @php
                    $badgeClass = match ($order->status->value) {
                        'finished' => 'bg-seaweed-100 text-seaweed-800',
                        'paid', 'processing', 'ready_for_pickup', 'shipped' => 'bg-amber-100 text-amber-900',
                        'cancelled', 'expired' => 'bg-red-100 text-red-800',
                        default => 'bg-coffee-200 text-coffee-800',
                    };
                @endphp
                <div wire:key="cust-order-{{ $order->id }}"
                     class="rounded-3xl bg-cream-50 border {{ $selectedOrderId === $order->id ? 'border-seaweed-600 ring-1 ring-seaweed-600/20' : 'border-coffee-200' }} p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono font-bold text-coffee-950">{{ $order->order_number }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                {{ $order->status->label() }}
                            </span>
                        </div>
                        <p class="text-xs text-coffee-600">
                            {{ $order->placed_at?->format('d M Y, H:i') }} &middot;
                            {{ $order->fulfillment_method->label() }} &middot;
                            {{ __('seduh.orders.items_count', ['count' => $order->items_count]) }}
                        </p>
                        @if ($order->status->value === 'pending_payment' && $order->expires_at)
                            <p class="text-[11px] font-semibold text-amber-800"
                               wire:key="list-countdown-{{ $order->id }}"
                               x-data="{
                                   expiresAt: new Date(@js($order->expires_at->toIso8601String())).getTime(),
                                   label: '',
                                   triggered: false,
                                   tick() {
                                       const diff = Math.floor((this.expiresAt - Date.now()) / 1000);
                                       if (diff <= 0) {
                                           this.label = 'Expiring order...';
                                           if (!this.triggered) {
                                               this.triggered = true;
                                               $wire.expireTimedOutOrders();
                                           }
                                           return;
                                       }
                                       const m = String(Math.floor(diff / 60)).padStart(2, '0');
                                       const s = String(diff % 60).padStart(2, '0');
                                       this.label = 'Pay within ' + m + ':' + s;
                                   }
                               }"
                               x-init="tick(); const t = setInterval(() => tick(), 1000); $cleanup(() => clearInterval(t));">
                                <span x-text="label">Pay before {{ $order->expires_at->format('d M Y, H:i') }}</span>
                            </p>
                        @endif
                    </div>

                    <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                        <span class="font-bold text-coffee-950">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</span>
                        @if ($order->status->value === 'pending_payment' && ! $order->isExpired() && $midtransConfigured)
                            <button type="button"
                                    wire:click="startPayment({{ $order->id }})"
                                    wire:loading.attr="disabled"
                                    class="px-4 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition whitespace-nowrap">
                                {{ $order->latestPayment?->isOngoing() ? __('seduh.orders.continue_payment') : __('seduh.orders.pay_now') }}
                            </button>
                        @endif
                        <button type="button"
                                wire:click="selectOrder({{ $order->id }})"
                                class="px-4 py-2 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                            {{ __('seduh.orders.track') }}
                        </button>
                    </div>
                </div>
            @empty
                <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-12 text-center text-coffee-600 shadow-sm">
                    {{ $statusFilter === 'all' ? __('seduh.orders.empty_all') : __('seduh.orders.empty_stage') }}
                </div>
            @endforelse

            @if ($orders->hasPages())
                <div class="pt-2">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>

        @if ($selectedOrder)
            <div class="lg:col-span-6 rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-seaweed-200">{{ $selectedOrder->fulfillment_method->label() }}</p>
                        <h3 class="font-serif text-2xl font-bold">{{ $selectedOrder->order_number }}</h3>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('orders.invoice', $selectedOrder->order_number) }}"
                           class="px-3 py-1.5 rounded-lg bg-seaweed-600 text-cream-50 text-[11px] font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ __('seduh.orders.download_invoice') }}
                        </a>
                        <button type="button" wire:click="closeDetail" class="text-xs font-bold text-cream-200 hover:text-cream-50">
                            {{ __('seduh.catalogue.close') }}
                        </button>
                    </div>
                </div>

                <div class="p-6 space-y-5 text-sm">
                    @if ($selectedOrder->status->value === 'pending_payment')
                        @php $isPaymentOngoing = $selectedOrder->latestPayment?->isOngoing() ?? false; @endphp
                        <div class="rounded-2xl border border-amber-300 bg-amber-50/80 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-amber-900">
                                        {{ __('seduh.orders.payment_required') }}
                                        @if (! $midtransIsProduction)
                                            <span class="ml-1 px-2 py-0.5 rounded-full bg-amber-200/80 text-[10px]">{{ __('seduh.orders.sandbox') }}</span>
                                        @endif
                                        @if ($isPaymentOngoing)
                                            <span class="ml-1 px-2 py-0.5 rounded-full bg-seaweed-100 text-seaweed-800 text-[10px]">{{ __('seduh.orders.ongoing') }} &middot; {{ $selectedOrder->latestPayment->paymentTypeLabel() }}</span>
                                        @endif
                                    </p>
                                    @if ($selectedOrder->expires_at)
                                        <p class="text-xs font-semibold text-amber-800 mt-0.5"
                                           wire:key="countdown-{{ $selectedOrder->id }}"
                                           x-data="{
                                               expiresAt: new Date(@js($selectedOrder->expires_at->toIso8601String())).getTime(),
                                               label: '',
                                               triggered: false,
                                               tick() {
                                                   const diff = Math.floor((this.expiresAt - Date.now()) / 1000);
                                                   if (diff <= 0) {
                                                       this.label = 'Expiring order...';
                                                       if (!this.triggered) {
                                                           this.triggered = true;
                                                           $wire.expireTimedOutOrders();
                                                       }
                                                       return;
                                                   }
                                                   const m = String(Math.floor(diff / 60)).padStart(2, '0');
                                                   const s = String(diff % 60).padStart(2, '0');
                                                   this.label = 'Time remaining: ' + m + ':' + s;
                                               }
                                           }"
                                           x-init="tick(); const t = setInterval(() => tick(), 1000); $cleanup(() => clearInterval(t));">
                                            <span x-text="label">Pay before {{ $selectedOrder->expires_at->format('d M Y, H:i') }}</span>
                                        </p>
                                    @endif
                                </div>

                                @if ($selectedOrder->latestPayment)
                                    <span class="font-mono text-[11px] font-semibold text-coffee-700">
                                        {{ $selectedOrder->latestPayment->midtrans_order_id }}
                                    </span>
                                @endif
                            </div>

                            @if (! $selectedOrder->isExpired())
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($isPaymentOngoing)
                                        <button type="button"
                                                wire:click="startPayment({{ $selectedOrder->id }})"
                                                wire:loading.attr="disabled"
                                                class="px-4 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                            {{ __('seduh.orders.continue_payment') }}
                                        </button>

                                        <button type="button"
                                                wire:click="startPayment({{ $selectedOrder->id }}, true)"
                                                wire:loading.attr="disabled"
                                                class="px-3.5 py-2 rounded-xl border border-coffee-300 bg-white text-xs font-bold text-coffee-800 hover:bg-cream-100 transition">
                                            {{ __('seduh.orders.restart_payment') }}
                                        </button>

                                        <button type="button"
                                                wire:click="checkPaymentStatus({{ $selectedOrder->id }})"
                                                wire:loading.attr="disabled"
                                                class="px-3.5 py-2 rounded-xl border border-coffee-300 bg-white text-xs font-bold text-coffee-800 hover:bg-cream-100 transition">
                                            {{ __('seduh.orders.check_status') }}
                                        </button>
                                    @else
                                        <button type="button"
                                                wire:click="startPayment({{ $selectedOrder->id }})"
                                                wire:loading.attr="disabled"
                                                class="px-4 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                            {{ __('seduh.orders.pay_now') }}
                                        </button>

                                        @if ($selectedOrder->latestPayment)
                                            <button type="button"
                                                    wire:click="checkPaymentStatus({{ $selectedOrder->id }})"
                                                    wire:loading.attr="disabled"
                                                    class="px-3.5 py-2 rounded-xl border border-coffee-300 bg-white text-xs font-bold text-coffee-800 hover:bg-cream-100 transition">
                                                {{ __('seduh.orders.check_status') }}
                                            </button>
                                        @endif
                                    @endif
                                </div>

                                <p role="note" class="pt-2.5 border-t border-amber-200/80 text-xs text-amber-950/90 leading-relaxed">
                                    {{ __('seduh.academic_notice.order_detail_payment') }}
                                </p>

                                @if (! $midtransConfigured)
                                    <p class="text-[11px] text-amber-900/90">
                                        Online payment is currently unavailable.
                                    </p>
                                @endif

                                @if ($canUseDevSimulator)
                                    <div class="pt-3 border-t border-amber-300/70 flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-[11px] font-semibold text-amber-900">
                                            {{ __('seduh.orders.dev_simulator_label') }}
                                        </span>
                                        <div class="flex flex-wrap gap-2">
                                            <button type="button"
                                                    wire:click="simulateSandboxPayment({{ $selectedOrder->id }}, 'settlement')"
                                                    class="px-3 py-1.5 rounded-lg bg-coffee-900 text-cream-50 text-[11px] font-bold hover:bg-coffee-800 transition">
                                                {{ __('seduh.orders.simulate_paid') }}
                                            </button>
                                            <button type="button"
                                                    wire:click="simulateSandboxPayment({{ $selectedOrder->id }}, 'expire')"
                                                    class="px-3 py-1.5 rounded-lg border border-red-300 bg-white text-red-700 text-[11px] font-bold hover:bg-red-50 transition">
                                                {{ __('seduh.orders.simulate_expired') }}
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            @else
                                <p class="text-xs font-semibold text-red-700">
                                    {{ __('seduh.orders.payment_expired_notice') }}
                                </p>
                            @endif
                        </div>
                    @elseif ($selectedOrder->latestPayment && $selectedOrder->latestPayment->transaction_status->isPaid($selectedOrder->latestPayment->fraud_status))
                        <div class="rounded-2xl border border-seaweed-200 bg-seaweed-50/70 p-4 text-xs flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-bold uppercase tracking-wider text-seaweed-800">{{ __('seduh.orders.payment_verified') }}</p>
                                <p class="font-semibold text-coffee-950 mt-0.5">
                                    {{ $selectedOrder->latestPayment->paymentTypeLabel() }}
                                    &middot;
                                    <span class="font-mono">{{ $selectedOrder->latestPayment->midtrans_order_id }}</span>
                                </p>
                                @if ($selectedOrder->latestPayment->paid_at)
                                    <p class="text-coffee-600 mt-0.5">{{ __('seduh.orders.settled') }} {{ $selectedOrder->latestPayment->paid_at->format('d M Y, H:i') }}</p>
                                @endif
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-seaweed-100 text-seaweed-800 font-bold uppercase text-[11px]">
                                {{ $selectedOrder->latestPayment->transaction_status->label() }}
                            </span>
                        </div>
                    @endif

                    @if ($selectedOrder->pickupPoint)
                        <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <p class="font-bold uppercase text-coffee-600">{{ __('seduh.enums.fulfillment_method.pickup') }}</p>
                                <p class="font-semibold text-coffee-950 mt-0.5">{{ $selectedOrder->pickupPoint->name }}</p>
                                @if ($selectedOrder->pickupPoint->location_detail)
                                    <p class="text-coffee-600">{{ $selectedOrder->pickupPoint->location_detail }}</p>
                                @endif
                                @if ($selectedOrder->pickup_scheduled_at)
                                    <p class="text-seaweed-800 font-semibold mt-1">
                                        {{ __('seduh.orders.scheduled_pickup') }}: {{ $selectedOrder->pickup_scheduled_at->format('d M Y, H:i') }}
                                    </p>
                                @endif
                            </div>

                            @if (in_array($selectedOrder->status->value, ['paid', 'processing', 'ready_for_pickup'], true))
                                <div x-data="{ qrZoomOpen: false }" class="shrink-0">
                                    <button type="button"
                                            @click="qrZoomOpen = true"
                                            class="group flex items-center gap-3 rounded-xl bg-white border border-seaweed-200 px-3 py-2.5 text-left hover:border-seaweed-500 hover:shadow-sm transition cursor-pointer">
                                        <img src="{{ app(\App\Services\OrderQrCodeService::class)->dataUri($selectedOrder, 96) }}"
                                             alt="Pickup Verification QR"
                                             class="w-16 h-16 rounded border border-coffee-200 group-hover:scale-105 transition" />
                                        <div>
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-seaweed-800">{{ __('seduh.orders.pickup_qr_title') }}</p>
                                            <p class="font-mono text-[11px] font-bold text-coffee-950 mt-0.5">{{ $selectedOrder->order_number }}</p>
                                            <p class="text-[10px] text-coffee-600">{{ __('seduh.orders.pickup_qr_hint') }}</p>
                                            <p class="text-[10px] font-semibold text-seaweed-700 mt-0.5">{{ __('seduh.orders.pickup_qr_tap_zoom') }} &rarr;</p>
                                        </div>
                                    </button>

                                    <div x-show="qrZoomOpen"
                                         x-cloak
                                         @keydown.escape.window="qrZoomOpen = false"
                                         @click.self="qrZoomOpen = false"
                                         class="fixed inset-0 z-[70] flex items-center justify-center bg-coffee-950/75 backdrop-blur-sm p-4">
                                        <div class="w-full max-w-sm rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl p-6 text-center space-y-4">
                                            <div>
                                                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.orders.pickup_qr_title') }}</p>
                                                <h4 class="font-serif text-2xl font-bold text-coffee-950 mt-0.5">{{ $selectedOrder->order_number }}</h4>
                                                <p class="text-xs text-coffee-600 mt-0.5">{{ $selectedOrder->pickupPoint->name }}</p>
                                            </div>

                                            <div class="inline-flex p-4 rounded-2xl bg-white border border-coffee-200 shadow-inner">
                                                <img src="{{ app(\App\Services\OrderQrCodeService::class)->dataUri($selectedOrder, 260) }}"
                                                     alt="Enlarged Pickup Verification QR"
                                                     class="w-60 h-60" />
                                            </div>

                                            <p class="text-xs text-coffee-600">{{ __('seduh.orders.pickup_qr_hint') }}</p>

                                            <button type="button"
                                                    @click="qrZoomOpen = false"
                                                    class="w-full px-5 py-2.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                                                {{ __('seduh.orders.close') }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @elseif ($selectedOrder->shipment)
                        <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 text-xs space-y-1">
                            <p class="font-bold uppercase text-coffee-600">{{ __('seduh.enums.fulfillment_method.delivery') }}</p>
                            <p class="font-semibold text-coffee-950">{{ $selectedOrder->shipment->recipient_name }} ({{ $selectedOrder->shipment->recipient_phone }})</p>
                            <p class="text-coffee-600">{{ $selectedOrder->shipment->full_address }}</p>
                            <p class="font-mono text-coffee-800">
                                {{ $selectedOrder->shipment->courier }} {{ $selectedOrder->shipment->service ? '('.$selectedOrder->shipment->service.')' : '' }}
                                &middot; Resi: {{ $selectedOrder->shipment->tracking_number ?: __('seduh.orders.pending_dispatch') }}
                            </p>
                        </div>
                    @endif

                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-coffee-600">{{ __('seduh.orders.ordered_items') }}</p>
                        <div class="divide-y divide-coffee-200/70 rounded-2xl border border-coffee-200 bg-white">
                            @foreach ($selectedOrder->items as $item)
                                <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                                    <div>
                                        <p class="font-bold text-coffee-950">{{ $item->product_name }}</p>
                                        <p class="text-coffee-600">
                                            {{ $item->variant_label }} &times; {{ $item->quantity }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-3">
                                        <span class="font-bold text-coffee-950">Rp {{ number_format($item->line_total, 0, ',', '.') }}</span>

                                        @if ($selectedOrder->status->value === 'finished')
                                            @if ($item->review)
                                                <span class="px-2.5 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-[11px] font-bold">
                                                    {{ __('seduh.orders.reviewed', ['rating' => $item->review->rating]) }}
                                                </span>
                                            @else
                                                <button type="button"
                                                        wire:click="openReviewModal({{ $item->id }})"
                                                        class="px-3 py-1 rounded-lg bg-seaweed-600 text-cream-50 text-[11px] font-bold hover:bg-seaweed-700 transition">
                                                    {{ __('seduh.orders.write_review') }}
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="pt-1 text-xs space-y-1 text-right">
                            <p class="text-coffee-600">{{ __('seduh.cart.subtotal') }}: Rp {{ number_format($selectedOrder->subtotal, 0, ',', '.') }}</p>
                            @if ($selectedOrder->discount_total > 0)
                                <p class="text-seaweed-700">{{ __('seduh.orders.discount') }}: -Rp {{ number_format($selectedOrder->discount_total, 0, ',', '.') }}</p>
                            @endif
                            @if ($selectedOrder->shipment && $selectedOrder->shipment->shipping_cost > 0)
                                <p class="text-coffee-600">{{ __('seduh.checkout.shipping') }}: Rp {{ number_format($selectedOrder->shipment->shipping_cost, 0, ',', '.') }}</p>
                            @endif
                            <p class="text-sm font-bold text-coffee-950">{{ __('seduh.checkout.grand_total') }}: Rp {{ number_format($selectedOrder->grand_total, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    @if ($selectedOrder->status->value === 'pending_payment')
                        <div class="pt-3 border-t border-coffee-200 flex items-center justify-between gap-3">
                            <p class="text-xs text-coffee-600">{{ __('seduh.orders.changed_mind') }}</p>
                            <button type="button"
                                    wire:click="cancelUnpaidOrder({{ $selectedOrder->id }})"
                                    wire:confirm="{{ __('seduh.orders.cancel_confirm', ['number' => $selectedOrder->order_number]) }}"
                                    class="px-4 py-2 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                                {{ __('seduh.orders.cancel_order') }}
                            </button>
                        </div>
                    @endif

                    <div class="pt-4 border-t border-coffee-200 space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-coffee-600">{{ __('seduh.orders.tracking_timeline') }}</p>
                        <div class="space-y-2 text-xs">
                            @forelse ($selectedOrder->statusHistories as $history)
                                <div class="rounded-xl bg-cream-100 border border-coffee-200/80 px-3.5 py-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-coffee-950">
                                            {{ $history->from_status?->label() ?? __('seduh.orders.order_created') }} &rarr; {{ $history->to_status->label() }}
                                        </span>
                                        <span class="text-coffee-500">{{ $history->created_at?->format('d M, H:i') }}</span>
                                    </div>
                                    @if ($historyNote = $history->displayNote())
                                        <p class="text-coffee-600 mt-0.5">{{ $historyNote }}</p>
                                    @endif
                                </div>
                            @empty
                                <p class="text-coffee-500">{{ __('seduh.orders.timeline_empty') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @if ($showReviewModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/60 backdrop-blur-sm p-4">
            <div class="w-full max-w-md rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden">
                <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <h3 class="font-serif text-2xl font-bold">{{ __('seduh.orders.review_modal_title') }}</h3>
                    <button type="button" wire:click="closeReviewModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        {{ __('seduh.catalogue.close') }}
                    </button>
                </div>

                <form wire:submit="submitReview" class="p-6 space-y-4">
                    <p class="text-xs font-semibold text-coffee-700">{{ $reviewItemLabel }}</p>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('seduh.orders.rating_label') }}</label>
                        <select wire:model="reviewRating"
                                class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                            <option value="5">{{ __('seduh.orders.rating_5') }}</option>
                            <option value="4">{{ __('seduh.orders.rating_4') }}</option>
                            <option value="3">{{ __('seduh.orders.rating_3') }}</option>
                            <option value="2">{{ __('seduh.orders.rating_2') }}</option>
                            <option value="1">{{ __('seduh.orders.rating_1') }}</option>
                        </select>
                        @error('reviewRating') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('seduh.orders.your_review_label') }}</label>
                        <textarea rows="3"
                                  wire:model="reviewComment"
                                  class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                        @error('reviewComment') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-4 border-t border-coffee-200 flex justify-end gap-3">
                        <button type="button"
                                wire:click="closeReviewModal"
                                class="px-4 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                            {{ __('seduh.orders.cancel') }}
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ __('seduh.orders.submit_review') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div x-show="snapModalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/65 backdrop-blur-sm p-3 sm:p-6">
        <div class="w-full max-w-2xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden flex flex-col">
            <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-seaweed-200">{{ __('seduh.orders.snap_eyebrow') }}</p>
                    <h3 class="font-serif text-2xl font-bold">{{ __('seduh.orders.snap_title') }}</h3>
                </div>
                <div class="flex items-center gap-4">
                    <template x-if="snapRedirectUrl">
                        <a :href="snapRedirectUrl"
                           target="_blank"
                           rel="noopener"
                           class="text-xs font-bold text-seaweed-200 hover:text-cream-50 underline">
                            {{ __('seduh.orders.open_full_page') }}
                        </a>
                    </template>
                    <button type="button"
                            @click="closeSnapModal(true)"
                            class="text-xs font-bold text-cream-200 hover:text-cream-50">
                        {{ __('seduh.catalogue.close') }}
                    </button>
                </div>
            </div>

            <div role="note" class="px-6 py-2.5 bg-amber-50 border-b border-amber-200 text-xs font-medium text-amber-950 text-center leading-snug">
                {{ __('seduh.academic_notice.payment_modal_text') }}
            </div>

            <div wire:ignore>
                <div id="seduh-snap-embed" class="w-full h-[76vh] min-h-[640px] max-h-[820px] bg-white"></div>
            </div>
        </div>
    </div>
</div>
