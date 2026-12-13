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
            <h2 class="font-serif text-3xl font-bold text-coffee-950">{{ __('seduh.checkout.empty_title') }}</h2>
            <p class="text-sm text-coffee-600">{{ __('seduh.checkout.empty_body') }}</p>
            <div class="flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('cart') }}"
                   class="inline-flex px-6 py-3 rounded-xl border border-coffee-300 bg-white text-coffee-900 text-xs font-bold uppercase tracking-wider hover:bg-cream-100 transition">
                    &larr; {{ __('seduh.checkout.back_to_cart') }}
                </a>
                <a href="{{ route('catalogue') }}"
                   class="inline-flex px-6 py-3 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                    {{ __('seduh.cart.browse_catalogue') }} &rarr;
                </a>
            </div>
        </div>
    @else
        <form wire:submit="placeOrder" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-7 space-y-6">
                <section class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm space-y-4">
                    <h2 class="font-serif text-2xl font-bold text-coffee-950">{{ __('seduh.checkout.step_1_title') }}</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="rounded-2xl border p-4 cursor-pointer transition {{ $fulfillment_method === 'pickup' ? 'border-seaweed-600 bg-seaweed-50' : 'border-coffee-200 bg-white' }}">
                            <div class="flex items-center gap-2.5">
                                <input type="radio" wire:model.live="fulfillment_method" value="pickup" class="text-seaweed-600 focus:ring-seaweed-500" />
                                <span class="font-bold text-sm text-coffee-950">{{ __('seduh.checkout.pickup_title') }}</span>
                            </div>
                            <p class="text-xs text-coffee-600 mt-1">{{ __('seduh.checkout.pickup_desc') }}</p>
                        </label>

                        <label class="rounded-2xl border p-4 cursor-pointer transition {{ $fulfillment_method === 'delivery' ? 'border-seaweed-600 bg-seaweed-50' : 'border-coffee-200 bg-white' }}">
                            <div class="flex items-center gap-2.5">
                                <input type="radio" wire:model.live="fulfillment_method" value="delivery" class="text-seaweed-600 focus:ring-seaweed-500" />
                                <span class="font-bold text-sm text-coffee-950">{{ __('seduh.checkout.delivery_title') }}</span>
                            </div>
                            <p class="text-xs text-coffee-600 mt-1">{{ __('seduh.checkout.delivery_desc') }}</p>
                        </label>
                    </div>

                    @if ($fulfillment_method === 'pickup')
                        <div class="space-y-4 pt-2">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('seduh.checkout.pickup_booth_label') }}</label>
                                <select wire:model="pickup_point_id"
                                        class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                                    <option value="">{{ __('seduh.checkout.pickup_booth_placeholder') }}</option>
                                    @foreach ($pickupPoints as $booth)
                                        <option value="{{ $booth->id }}">{{ $booth->name }}</option>
                                    @endforeach
                                </select>
                                @error('pickup_point_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('seduh.checkout.pickup_schedule_label') }}</label>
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
                                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700">{{ __('seduh.checkout.saved_address_label') }}</label>
                                <a href="{{ route('addresses') }}" class="text-xs font-bold text-seaweed-700 hover:underline">{{ __('seduh.checkout.manage_addresses') }} &rarr;</a>
                            </div>

                            @if ($addresses->isEmpty())
                                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900">
                                    {{ __('seduh.checkout.no_address_notice') }} <a href="{{ route('addresses') }}" class="font-bold underline">{{ __('seduh.nav.saved_addresses') }}</a> {{ __('seduh.checkout.no_address_suffix') }}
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
                                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('seduh.checkout.courier_label') }}</label>
                                    <select wire:model="courier"
                                            class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                                        <option value="JNE">JNE</option>
                                        <option value="J&T">J&amp;T Express</option>
                                        <option value="GrabExpress">GrabExpress</option>
                                    </select>
                                    @error('courier') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('seduh.checkout.service_label') }}</label>
                                    <select wire:model.live="service"
                                            class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                                        <option value="REG">{{ __('seduh.checkout.service_reg') }}</option>
                                        <option value="Same Day">{{ __('seduh.checkout.service_sameday') }}</option>
                                    </select>
                                    @error('service') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>
                    @endif
                </section>

                <section class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm space-y-4">
                    <h2 class="font-serif text-2xl font-bold text-coffee-950">{{ __('seduh.checkout.step_2_title') }}</h2>

                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text"
                               wire:model="voucherCode"
                               placeholder="{{ __('seduh.checkout.voucher_placeholder') }}"
                               class="flex-1 rounded-xl border-coffee-300 bg-white font-mono text-sm uppercase text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        <button type="button"
                                wire:click="applyVoucher"
                                class="px-5 py-2.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                            {{ __('seduh.checkout.apply') }}
                        </button>
                        @if ($appliedVoucherCode)
                            <button type="button"
                                    wire:click="removeVoucher"
                                    class="px-4 py-2.5 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                                {{ __('seduh.cart.remove') }}
                            </button>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">{{ __('seduh.checkout.order_note_label') }}</label>
                        <input type="text"
                               wire:model="customer_note"
                               placeholder="{{ __('seduh.checkout.order_note_placeholder') }}"
                               class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        @error('customer_note') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </section>
            </div>

            <aside class="lg:col-span-5 rounded-3xl bg-coffee-900 text-cream-50 p-6 sm:p-7 shadow-lg space-y-5">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-seaweed-200">{{ __('seduh.checkout.summary_eyebrow') }}</p>
                    <h3 class="font-serif text-3xl font-bold mt-1">{{ __('seduh.checkout.summary_title') }}</h3>
                    @if (($unselectedCount ?? 0) > 0)
                        <p class="mt-2 rounded-xl bg-coffee-800/80 border border-coffee-700 px-3 py-2 text-xs text-cream-200/90">
                            {{ __('seduh.checkout.partial_notice', ['selected' => $items->count(), 'unselected' => $unselectedCount]) }}
                        </p>
                    @endif
                </div>

                <div class="divide-y divide-coffee-800 text-sm">
                    @foreach ($items as $item)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold">{{ $item->productVariant?->product?->localized('name') ?? 'Item' }}</p>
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
                        <span class="text-cream-200/80">{{ __('seduh.cart.subtotal') }}</span>
                        <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if ($discount > 0)
                        <div class="flex justify-between text-seaweed-200 gap-3">
                            <div>
                                <span>{{ __('seduh.checkout.voucher_label', ['code' => $appliedVoucherCode]) }}</span>
                                @if ($appliedVoucher?->localized('name'))
                                    <span class="block text-[11px] text-seaweed-200/80">{{ $appliedVoucher->localized('name') }}</span>
                                @endif
                            </div>
                            <span>-Rp {{ number_format($discount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-cream-200/80">{{ __('seduh.checkout.shipping') }}</span>
                        <span>{{ $shippingCost > 0 ? 'Rp '.number_format($shippingCost, 0, ',', '.') : __('seduh.checkout.free') }}</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold pt-2 border-t border-coffee-800">
                        <span>{{ __('seduh.checkout.grand_total') }}</span>
                        <span class="text-seaweed-200">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                    </div>
                </div>

                <p class="text-xs text-cream-200/75 leading-relaxed">
                    {{ __('seduh.checkout.hold_notice_prefix') }} <strong>{{ __('seduh.checkout.hold_minutes') }}</strong> {{ __('seduh.checkout.hold_notice_mid') }} <span class="font-mono">pending_payment</span> {{ __('seduh.checkout.hold_notice_suffix') }}
                </p>

                <button type="submit"
                        class="w-full px-6 py-3.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                    {{ __('seduh.checkout.place_order_btn') }}
                </button>
            </aside>
        </form>
    @endif
</div>
