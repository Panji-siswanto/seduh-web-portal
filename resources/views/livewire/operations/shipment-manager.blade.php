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

    <div class="flex flex-col sm:flex-row gap-3 sm:max-w-2xl">
        <input type="text"
               wire:model.live.debounce.300ms="search"
               placeholder="Search by order number, resi, courier, or recipient..."
               class="flex-1 rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />

        <select wire:model.live="stageFilter"
                class="rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
            <option value="all">All Stages</option>
            <option value="awaiting">Awaiting Dispatch</option>
            <option value="in_transit">In Transit</option>
            <option value="delivered">Delivered</option>
        </select>
    </div>

    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-left text-xs font-bold uppercase tracking-wider text-coffee-700">
                    <tr>
                        <th class="px-5 py-3.5">Order &amp; Recipient</th>
                        <th class="px-4 py-3.5">Courier &amp; Resi</th>
                        <th class="px-4 py-3.5 text-right">Shipping Cost</th>
                        <th class="px-4 py-3.5 text-center">Stage</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($shipments as $shipment)
                        @php
                            $stageLabel = $shipment->delivered_at ? 'Delivered' : ($shipment->shipped_at ? 'In Transit' : 'Awaiting Dispatch');
                            $stageClass = $shipment->delivered_at
                                ? 'bg-seaweed-100 text-seaweed-800'
                                : ($shipment->shipped_at ? 'bg-amber-100 text-amber-900' : 'bg-coffee-200 text-coffee-800');
                        @endphp
                        <tr class="hover:bg-cream-100/70 transition align-top">
                            <td class="px-5 py-4">
                                <p class="font-mono font-bold text-coffee-950">{{ $shipment->order?->order_number ?? '#'.$shipment->order_id }}</p>
                                <p class="text-xs font-semibold text-coffee-900 mt-0.5">{{ $shipment->recipient_name }} ({{ $shipment->recipient_phone }})</p>
                                <p class="text-xs text-coffee-600 mt-0.5 max-w-xs line-clamp-2">{{ $shipment->full_address }}</p>
                            </td>
                            <td class="px-4 py-4 text-xs">
                                <p class="font-bold text-coffee-950">{{ $shipment->courier }} @if ($shipment->service) ({{ $shipment->service }}) @endif</p>
                                <p class="font-mono text-coffee-700 mt-0.5">
                                    Resi: {{ $shipment->tracking_number ?: 'Not assigned' }}
                                </p>
                                @if ($shipment->shipped_at)
                                    <p class="text-coffee-500 mt-0.5">Shipped: {{ $shipment->shipped_at->format('d M Y, H:i') }}</p>
                                @endif
                                @if ($shipment->delivered_at)
                                    <p class="text-seaweed-700">Delivered: {{ $shipment->delivered_at->format('d M Y, H:i') }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-right font-semibold text-coffee-950 whitespace-nowrap">
                                Rp {{ number_format($shipment->shipping_cost, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $stageClass }}">
                                    {{ $stageLabel }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                                <button type="button"
                                        wire:click="openEditModal({{ $shipment->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-coffee-300 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                                    Edit Resi
                                </button>
                                @if (! $shipment->shipped_at)
                                    <button type="button"
                                            wire:click="markDispatched({{ $shipment->id }})"
                                            class="px-3 py-1.5 rounded-lg bg-coffee-900 text-cream-50 text-xs font-semibold hover:bg-coffee-800 transition">
                                        Dispatch
                                    </button>
                                @elseif (! $shipment->delivered_at)
                                    <button type="button"
                                            wire:click="markDelivered({{ $shipment->id }})"
                                            class="px-3 py-1.5 rounded-lg bg-seaweed-600 text-cream-50 text-xs font-semibold hover:bg-seaweed-700 transition">
                                        Mark Delivered
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-coffee-600">
                                No courier shipments found for your current filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($shipments->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $shipments->links() }}
            </div>
        @endif
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/60 backdrop-blur-sm p-4">
            <div class="w-full max-w-lg rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden">
                <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <h3 class="font-serif text-2xl font-bold">Update Shipment ({{ $editingOrderNumber }})</h3>
                    <button type="button" wire:click="closeModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <form wire:submit="saveShipment" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Courier *</label>
                            <input type="text"
                                   wire:model="courier"
                                   placeholder="e.g., JNE, J&T, GrabExpress"
                                   class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('courier') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Service</label>
                            <input type="text"
                                   wire:model="service"
                                   placeholder="e.g., REG, YES, Same Day"
                                   class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('service') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Tracking Number (Resi)</label>
                            <input type="text"
                                   wire:model="tracking_number"
                                   placeholder="e.g., JNE-20261207-8899"
                                   class="w-full rounded-xl border-coffee-300 bg-white font-mono text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('tracking_number') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Shipping Cost (Rp) *</label>
                            <input type="number"
                                   min="0"
                                   wire:model="shipping_cost"
                                   class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('shipping_cost') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="pt-4 border-t border-coffee-200 flex justify-end gap-3">
                        <button type="button"
                                wire:click="closeModal"
                                class="px-4 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            Save Shipment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
