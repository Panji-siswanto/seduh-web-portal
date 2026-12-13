<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-100 border border-seaweed-200 px-4 py-3 text-sm font-medium text-seaweed-900">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-sm font-medium text-red-800">
            {{ $errorMessage }}
        </div>
    @endif

    <div class="flex flex-col lg:flex-row lg:items-center gap-3">
        <div class="flex flex-col md:flex-row gap-3 flex-1">
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search by order number, customer name, or email..."
                   class="flex-1 rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />

            <select wire:model.live="statusFilter"
                    class="rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                <option value="all">All Statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>

            <select wire:model.live="methodFilter"
                    class="rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                <option value="all">All Fulfillment</option>
                @foreach ($methods as $method)
                    <option value="{{ $method->value }}">{{ $method->label() }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button"
                    wire:click="openPickupModal"
                    class="px-4 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                Verify Pickup QR
            </button>
            <button type="button"
                    wire:click="exportCsv"
                    class="px-4 py-2.5 rounded-xl border border-coffee-300 bg-cream-50 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                Export CSV
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="{{ $selectedOrder ? 'lg:col-span-7' : 'lg:col-span-12' }} rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-coffee-200 text-sm">
                    <thead class="bg-cream-200/70 text-left text-xs font-bold uppercase tracking-wider text-coffee-700">
                        <tr>
                            <th class="px-5 py-3.5">Order</th>
                            <th class="px-4 py-3.5">Customer</th>
                            <th class="px-4 py-3.5">Fulfillment</th>
                            <th class="px-4 py-3.5 text-right">Total</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-coffee-200/70">
                        @forelse ($orders as $order)
                            @php
                                $badgeClass = match ($order->status->value) {
                                    'finished' => 'bg-seaweed-100 text-seaweed-800',
                                    'paid', 'processing', 'ready_for_pickup', 'shipped' => 'bg-amber-100 text-amber-900',
                                    'cancelled', 'expired' => 'bg-red-100 text-red-800',
                                    default => 'bg-coffee-200 text-coffee-800',
                                };
                            @endphp
                            <tr class="hover:bg-cream-100/70 transition {{ $selectedOrderId === $order->id ? 'bg-seaweed-50/70' : '' }}">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <p class="font-mono font-bold text-coffee-950">{{ $order->order_number }}</p>
                                    <p class="text-xs text-coffee-500">{{ $order->placed_at?->format('d M Y, H:i') }}</p>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-semibold text-coffee-950">{{ $order->user?->name ?? 'Guest' }}</p>
                                    <p class="text-xs text-coffee-600">{{ $order->items_count }} item(s)</p>
                                </td>
                                <td class="px-4 py-4 text-xs text-coffee-700">
                                    <p class="font-semibold text-coffee-900">{{ $order->fulfillment_method->label() }}</p>
                                    @if ($order->pickupPoint)
                                        <p class="text-coffee-600">{{ $order->pickupPoint->name }}</p>
                                    @elseif ($order->shipment)
                                        <p class="font-mono text-coffee-600">{{ $order->shipment->courier }} {{ $order->shipment->tracking_number ?: '(no resi)' }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-right font-bold text-coffee-950 whitespace-nowrap">
                                    Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-4 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $badgeClass }}">
                                        {{ $order->status->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <button type="button"
                                            wire:click="selectOrder({{ $order->id }})"
                                            class="px-3 py-1.5 rounded-lg bg-coffee-900 text-cream-50 text-xs font-semibold hover:bg-coffee-800 transition">
                                        Manage
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-coffee-600">
                                    No orders matched your current filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>

        @if ($selectedOrder)
            <div class="lg:col-span-5 rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-seaweed-200">{{ $selectedOrder->fulfillment_method->label() }}</p>
                        <h3 class="font-serif text-2xl font-bold">{{ $selectedOrder->order_number }}</h3>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('orders.invoice', $selectedOrder->order_number) }}"
                           class="px-3 py-1.5 rounded-lg bg-seaweed-600 text-cream-50 text-[11px] font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            Invoice PDF
                        </a>
                        <button type="button" wire:click="closeDetail" class="text-xs font-bold text-cream-200 hover:text-cream-50">
                            Close
                        </button>
                    </div>
                </div>

                <div class="p-6 space-y-5 text-sm">
                    <div class="grid grid-cols-2 gap-3 text-xs bg-cream-100 rounded-2xl p-4 border border-coffee-200">
                        @php
                            $customerPhone = $selectedOrder->user?->contactPhone() ?: $selectedOrder->shipment?->recipient_phone;
                            $customerWhatsapp = \App\Models\UserInfo::formatWhatsappUrl($customerPhone);
                        @endphp
                        <div>
                            <p class="text-coffee-500 uppercase font-bold">Customer</p>
                            <p class="font-semibold text-coffee-950 mt-0.5">{{ $selectedOrder->user?->name }}</p>
                            <p class="text-coffee-600">{{ $selectedOrder->user?->email }}</p>
                            @if ($customerPhone)
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-coffee-700">{{ $customerPhone }}</span>
                                    @if ($customerWhatsapp)
                                        <a href="{{ $customerWhatsapp }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="px-2 py-0.5 rounded-full bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase tracking-wider hover:bg-seaweed-200 transition">
                                            WhatsApp &nearr;
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div>
                            <p class="text-coffee-500 uppercase font-bold">Current Status</p>
                            <p class="font-bold text-seaweed-700 mt-0.5">{{ $selectedOrder->status->label() }}</p>
                            @if ($selectedOrder->expires_at && $selectedOrder->status->value === 'pending_payment')
                                <p class="text-coffee-600">Hold until {{ $selectedOrder->expires_at->format('H:i') }}</p>
                            @endif
                        </div>
                    </div>

                    @if ($selectedOrder->latestPayment)
                        <div class="text-xs rounded-2xl bg-cream-100 border border-coffee-200 p-3.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-bold uppercase text-coffee-600">Midtrans Payment</p>
                                <p class="font-semibold text-coffee-950 mt-0.5">
                                    {{ $selectedOrder->latestPayment->paymentTypeLabel() }}
                                    &middot;
                                    <span class="font-mono">{{ $selectedOrder->latestPayment->midtrans_order_id }}</span>
                                </p>
                                @if ($selectedOrder->latestPayment->paid_at)
                                    <p class="text-coffee-600">Paid {{ $selectedOrder->latestPayment->paid_at->format('d M Y, H:i') }}</p>
                                @endif
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase {{ $selectedOrder->latestPayment->transaction_status->isPaid($selectedOrder->latestPayment->fraud_status) ? 'bg-seaweed-100 text-seaweed-800' : 'bg-amber-100 text-amber-900' }}">
                                {{ $selectedOrder->latestPayment->transaction_status->label() }}
                            </span>
                        </div>
                    @endif

                    @if ($selectedOrder->pickupPoint)
                        <div class="text-xs rounded-2xl bg-cream-100 border border-coffee-200 p-3.5">
                            <p class="font-bold uppercase text-coffee-600">Campus Pick-Up Booth</p>
                            <p class="font-semibold text-coffee-950 mt-0.5">{{ $selectedOrder->pickupPoint->name }}</p>
                            @if ($selectedOrder->pickupPoint->location_detail)
                                <p class="text-coffee-600">{{ $selectedOrder->pickupPoint->location_detail }}</p>
                            @endif
                            @if ($selectedOrder->pickup_scheduled_at)
                                <p class="text-seaweed-800 font-semibold mt-1">
                                    Scheduled Pickup: {{ $selectedOrder->pickup_scheduled_at->format('d M Y, H:i') }}
                                </p>
                            @endif
                        </div>
                    @elseif ($selectedOrder->shipment)
                        <div class="text-xs rounded-2xl bg-cream-100 border border-coffee-200 p-3.5">
                            <p class="font-bold uppercase text-coffee-600">Courier Shipment</p>
                            <p class="font-semibold text-coffee-950 mt-0.5">{{ $selectedOrder->shipment->recipient_name }} ({{ $selectedOrder->shipment->recipient_phone }})</p>
                            <p class="text-coffee-600 mt-0.5">{{ $selectedOrder->shipment->full_address }}</p>
                            <p class="font-mono text-coffee-800 mt-1">{{ $selectedOrder->shipment->courier }} &middot; Resi: {{ $selectedOrder->shipment->tracking_number ?: 'Pending' }}</p>
                        </div>
                    @endif

                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-coffee-600">Order Items</p>
                        <div class="divide-y divide-coffee-200/70 rounded-2xl border border-coffee-200 bg-white">
                            @foreach ($selectedOrder->items as $item)
                                <div class="px-4 py-3 flex items-center justify-between gap-3 text-xs">
                                    <div>
                                        <p class="font-bold text-coffee-950">{{ $item->product_name }}</p>
                                        <p class="text-coffee-600"><span class="font-mono">{{ $item->sku }}</span> &middot; {{ $item->variant_label }} &times; {{ $item->quantity }}</p>
                                    </div>
                                    <p class="font-bold text-coffee-950 whitespace-nowrap">Rp {{ number_format($item->line_total, 0, ',', '.') }}</p>
                                </div>
                            @endforeach
                        </div>
                        <div class="pt-1 text-xs space-y-1 text-right">
                            <p class="text-coffee-600">Subtotal: Rp {{ number_format($selectedOrder->subtotal, 0, ',', '.') }}</p>
                            @if ($selectedOrder->discount_total > 0)
                                <p class="text-seaweed-700">Discount: -Rp {{ number_format($selectedOrder->discount_total, 0, ',', '.') }}</p>
                            @endif
                            <p class="text-sm font-bold text-coffee-950">Grand Total: Rp {{ number_format($selectedOrder->grand_total, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-coffee-200 space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-coffee-600">Update Fulfillment Status</p>
                        @if (count($allowedTransitions) > 0)
                            <form wire:submit="transitionOrder" class="space-y-3">
                                <div>
                                    <select wire:model="targetStatus"
                                            class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                                        @foreach ($allowedTransitions as $next)
                                            <option value="{{ $next->value }}">{{ $next->label() }}</option>
                                        @endforeach
                                    </select>
                                    @error('targetStatus') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <input type="text"
                                           wire:model="transitionNote"
                                           placeholder="Optional status note for audit log..."
                                           class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                                    @error('transitionNote') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <button type="submit"
                                        class="w-full px-4 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                    Apply Status Transition
                                </button>
                            </form>
                        @else
                            <p class="text-xs text-coffee-600 italic">
                                This order is in a terminal state ({{ $selectedOrder->status->label() }}) and can no longer be transitioned.
                            </p>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-coffee-200 space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-coffee-600">Status Timeline</p>
                        <div class="space-y-2 text-xs">
                            @forelse ($selectedOrder->statusHistories as $history)
                                <div class="rounded-xl bg-cream-100 border border-coffee-200/80 px-3.5 py-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-coffee-950">
                                            {{ $history->from_status?->label() ?? 'Created' }} &rarr; {{ $history->to_status->label() }}
                                        </span>
                                        <span class="text-coffee-500">{{ $history->created_at?->format('d M, H:i') }}</span>
                                    </div>
                                    <p class="text-coffee-600 mt-0.5">
                                        By {{ $history->changer?->name ?? 'System' }}
                                        @if ($history->note) &middot; {{ $history->note }} @endif
                                    </p>
                                </div>
                            @empty
                                <p class="text-coffee-500">No status transitions logged yet.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @if ($showPickupModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/60 backdrop-blur-sm p-4">
            <div class="w-full max-w-lg rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden">
                <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-seaweed-200">Booth Handover Check</p>
                        <h3 class="font-serif text-2xl font-bold">Verify Pickup Order / QR</h3>
                    </div>
                    <button type="button" wire:click="closePickupModal" class="text-xs font-bold text-cream-200 hover:text-cream-50">
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-4 text-sm">
                    <form wire:submit="lookupPickupOrder" class="flex flex-col sm:flex-row gap-2">
                        <input type="text"
                               wire:model="pickupLookupCode"
                               placeholder="Scan QR or enter code (e.g., SDH-20261213-ABCD)"
                               class="flex-1 rounded-xl border-coffee-300 bg-white font-mono text-sm uppercase text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition shrink-0">
                            Look Up
                        </button>
                    </form>

                    @if ($pickupLookupError)
                        <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-semibold text-red-800">
                            {{ $pickupLookupError }}
                        </div>
                    @endif

                    @if ($verifiedOrder)
                        <div class="rounded-2xl border border-coffee-200 bg-white p-4 space-y-3 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-mono font-bold text-sm text-coffee-950">{{ $verifiedOrder->order_number }}</p>
                                    <p class="text-coffee-600">
                                        {{ $verifiedOrder->user?->name ?? 'Customer' }}
                                        &middot; {{ $verifiedOrder->fulfillment_method->label() }}
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full font-bold {{ $verifiedOrder->status->value === 'ready_for_pickup' ? 'bg-seaweed-100 text-seaweed-800' : 'bg-amber-100 text-amber-900' }}">
                                    {{ $verifiedOrder->status->label() }}
                                </span>
                            </div>

                            @if ($verifiedOrder->pickupPoint)
                                <div class="rounded-xl bg-cream-100 border border-coffee-200 px-3 py-2">
                                    <p class="font-semibold text-coffee-950">{{ $verifiedOrder->pickupPoint->name }}</p>
                                    @if ($verifiedOrder->pickup_scheduled_at)
                                        <p class="text-seaweed-800 font-semibold mt-0.5">
                                            Scheduled Pickup: {{ $verifiedOrder->pickup_scheduled_at->format('d M Y, H:i') }}
                                        </p>
                                    @endif
                                </div>
                            @endif

                            <div class="divide-y divide-coffee-100">
                                @foreach ($verifiedOrder->items as $item)
                                    <div class="py-1.5 flex justify-between gap-2">
                                        <span>{{ $item->product_name }} ({{ $item->variant_label }}) &times; {{ $item->quantity }}</span>
                                        <span class="font-bold">Rp {{ number_format($item->line_total, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="pt-2 border-t border-coffee-200 flex items-center justify-between font-bold text-coffee-950">
                                <span>
                                    Payment:
                                    {{ $verifiedOrder->latestPayment?->paymentTypeLabel() ?? 'Manual / Pending' }}
                                    @if ($verifiedOrder->latestPayment)
                                        ({{ $verifiedOrder->latestPayment->transaction_status->label() }})
                                    @endif
                                </span>
                                <span>Rp {{ number_format($verifiedOrder->grand_total, 0, ',', '.') }}</span>
                            </div>

                            <div class="pt-2 flex flex-wrap justify-end gap-2">
                                @if ($verifiedOrder->fulfillment_method === \App\Enums\FulfillmentMethod::Pickup && $verifiedOrder->status === \App\Enums\OrderStatus::ReadyForPickup)
                                    <button type="button"
                                            wire:click="completeVerifiedPickup"
                                            class="px-4 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                        Confirm Handover &amp; Mark Finished
                                    </button>
                                @else
                                    <button type="button"
                                            wire:click="openVerifiedInQueue"
                                            class="px-4 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                                        Open in Order Queue
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>