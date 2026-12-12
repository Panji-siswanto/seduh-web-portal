<div class="space-y-6">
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
                <option value="all">All Order Statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>

            <a href="{{ route('catalogue') }}"
               class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                + New Order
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
                            {{ $order->items_count }} item(s)
                        </p>
                        @if ($order->status->value === 'pending_payment' && $order->expires_at)
                            <p class="text-[11px] font-semibold text-amber-800">
                                Stock reserved until {{ $order->expires_at->format('d M Y, H:i') }}
                            </p>
                        @endif
                    </div>

                    <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0">
                        <span class="font-bold text-coffee-950">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</span>
                        <button type="button"
                                wire:click="selectOrder({{ $order->id }})"
                                class="px-4 py-2 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                            Track
                        </button>
                    </div>
                </div>
            @empty
                <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-12 text-center text-coffee-600 shadow-sm">
                    {{ $statusFilter === 'all' ? 'You have not placed any Seduh orders yet.' : 'No orders found in this stage.' }}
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
                    <button type="button" wire:click="closeDetail" class="text-xs font-bold text-cream-200 hover:text-cream-50">
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-5 text-sm">
                    @if ($selectedOrder->pickupPoint)
                        <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 text-xs">
                            <p class="font-bold uppercase text-coffee-600">Campus Pick-Up Booth</p>
                            <p class="font-semibold text-coffee-950 mt-0.5">{{ $selectedOrder->pickupPoint->name }}</p>
                            @if ($selectedOrder->pickupPoint->location_detail)
                                <p class="text-coffee-600">{{ $selectedOrder->pickupPoint->location_detail }}</p>
                            @endif
                        </div>
                    @elseif ($selectedOrder->shipment)
                        <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 text-xs space-y-1">
                            <p class="font-bold uppercase text-coffee-600">Courier Delivery</p>
                            <p class="font-semibold text-coffee-950">{{ $selectedOrder->shipment->recipient_name }} ({{ $selectedOrder->shipment->recipient_phone }})</p>
                            <p class="text-coffee-600">{{ $selectedOrder->shipment->full_address }}</p>
                            <p class="font-mono text-coffee-800">
                                {{ $selectedOrder->shipment->courier }} {{ $selectedOrder->shipment->service ? '('.$selectedOrder->shipment->service.')' : '' }}
                                &middot; Resi: {{ $selectedOrder->shipment->tracking_number ?: 'Pending dispatch' }}
                            </p>
                        </div>
                    @endif

                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-coffee-600">Ordered Items</p>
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
                                                    Reviewed ({{ $item->review->rating }}/5)
                                                </span>
                                            @else
                                                <button type="button"
                                                        wire:click="openReviewModal({{ $item->id }})"
                                                        class="px-3 py-1 rounded-lg bg-seaweed-600 text-cream-50 text-[11px] font-bold hover:bg-seaweed-700 transition">
                                                    Write Review
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="pt-1 text-xs space-y-1 text-right">
                            <p class="text-coffee-600">Subtotal: Rp {{ number_format($selectedOrder->subtotal, 0, ',', '.') }}</p>
                            @if ($selectedOrder->discount_total > 0)
                                <p class="text-seaweed-700">Discount: -Rp {{ number_format($selectedOrder->discount_total, 0, ',', '.') }}</p>
                            @endif
                            @if ($selectedOrder->shipment && $selectedOrder->shipment->shipping_cost > 0)
                                <p class="text-coffee-600">Shipping: Rp {{ number_format($selectedOrder->shipment->shipping_cost, 0, ',', '.') }}</p>
                            @endif
                            <p class="text-sm font-bold text-coffee-950">Grand Total: Rp {{ number_format($selectedOrder->grand_total, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    @if ($selectedOrder->status->value === 'pending_payment')
                        <div class="pt-3 border-t border-coffee-200 flex items-center justify-between gap-3">
                            <p class="text-xs text-coffee-600">Changed your mind before paying?</p>
                            <button type="button"
                                    wire:click="cancelUnpaidOrder({{ $selectedOrder->id }})"
                                    wire:confirm="Cancel order {{ $selectedOrder->order_number }}?"
                                    class="px-4 py-2 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                                Cancel Order
                            </button>
                        </div>
                    @endif

                    <div class="pt-4 border-t border-coffee-200 space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-coffee-600">Tracking Timeline</p>
                        <div class="space-y-2 text-xs">
                            @forelse ($selectedOrder->statusHistories as $history)
                                <div class="rounded-xl bg-cream-100 border border-coffee-200/80 px-3.5 py-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-coffee-950">
                                            {{ $history->from_status?->label() ?? 'Order Created' }} &rarr; {{ $history->to_status->label() }}
                                        </span>
                                        <span class="text-coffee-500">{{ $history->created_at?->format('d M, H:i') }}</span>
                                    </div>
                                    @if ($history->note)
                                        <p class="text-coffee-600 mt-0.5">{{ $history->note }}</p>
                                    @endif
                                </div>
                            @empty
                                <p class="text-coffee-500">Order placed — waiting for next update.</p>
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
                    <h3 class="font-serif text-2xl font-bold">Write Verified Review</h3>
                    <button type="button" wire:click="closeReviewModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <form wire:submit="submitReview" class="p-6 space-y-4">
                    <p class="text-xs font-semibold text-coffee-700">{{ $reviewItemLabel }}</p>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Rating (1-5) *</label>
                        <select wire:model="reviewRating"
                                class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Great</option>
                            <option value="3">3 - Good</option>
                            <option value="2">2 - Fair</option>
                            <option value="1">1 - Needs Improvement</option>
                        </select>
                        @error('reviewRating') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Your Review *</label>
                        <textarea rows="3"
                                  wire:model="reviewComment"
                                  placeholder="Share how the edible seaweed pouch dissolved and tasted..."
                                  class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                        @error('reviewComment') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-4 border-t border-coffee-200 flex justify-end gap-3">
                        <button type="button"
                                wire:click="closeReviewModal"
                                class="px-4 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            Submit Review
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>