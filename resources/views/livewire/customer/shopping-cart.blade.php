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

    @if ($rows->isEmpty())
        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-12 text-center space-y-4 shadow-sm">
            <h2 class="font-serif text-3xl font-bold text-coffee-950">{{ __('seduh.cart.empty_title') }}</h2>
            <p class="text-sm text-coffee-600 max-w-md mx-auto">
                {{ __('seduh.cart.empty_body') }}
            </p>
            <div class="pt-2">
                <a href="{{ route('catalogue') }}"
                   class="inline-flex px-6 py-3 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                    {{ __('seduh.cart.browse_catalogue') }} &rarr;
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-8 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-cream-50 border border-coffee-200 px-4 py-3">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox"
                               wire:key="cart-select-all-{{ $allSellableSelected ? '1' : '0' }}"
                               wire:click="toggleSelectAll"
                               @checked($allSellableSelected)
                               @disabled($sellableCount === 0)
                               class="w-4 h-4 rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-500 cursor-pointer" />
                        <span class="text-xs font-bold uppercase tracking-wider text-coffee-800">
                            {{ __('seduh.cart.select_all', ['selected' => $selectedCount, 'total' => $rows->count(), 'units' => $totalQty]) }}
                        </span>
                    </label>

                    <button type="button"
                            wire:click="clearCart"
                            wire:confirm="{{ __('seduh.cart.clear_cart_confirm') }}"
                            class="text-xs font-bold text-red-700 hover:underline">
                        {{ __('seduh.cart.clear_cart') }}
                    </button>
                </div>

                @foreach ($rows as $row)
                    @php
                        $item = $row['item'];
                        $variant = $row['variant'];
                        $product = $row['product'];
                        $isSelected = (bool) $row['selected'];
                        $cardBorderClass = (! $row['sellable'] || $row['exceeds_stock'])
                            ? 'border-red-300'
                            : ($isSelected ? 'border-seaweed-500/70 ring-1 ring-seaweed-500/20' : 'border-coffee-200 opacity-85');
                    @endphp
                    <div wire:key="cart-item-{{ $item->id }}"
                         class="rounded-3xl bg-cream-50 border {{ $cardBorderClass }} p-5 shadow-sm space-y-4 transition">
                        <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                            <div class="flex items-start gap-3 shrink-0">
                                <input type="checkbox"
                                       wire:key="cart-check-{{ $item->id }}-{{ $isSelected ? '1' : '0' }}"
                                       wire:click="toggleItem({{ $item->id }})"
                                       @checked($isSelected)
                                       @disabled(! $row['sellable'])
                                       aria-label="Select {{ $product?->name ?? 'item' }}"
                                       class="mt-1 w-5 h-5 rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-500 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed" />

                                <img src="{{ $row['image_url'] }}"
                                     alt="{{ $product?->name ?? 'Product' }}"
                                     class="w-24 h-24 rounded-2xl object-cover border border-coffee-200 shrink-0" />
                            </div>

                            <div class="flex-1 min-w-0 space-y-1">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <h3 class="font-serif text-2xl font-bold text-coffee-950">
                                            {{ $product?->localized('name') ?? __('seduh.cart.archived_product') }}
                                        </h3>
                                        <p class="text-xs text-coffee-600">
                                            {{ $variant?->label }}
                                            &middot; {{ $variant?->weight_grams ?? 0 }}g {{ __('seduh.cart.each_suffix') }}
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-lg font-bold text-coffee-950">Rp {{ number_format($row['line_total'], 0, ',', '.') }}</p>
                                        <p class="text-xs text-coffee-500">Rp {{ number_format($variant?->price ?? 0, 0, ',', '.') }} {{ __('seduh.cart.unit_suffix') }}</p>
                                    </div>
                                </div>

                                @if (! $row['sellable'])
                                    <p class="text-xs font-bold text-red-700 bg-red-50 border border-red-200 rounded-xl px-3 py-1.5 inline-block mt-1">
                                        {{ __('seduh.cart.unavailable_warning') }}
                                    </p>
                                @elseif ($row['shared_pool_exceeded'] ?? false)
                                    <p class="text-xs font-bold text-red-700 bg-red-50 border border-red-200 rounded-xl px-3 py-1.5 inline-block mt-1">
                                        {{ __('seduh.cart.shared_pool_warning') }}
                                    </p>
                                @elseif ($row['exceeds_stock'])
                                    <p class="text-xs font-bold text-red-700 bg-red-50 border border-red-200 rounded-xl px-3 py-1.5 inline-block mt-1">
                                        {{ __('seduh.cart.exceeds_stock_warning', ['count' => $row['available']]) }}
                                    </p>
                                @else
                                    <p class="text-xs font-semibold text-seaweed-700 pt-0.5">
                                        {{ __('seduh.cart.available_in_stock', ['count' => $row['available']]) }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="pt-3 border-t border-coffee-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2 flex-1">
                                <input type="text"
                                       wire:model="itemNotes.{{ $item->id }}"
                                       placeholder="{{ __('seduh.cart.item_note_placeholder') }}"
                                       class="flex-1 rounded-xl border-coffee-300 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                                <button type="button"
                                        wire:click="saveNote({{ $item->id }})"
                                        class="px-3 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold text-coffee-900 hover:bg-cream-200 transition">
                                    {{ __('seduh.cart.save_note') }}
                                </button>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            wire:click="decrementItem({{ $item->id }})"
                                            class="w-8 h-8 rounded-lg border border-coffee-300 bg-cream-100 font-bold text-coffee-900">
                                        -
                                    </button>
                                    <span class="w-8 text-center font-bold text-sm text-coffee-950">{{ $item->quantity }}</span>
                                    <button type="button"
                                            wire:click="incrementItem({{ $item->id }})"
                                            class="w-8 h-8 rounded-lg border border-coffee-300 bg-cream-100 font-bold text-coffee-900">
                                        +
                                    </button>
                                </div>

                                <button type="button"
                                        wire:click="removeItem({{ $item->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">
                                    {{ __('seduh.cart.remove') }}
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <aside class="lg:col-span-4 rounded-3xl bg-coffee-900 text-cream-50 p-6 sm:p-7 shadow-lg space-y-5">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-seaweed-200">{{ __('seduh.cart.order_summary') }}</p>
                    <h3 class="font-serif text-3xl font-bold mt-1">{{ __('seduh.cart.ready_to_brew') }}</h3>
                </div>

                <div class="space-y-2.5 text-sm border-y border-coffee-700 py-4">
                    <div class="flex justify-between">
                        <span class="text-cream-200/80">{{ __('seduh.cart.selected_items') }}</span>
                        <span class="font-bold">{{ __('seduh.cart.selected_of_total', ['selected' => $selectedCount, 'total' => $rows->count()]) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-cream-200/80">{{ __('seduh.cart.total_units') }}</span>
                        <span class="font-bold">{{ $selectedQty }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-cream-200/80">{{ __('seduh.cart.estimated_weight') }}</span>
                        <span class="font-semibold">{{ number_format($selectedWeightGrams) }} g</span>
                    </div>
                    <div class="flex justify-between text-base pt-2 border-t border-coffee-800">
                        <span class="font-bold">{{ __('seduh.cart.subtotal') }}</span>
                        <span class="font-bold text-seaweed-200">Rp {{ number_format($selectedSubtotal, 0, ',', '.') }}</span>
                    </div>
                </div>

                <p class="text-xs text-cream-200/75 leading-relaxed">
                    {{ __('seduh.cart.reserve_notice') }}
                </p>

                @if ($hasSelectedIssues)
                    <div class="rounded-xl bg-red-900/60 border border-red-400/50 px-4 py-3 text-xs text-red-100">
                        {{ __('seduh.cart.resolve_issues') }}
                    </div>
                @elseif ($selectedCount === 0)
                    <button type="button"
                            disabled
                            class="block w-full text-center px-5 py-3.5 rounded-xl bg-coffee-800 text-cream-200/60 text-xs font-bold uppercase tracking-wider cursor-not-allowed">
                        {{ __('seduh.cart.select_to_checkout') }}
                    </button>
                @elseif (\Illuminate\Support\Facades\Route::has('checkout'))
                    <button type="button"
                            wire:click="proceedToCheckout"
                            class="block w-full text-center px-5 py-3.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                        {{ __('seduh.cart.proceed_checkout', ['count' => $selectedCount]) }} &rarr;
                    </button>
                @else
                    <a href="{{ route('catalogue') }}"
                       class="block w-full text-center px-5 py-3.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                        {{ __('seduh.cart.continue_shopping') }}
                    </a>
                @endif
            </aside>
        </div>
    @endif
</div>
