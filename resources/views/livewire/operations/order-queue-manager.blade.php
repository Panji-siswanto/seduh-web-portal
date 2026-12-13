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
                    wire:click="exportCsv"
                    class="px-4 py-2.5 rounded-xl border border-coffee-300 bg-cream-50 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                Export CSV
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="{{ $selectedOrder ? 'lg:col-span-7' : 'lg:col-span-12' }} space-y-4">
            <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
                <div class="max-h-[420px] overflow-y-auto overflow-x-auto">
                    <table class="min-w-full divide-y divide-coffee-200 text-sm">
                        <thead class="sticky top-0 z-10 bg-cream-200 text-left text-xs font-bold uppercase tracking-wider text-coffee-700 shadow-sm">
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

            <div class="flex items-center justify-end">
                <button type="button"
                        wire:click="openPickupModal"
                        class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider shadow-sm hover:bg-seaweed-700 transition">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 3h2m4 0h-2m0-3v6"/>
                    </svg>
                    <span>Verify Pickup QR</span>
                </button>
            </div>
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
                                           class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase tracking-wider hover:bg-emerald-200 transition">
                                            <svg class="w-3.5 h-3.5 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.031-1.313-5.016-4.359-5.172-4.563-.156-.203-1.234-1.641-1.234-3.125 0-1.484.781-2.219 1.063-2.516.281-.297.609-.375.813-.375.203 0 .406 0 .578.016.188.016.438-.078.688.531.25.609.859 2.094.938 2.25.078.156.125.344.031.547-.094.203-.141.328-.297.5-.156.172-.313.391-.453.531-.156.156-.313.328-.141.641.172.313.781 1.297 1.672 2.094 1.156 1.031 2.125 1.344 2.438 1.5.313.156.484.125.672-.078.188-.203.766-.891.969-1.203.203-.313.406-.25.688-.156.281.094 1.797.844 2.109 1 .313.156.516.234.594.359.078.125.078.734-.172 1.438z"/>
                                            </svg>
                                            <span>WhatsApp</span>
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
        <div x-data="{
                scanning: false,
                starting: false,
                scannerError: '',
                scannerInstance: null,
                async ensureLibrary() {
                    if (window.Html5Qrcode) return true;
                    await new Promise((resolve, reject) => {
                        const s = document.createElement('script');
                        s.src = 'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js';
                        s.onload = resolve;
                        s.onerror = () => reject(new Error('Could not load QR scanner library.'));
                        document.head.appendChild(s);
                    });
                    return Boolean(window.Html5Qrcode);
                },
                async toggleCamera() {
                    if (this.starting) return;
                    if (this.scanning) {
                        await this.stopCamera();
                        return;
                    }

                    this.starting = true;
                    this.scannerError = '';

                    try {
                        await this.ensureLibrary();
                        const cameras = await window.Html5Qrcode.getCameras();

                        if (!cameras || cameras.length === 0) {
                            throw new Error('No camera detected on this device. Use Scan Image or enter the code manually.');
                        }

                        const preferred = cameras.find((c) => /back|rear|environment/i.test(c.label || '')) || cameras[0];

                        this.scanning = true;
                        await this.$nextTick();

                        this.scannerInstance = new window.Html5Qrcode('seduh-qr-reader');
                        await this.scannerInstance.start(
                            preferred.id,
                            { fps: 10, qrbox: { width: 220, height: 220 } },
                            async (decodedText) => {
                                await this.stopCamera();
                                await $wire.set('pickupLookupCode', decodedText);
                                await $wire.lookupPickupOrder();
                            },
                            () => {}
                        );
                    } catch (err) {
                        await this.stopCamera();
                        const name = (err && err.name) ? String(err.name) : '';
                        const raw = (err && err.message) ? String(err.message) : String(err || '');

                        if (name === 'NotAllowedError' || name === 'PermissionDeniedError' || /permission|denied|notallowed/i.test(raw)) {
                            this.scannerError = 'Camera access was blocked or dismissed. Click the camera/site-settings icon in your browser address bar to Allow camera access, then press Scan Camera again — or use Scan Image.';
                        } else {
                            this.scannerError = raw || 'Unable to start camera. Check browser permissions or use Scan Image / manual code entry.';
                        }
                    } finally {
                        this.starting = false;
                    }
                },
                async scanImageFile(event) {
                    const file = event.target?.files?.[0];
                    if (!file) return;

                    this.scannerError = '';
                    await this.stopCamera();

                    try {
                        await this.ensureLibrary();
                        const fileScanner = new window.Html5Qrcode('seduh-qr-file-tmp');
                        const decodedText = await fileScanner.scanFile(file, false);
                        try { fileScanner.clear(); } catch (e) {}

                        await $wire.set('pickupLookupCode', decodedText);
                        await $wire.lookupPickupOrder();
                    } catch (err) {
                        this.scannerError = 'Could not read a valid QR code from that image. Try a clearer crop or enter the SDH code manually.';
                    } finally {
                        if (event.target) event.target.value = '';
                    }
                },
                async stopCamera() {
                    if (this.scannerInstance) {
                        try {
                            const state = typeof this.scannerInstance.getState === 'function'
                                ? this.scannerInstance.getState()
                                : null;
                            if (this.scannerInstance.isScanning || state === 2) {
                                await this.scannerInstance.stop();
                            }
                        } catch (e) {}
                        try {
                            this.scannerInstance.clear();
                        } catch (e) {}
                        this.scannerInstance = null;
                    }
                    const container = document.getElementById('seduh-qr-reader');
                    if (container) container.innerHTML = '';
                    this.scanning = false;
                }
             }"
             x-on:keydown.escape.window="stopCamera()"
             class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/60 backdrop-blur-sm p-4">
            <div class="w-full max-w-lg rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between shrink-0">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-seaweed-200">Booth Handover Check</p>
                        <h3 class="font-serif text-2xl font-bold">Verify Pickup Order / QR</h3>
                    </div>
                    <button type="button" @click="stopCamera()" wire:click="closePickupModal" class="text-xs font-bold text-cream-200 hover:text-cream-50">
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-4 text-sm overflow-y-auto">
                    <form wire:submit="lookupPickupOrder" class="flex flex-wrap gap-2">
                        <input type="text"
                               wire:model="pickupLookupCode"
                               placeholder="Scan QR or enter code (e.g., SDH-20261213-ABCD)"
                               class="flex-1 min-w-[200px] rounded-xl border-coffee-300 bg-white font-mono text-sm uppercase text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        <button type="submit"
                                class="px-4 py-2.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition shrink-0">
                            Look Up
                        </button>
                        <button type="button"
                                @click="toggleCamera()"
                                :disabled="starting"
                                class="px-3.5 py-2.5 rounded-xl border text-xs font-bold uppercase tracking-wider transition shrink-0 disabled:opacity-60"
                                :class="scanning ? 'bg-red-50 border-red-300 text-red-700 hover:bg-red-100' : 'bg-seaweed-50 border-seaweed-300 text-seaweed-800 hover:bg-seaweed-100'">
                            <span x-text="starting ? 'Starting...' : (scanning ? 'Stop Camera' : 'Scan Camera')"></span>
                        </button>
                        <label class="px-3.5 py-2.5 rounded-xl border border-coffee-300 bg-white text-coffee-800 hover:bg-cream-100 text-xs font-bold uppercase tracking-wider transition shrink-0 cursor-pointer">
                            <span>Scan Image</span>
                            <input type="file" accept="image/*" @change="scanImageFile($event)" class="hidden" />
                        </label>
                    </form>

                    <div id="seduh-qr-file-tmp" wire:ignore class="hidden"></div>

                    <div x-show="scanning" x-cloak class="rounded-2xl border border-seaweed-300 bg-coffee-950 p-3 space-y-2">
                        <div id="seduh-qr-reader" wire:ignore class="w-full overflow-hidden rounded-xl"></div>
                        <p class="text-[11px] text-center text-seaweed-200">Point webcam or phone camera at the customer's Pickup QR code...</p>
                    </div>

                    <template x-if="scannerError">
                        <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-900" x-text="scannerError"></div>
                    </template>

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