<div class="space-y-6">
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

    @if ($items->isEmpty())
        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-12 text-center space-y-4 shadow-sm">
            <h2 class="font-serif text-3xl font-bold text-coffee-950">Nothing to Check Out Yet</h2>
            <p class="text-sm text-coffee-600">Add items from the Seduh catalogue before proceeding to checkout.</p>
            <div class="flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('cart') }}"
                   class="inline-flex px-6 py-3 rounded-xl border border-coffee-300 bg-white text-coffee-900 text-xs font-bold uppercase tracking-wider hover:bg-cream-100 transition">
                    &larr; Back to Cart
                </a>
                <a href="{{ route('catalogue') }}"
                   class="inline-flex px-6 py-3 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                    Browse Catalogue &rarr;
                </a>
            </div>
        </div>
    @else
        <form wire:submit="placeOrder" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-7 space-y-6">
                <section class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm space-y-4">
                    <h2 class="font-serif text-2xl font-bold text-coffee-950">1. Fulfillment Method</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="rounded-2xl border p-4 cursor-pointer transition {{ $fulfillment_method === 'pickup' ? 'border-seaweed-600 bg-seaweed-50' : 'border-coffee-200 bg-white' }}">
                            <div class="flex items-center gap-2.5">
                                <input type="radio" wire:model.live="fulfillment_method" value="pickup" class="text-seaweed-600 focus:ring-seaweed-500" />
                                <span class="font-bold text-sm text-coffee-950">Campus Pickup (Free)</span>
                            </div>
                            <p class="text-xs text-coffee-600 mt-1">Collect at BINUS Anggrek West Lobby booth.</p>
                        </label>

                        <label class="rounded-2xl border p-4 cursor-pointer transition {{ $fulfillment_method === 'delivery' ? 'border-seaweed-600 bg-seaweed-50' : 'border-coffee-200 bg-white' }}">
                            <div class="flex items-center gap-2.5">
                                <input type="radio" wire:model.live="fulfillment_method" value="delivery" class="text-seaweed-600 focus:ring-seaweed-500" />
                                <span class="font-bold text-sm text-coffee-950">Courier Delivery</span>
                            </div>
                            <p class="text-xs text-coffee-600 mt-1">Ship to any saved Indonesian address.</p>
                        </label>
                    </div>

                    @if ($fulfillment_method === 'pickup')
                        <div class="space-y-4 pt-2">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Campus Pick-Up Booth *</label>
                                <select wire:model="pickup_point_id"
                                        class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                                    <option value="">Select pickup booth...</option>
                                    @foreach ($pickupPoints as $booth)
                                        <option value="{{ $booth->id }}">{{ $booth->name }}</option>
                                    @endforeach
                                </select>
                                @error('pickup_point_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Preferred Pickup Date &amp; Time *</label>
                                <input type="datetime-local"
                                       wire:model="pickup_scheduled_at"
                                       required
                                       class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                                @error('pickup_scheduled_at') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @else
                        <div class="space-y-4 pt-2">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700">Saved Delivery Address *</label>
                                <a href="{{ route('addresses') }}" class="text-xs font-bold text-seaweed-700 hover:underline">Manage Addresses &rarr;</a>
                            </div>

                            @if ($addresses->isEmpty())
                                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900">
                                    You have no saved delivery addresses yet. Add one under <a href="{{ route('addresses') }}" class="font-bold underline">Saved Addresses</a> first.
                                </div>
                            @else
                                <div class="space-y-2">
                                    @foreach ($addresses as $address)
                                        <label class="block rounded-2xl border p-3.5 cursor-pointer text-xs {{ (string) $address->id === $address_id ? 'border-seaweed-600 bg-seaweed-50' : 'border-coffee-200 bg-white' }}">
                                            <div class="flex items-center gap-2">
                                                <input type="radio" wire:model="address_id" value="{{ $address->id }}" class="text-seaweed-600 focus:ring-seaweed-500" />
                                                <span class="font-bold text-coffee-950">{{ $address->label }}</span>
                                                <span class="text-coffee-600">({{ $address->recipient_name }} &middot; {{ $address->recipient_phone }})</span>
                                            </div>
                                            <p class="text-coffee-600 mt-1 pl-6">{{ $address->full_address }}</p>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                            @error('address_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Courier *</label>
                                    <select wire:model="courier"
                                            class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                                        <option value="JNE">JNE</option>
                                        <option value="J&T">J&amp;T Express</option>
                                        <option value="GrabExpress">GrabExpress</option>
                                    </select>
                                    @error('courier') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Service *</label>
                                    <select wire:model.live="service"
                                            class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                                        <option value="REG">Regular (Rp 12.000)</option>
                                        <option value="Same Day">Same Day (Rp 20.000)</option>
                                    </select>
                                    @error('service') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>
                    @endif
                </section>

                <section class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm space-y-4">
                    <h2 class="font-serif text-2xl font-bold text-coffee-950">2. Promo Voucher &amp; Notes</h2>

                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text"
                               wire:model="voucherCode"
                               placeholder="Enter promo code (e.g., SEDUH10)"
                               class="flex-1 rounded-xl border-coffee-300 bg-white font-mono text-sm uppercase text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        <button type="button"
                                wire:click="applyVoucher"
                                class="px-5 py-2.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                            Apply
                        </button>
                        @if ($appliedVoucherCode)
                            <button type="button"
                                    wire:click="removeVoucher"
                                    class="px-4 py-2.5 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                                Remove
                            </button>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Order Note (Optional)</label>
                        <input type="text"
                               wire:model="customer_note"
                               placeholder="Any extra instructions for the barista or courier..."
                               class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        @error('customer_note') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </section>
            </div>

            <aside class="lg:col-span-5 rounded-3xl bg-coffee-900 text-cream-50 p-6 sm:p-7 shadow-lg space-y-5">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-seaweed-200">Checkout Summary</p>
                    <h3 class="font-serif text-3xl font-bold mt-1">Review &amp; Place Order</h3>
                    @if (($unselectedCount ?? 0) > 0)
                        <p class="mt-2 rounded-xl bg-coffee-800/80 border border-coffee-700 px-3 py-2 text-xs text-cream-200/90">
                            Checking out {{ $items->count() }} selected item(s) &mdash; {{ $unselectedCount }} unselected item(s) will stay in your cart.
                        </p>
                    @endif
                </div>

                <div class="divide-y divide-coffee-800 text-sm">
                    @foreach ($items as $item)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold">{{ $item->productVariant?->product?->name ?? 'Item' }}</p>
                                <p class="text-xs text-cream-200/70">{{ $item->productVariant?->label }} &times; {{ $item->quantity }}</p>
                            </div>
                            <span class="font-semibold whitespace-nowrap">
                                Rp {{ number_format(($item->productVariant?->price ?? 0) * $item->quantity, 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="space-y-2 text-sm border-t border-coffee-700 pt-4">
                    <div class="flex justify-between">
                        <span class="text-cream-200/80">Subtotal</span>
                        <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if ($discount > 0)
                        <div class="flex justify-between text-seaweed-200">
                            <span>Voucher ({{ $appliedVoucherCode }})</span>
                            <span>-Rp {{ number_format($discount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-cream-200/80">Shipping</span>
                        <span>{{ $shippingCost > 0 ? 'Rp '.number_format($shippingCost, 0, ',', '.') : 'Free' }}</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold pt-2 border-t border-coffee-800">
                        <span>Grand Total</span>
                        <span class="text-seaweed-200">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                    </div>
                </div>

                <p class="text-xs text-cream-200/75 leading-relaxed">
                    Placing your order reserves stock for <strong>30 minutes</strong> in <span class="font-mono">pending_payment</span> status. Unpaid orders expire automatically after 30 minutes.
                </p>

                <button type="submit"
                        class="w-full px-6 py-3.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                    Place Order &amp; Reserve Stock
                </button>
            </aside>
        </form>
    @endif
</div>
