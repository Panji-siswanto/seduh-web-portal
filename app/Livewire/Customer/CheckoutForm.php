<?php

namespace App\Livewire\Customer;

use App\Contracts\ShippingRateProvider;
use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\VoucherDiscountType;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\OrderVoucher;
use App\Models\PickupPoint;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\Voucher;
use App\Notifications\OrderPlacedNotification;
use App\Services\ExpiredOrderReleaser;
use App\Services\InventoryCostService;
use App\Services\MidtransService;
use App\Services\OrderNotificationDispatcher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Throwable;

class CheckoutForm extends Component
{
    private const SELECTION_SESSION_KEY = 'checkout.selected_cart_item_ids';

    public string $fulfillment_method = FulfillmentMethod::Pickup->value;

    /** @var array<int, int> */
    public array $selectedItemIds = [];

    public string $pickup_point_id = '';

    public string $pickup_scheduled_at = '';

    public string $address_id = '';

    public string $courier = 'JNE';

    public string $service = 'REG';

    public string $voucherCode = '';

    public ?string $appliedVoucherCode = null;

    public int $appliedDiscount = 0;

    public string $customer_note = '';

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public ?string $shippingNotice = null;

    public function mount(): void
    {
        $firstPickup = PickupPoint::active()->orderBy('name')->value('id');
        $this->pickup_point_id = $firstPickup ? (string) $firstPickup : '';

        $defaultAddress = Address::where('user_id', Auth::id())
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->value('id');

        $this->address_id = $defaultAddress ? (string) $defaultAddress : '';

        $candidateIds = [];
        $rawQueryItems = trim((string) request()->query('items', ''));

        if ($rawQueryItems !== '') {
            $candidateIds = array_values(array_unique(array_filter(
                array_map('intval', explode(',', $rawQueryItems)),
                fn (int $id): bool => $id > 0
            )));
        } elseif (session()->has(self::SELECTION_SESSION_KEY)) {
            $candidateIds = array_values(array_unique(array_filter(
                array_map('intval', (array) session(self::SELECTION_SESSION_KEY, [])),
                fn (int $id): bool => $id > 0
            )));
        }

        if ($candidateIds !== []) {
            $cart = Cart::where('user_id', Auth::id())->with('items:id,cart_id')->first();
            $validCartIds = $cart ? $cart->items->pluck('id')->map(fn ($id): int => (int) $id)->all() : [];
            $this->selectedItemIds = array_values(array_intersect($validCartIds, $candidateIds));
        }

        $this->syncCourierAndService(false);
    }

    public function updatedAddressId(): void
    {
        $this->syncCourierAndService(true);
    }

    public function updatedCourier(): void
    {
        $address = $this->selectedAddressModel();
        if (! $address) {
            return;
        }

        $services = app(ShippingRateProvider::class)->availableServicesForCourier(
            $address,
            $this->courier,
            $this->currentCartWeightGrams()
        );

        if ($services !== [] && ! collect($services)->contains(fn (array $row): bool => $row['service'] === $this->service)) {
            $this->service = $services[0]['service'];
        }

        $this->shippingNotice = null;
    }

    public function updatedFulfillmentMethod(): void
    {
        if ($this->fulfillment_method === FulfillmentMethod::Pickup->value) {
            $this->shippingNotice = null;

            return;
        }

        $this->syncCourierAndService(false);
    }

    public function applyVoucher(): void
    {
        $subtotal = $this->currentCartSubtotal();
        $result = $this->evaluateVoucher($this->voucherCode, $subtotal, (int) Auth::id());

        if ($result['error'] !== null) {
            $this->appliedVoucherCode = null;
            $this->appliedDiscount = 0;
            $this->statusMessage = null;
            $this->errorMessage = $result['error'];

            return;
        }

        /** @var \App\Models\Voucher $voucher */
        $voucher = $result['voucher'];
        $this->appliedVoucherCode = $voucher->code;
        $this->appliedDiscount = $result['discount'];
        $this->voucherCode = $voucher->code;
        $this->errorMessage = null;
        $this->statusMessage = "Voucher {$voucher->code} applied (-Rp ".number_format($result['discount'], 0, ',', '.').').';
    }

    public function removeVoucher(): void
    {
        $this->appliedVoucherCode = null;
        $this->appliedDiscount = 0;
        $this->voucherCode = '';
        $this->errorMessage = null;
        $this->statusMessage = 'Voucher removed.';
    }

    public function placeOrder(): void
    {
        $rules = [
            'fulfillment_method' => ['required', 'string', Rule::in([FulfillmentMethod::Pickup->value, FulfillmentMethod::Delivery->value])],
            'customer_note' => ['nullable', 'string', 'max:255'],
        ];

        if ($this->fulfillment_method === FulfillmentMethod::Pickup->value) {
            $rules['pickup_point_id'] = ['required', 'integer', Rule::exists('pickup_points', 'id')->where('is_active', true)];
            $rules['pickup_scheduled_at'] = ['required', 'date'];
        } else {
            $rules['address_id'] = ['required', 'integer', Rule::exists('addresses', 'id')->where('user_id', Auth::id())];
            $rules['courier'] = ['required', 'string', Rule::in(array_keys((array) config('shipping.couriers', [])))];
            $rules['service'] = ['required', 'string', Rule::in(['REG', 'YES', 'Same Day', 'Instant'])];
        }

        $validated = $this->validate($rules, [
            'pickup_scheduled_at.required' => 'Please select your preferred pickup date and time.',
        ]);

        app(ExpiredOrderReleaser::class)->release(force: true);

        $userId = (int) Auth::id();
        $guardError = null;
        $createdOrderNumber = null;
        $createdOrderId = null;
        $checkedOutVariantIds = [];

        DB::transaction(function () use ($validated, $userId, &$guardError, &$createdOrderNumber, &$createdOrderId, &$checkedOutVariantIds) {
            $cart = Cart::where('user_id', $userId)
                ->with(['items' => fn ($q) => $q->orderBy('product_variant_id')])
                ->first();

            $checkoutItems = $cart ? $this->filterCheckoutItems($cart->items) : collect();

            if (! $cart || $checkoutItems->isEmpty()) {
                $guardError = 'Your shopping cart is empty.';

                return;
            }

            $resolvedRows = [];
            $poolIds = [];
            $subtotal = 0;

            foreach ($checkoutItems as $cartItem) {
                $variant = ProductVariant::sellable()
                    ->with(['product', 'optionValues', 'inventory', 'stockSource.inventory'])
                    ->find($cartItem->product_variant_id);

                if (! $variant) {
                    $guardError = 'One or more items in your cart are no longer available. Please review your cart.';

                    return;
                }

                $poolVariantId = $variant->effectiveStockVariantId();
                $multiplier = $variant->effectiveMultiplier();
                $baseQty = $cartItem->quantity * $multiplier;

                $resolvedRows[] = [
                    'cart_item' => $cartItem,
                    'variant' => $variant,
                    'pool_variant_id' => $poolVariantId,
                    'multiplier' => $multiplier,
                    'base_qty' => $baseQty,
                ];
                $poolIds[$poolVariantId] = $poolVariantId;

                $subtotal += $variant->price * $cartItem->quantity;
            }

            sort($poolIds);

            /** @var array<int, Inventory> $lockedPools */
            $lockedPools = [];
            foreach ($poolIds as $poolId) {
                $lockedPool = Inventory::where('product_variant_id', $poolId)
                    ->lockForUpdate()
                    ->first();

                if ($lockedPool) {
                    $lockedPools[$poolId] = $lockedPool;
                }
            }

            $poolRunningUsage = [];
            foreach ($resolvedRows as $entry) {
                /** @var \App\Models\ProductVariant $variant */
                $variant = $entry['variant'];
                $poolId = $entry['pool_variant_id'];
                $multiplier = $entry['multiplier'];
                $baseQty = $entry['base_qty'];

                $poolInventory = $lockedPools[$poolId] ?? null;
                $poolAvailable = $poolInventory?->available ?? 0;
                $remainingBase = max(0, $poolAvailable - ($poolRunningUsage[$poolId] ?? 0));

                if (! $poolInventory || $remainingBase < $baseQty) {
                    $maxForLine = intdiv($remainingBase, $multiplier);
                    $guardError = "Insufficient stock for {$variant->product->name} ({$variant->label}): only {$maxForLine} available.";

                    return;
                }

                $poolRunningUsage[$poolId] = ($poolRunningUsage[$poolId] ?? 0) + $baseQty;
            }

            $voucher = null;
            $discountTotal = 0;

            if ($this->appliedVoucherCode) {
                $voucherCheck = $this->evaluateVoucher($this->appliedVoucherCode, $subtotal, $userId);
                if ($voucherCheck['error'] !== null) {
                    $guardError = $voucherCheck['error'];

                    return;
                }

                $voucher = $voucherCheck['voucher'];
                $discountTotal = $voucherCheck['discount'];
            }

            $method = FulfillmentMethod::from($validated['fulfillment_method']);
            $deliveryAddress = null;
            $shippingCost = 0;

            if ($method === FulfillmentMethod::Delivery) {
                $deliveryAddress = Address::where('user_id', $userId)
                    ->with('city.province')
                    ->whereKey((int) $validated['address_id'])
                    ->firstOrFail();

                $totalWeightGrams = $this->calculateWeightGramsFromRows($resolvedRows);
                $shippingQuote = app(ShippingRateProvider::class)->quote(
                    $deliveryAddress,
                    $validated['courier'],
                    $validated['service'],
                    $totalWeightGrams
                );

                if ($shippingQuote === null) {
                    $guardError = __('seduh.checkout.shipping_unavailable_error', [
                        'courier' => $validated['courier'],
                        'service' => $validated['service'],
                    ]);

                    return;
                }

                $shippingCost = $shippingQuote['cost'];
            }

            $grandTotal = max(0, $subtotal - $discountTotal) + $shippingCost;

            $orderNumber = 'SDH-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
            while (Order::where('order_number', $orderNumber)->exists()) {
                $orderNumber = 'SDH-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
            }

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $userId,
                'fulfillment_method' => $method,
                'pickup_point_id' => $method === FulfillmentMethod::Pickup ? (int) $validated['pickup_point_id'] : null,
                'pickup_scheduled_at' => ($method === FulfillmentMethod::Pickup && ! empty($validated['pickup_scheduled_at']))
                    ? $validated['pickup_scheduled_at']
                    : null,
                'status' => OrderStatus::PendingPayment,
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'grand_total' => $grandTotal,
                'customer_note' => trim($validated['customer_note'] ?? '') ?: null,
                'placed_at' => now(),
                'expires_at' => now()->addMinutes(30),
            ]);

            $costService = app(InventoryCostService::class);

            foreach ($resolvedRows as $entry) {
                /** @var \App\Models\CartItem $cartItem */
                $cartItem = $entry['cart_item'];
                /** @var \App\Models\ProductVariant $variant */
                $variant = $entry['variant'];
                $poolId = $entry['pool_variant_id'];
                $multiplier = $entry['multiplier'];
                $baseQty = $entry['base_qty'];

                $poolInventory = $lockedPools[$poolId];
                $poolInventory->quantity_reserved += $baseQty;
                $poolInventory->save();

                $poolUnitCost = $costService->poolWeightedAverageCost($poolId);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_label' => $variant->label,
                    'sku' => $variant->sku,
                    'unit_price' => $variant->price,
                    'unit_cost' => $poolUnitCost !== null ? ($poolUnitCost * $multiplier) : null,
                    'quantity' => $cartItem->quantity,
                ]);
            }

            if ($voucher && $discountTotal > 0) {
                OrderVoucher::create([
                    'order_id' => $order->id,
                    'voucher_id' => $voucher->id,
                    'voucher_code' => $voucher->code,
                    'discount_amount' => $discountTotal,
                ]);
            }

            if ($method === FulfillmentMethod::Delivery && $deliveryAddress) {
                Shipment::create([
                    'order_id' => $order->id,
                    'courier' => $validated['courier'],
                    'service' => $validated['service'],
                    'shipping_cost' => $shippingCost,
                    'recipient_name' => $deliveryAddress->recipient_name,
                    'recipient_phone' => $deliveryAddress->recipient_phone,
                    'full_address' => $deliveryAddress->full_address,
                ]);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::PendingPayment,
                'changed_by' => $userId,
                'note' => 'Order placed (30-minute stock reservation active).',
            ]);

            $checkedOutIds = array_map(fn (array $entry): int => (int) $entry['cart_item']->id, $resolvedRows);
            $checkedOutVariantIds = array_values(array_unique(array_map(fn (array $entry): int => (int) $entry['variant']->id, $resolvedRows)));

            $cart->items()->whereIn('id', $checkedOutIds)->delete();
            $createdOrderNumber = $order->order_number;
            $createdOrderId = $order->id;
        });

        if ($guardError !== null) {
            $this->statusMessage = null;
            $this->errorMessage = $guardError;

            return;
        }

        session()->forget(self::SELECTION_SESSION_KEY);
        Cache::forget('seduh.catalogue.cart_membership');
        foreach ($checkedOutVariantIds as $variantId) {
            Cache::forget('seduh.variant.other_carts.'.$variantId);
        }
        $this->dispatch('cart-updated');

        if ($createdOrderId !== null) {
            $createdOrder = Order::with(['user', 'items', 'pickupPoint', 'shipment'])->find($createdOrderId);

            if ($createdOrder) {
                $midtrans = app(MidtransService::class);
                if ($midtrans->isConfigured() && $createdOrder->grand_total > 0) {
                    try {
                        $midtrans->createOrReusePayment($createdOrder);
                        session()->flash('auto_pay_order', $createdOrderNumber);
                    } catch (Throwable $e) {
                        Log::warning('Midtrans Snap token generation failed during checkout; customer can retry on /orders.', [
                            'order_number' => $createdOrderNumber,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                OrderNotificationDispatcher::sendSafely($createdOrder, new OrderPlacedNotification($createdOrder));
            }
        }

        session()->flash('order_placed', "Order {$createdOrderNumber} placed! Your stock is reserved for 30 minutes while awaiting payment confirmation.");

        if (Route::has('orders.index')) {
            $this->redirectRoute('orders.index', ['order' => $createdOrderNumber]);
        } else {
            $this->redirectRoute('catalogue');
        }
    }

    /**
     * Keep courier & service aligned with the selected address coverage zone.
     */
    private function syncCourierAndService(bool $notifyOnFallback = false): void
    {
        $address = $this->selectedAddressModel();

        if (! $address) {
            $this->shippingNotice = null;

            return;
        }

        $shipping = app(ShippingRateProvider::class);
        $weightGrams = $this->currentCartWeightGrams();
        $courierOptions = $shipping->availableCouriersForAddress($address, $weightGrams);

        $currentCourierOption = collect($courierOptions)->firstWhere('code', $this->courier);

        if (! $currentCourierOption || ! $currentCourierOption['available']) {
            $previousCourier = $this->courier;
            $fallbackCourierOption = collect($courierOptions)->firstWhere('available', true);

            if ($fallbackCourierOption) {
                $this->courier = $fallbackCourierOption['code'];
                $this->service = $fallbackCourierOption['services'][0]['service'] ?? 'REG';

                $this->shippingNotice = $notifyOnFallback
                    ? __('seduh.checkout.courier_fallback_notice', [
                        'previous' => $previousCourier,
                        'fallback' => $this->courier.' '.$this->service,
                    ])
                    : null;
            }

            return;
        }

        $services = $currentCourierOption['services'];
        $hasCurrentService = collect($services)->contains(fn (array $row): bool => $row['service'] === $this->service);

        if (! $hasCurrentService && $services !== []) {
            $previousService = $this->service;
            $this->service = $services[0]['service'];

            $this->shippingNotice = $notifyOnFallback
                ? __('seduh.checkout.service_fallback_notice', [
                    'previous' => $previousService,
                    'fallback' => $this->service,
                ])
                : null;

            return;
        }

        $this->shippingNotice = null;
    }

    private function selectedAddressModel(): ?Address
    {
        if ($this->address_id === '') {
            return null;
        }

        return Address::where('user_id', Auth::id())
            ->with('city.province')
            ->whereKey((int) $this->address_id)
            ->first();
    }

    private function currentCartWeightGrams(?Collection $items = null): int
    {
        if ($items === null) {
            $cart = Cart::where('user_id', Auth::id())
                ->with('items.productVariant')
                ->first();

            $items = $cart ? $this->filterCheckoutItems($cart->items) : collect();
        }

        if ($items->isEmpty()) {
            return (int) config('shipping.default_item_weight_grams', 250);
        }

        $defaultWeight = max(1, (int) config('shipping.default_item_weight_grams', 250));

        return max(1, (int) $items->sum(
            fn ($item): int => max(1, (int) ($item->productVariant?->weight_grams ?? $defaultWeight)) * (int) $item->quantity
        ));
    }

    /**
     * @param  array<int, array{cart_item: \App\Models\CartItem, variant: ProductVariant}>  $resolvedRows
     */
    private function calculateWeightGramsFromRows(array $resolvedRows): int
    {
        $defaultWeight = max(1, (int) config('shipping.default_item_weight_grams', 250));

        return max(1, (int) collect($resolvedRows)->sum(
            fn (array $entry): int => max(1, (int) ($entry['variant']->weight_grams ?? $defaultWeight)) * (int) $entry['cart_item']->quantity
        ));
    }

    private function filterCheckoutItems(Collection $items): Collection
    {
        if ($this->selectedItemIds === []) {
            return $items;
        }

        return $items->whereIn('id', $this->selectedItemIds)->values();
    }

    private function currentCartSubtotal(): int
    {
        $cart = Cart::where('user_id', Auth::id())
            ->with('items.productVariant')
            ->first();

        if (! $cart) {
            return 0;
        }

        $items = $this->filterCheckoutItems($cart->items);

        return (int) $items->sum(fn ($item) => ($item->productVariant?->price ?? 0) * $item->quantity);
    }

    /**
     * @return array{voucher: ?Voucher, discount: int, error: ?string}
     */
    private function evaluateVoucher(string $rawCode, int $subtotal, int $userId): array
    {
        $code = strtoupper(trim($rawCode));

        if ($code === '') {
            return ['voucher' => null, 'discount' => 0, 'error' => 'Enter a voucher code first.'];
        }

        $voucher = Voucher::valid()->where('code', $code)->first();

        if (! $voucher) {
            return ['voucher' => null, 'discount' => 0, 'error' => "Voucher '{$code}' is invalid or expired."];
        }

        if ($subtotal < $voucher->min_order_subtotal) {
            return [
                'voucher' => null,
                'discount' => 0,
                'error' => "Voucher '{$voucher->code}' requires a minimum subtotal of Rp ".number_format($voucher->min_order_subtotal, 0, ',', '.').'.',
            ];
        }

        if ($voucher->usage_limit !== null && $voucher->orderVouchers()->count() >= $voucher->usage_limit) {
            return ['voucher' => null, 'discount' => 0, 'error' => "Voucher '{$voucher->code}' has reached its total usage limit."];
        }

        if ($voucher->usage_limit_per_user !== null) {
            $userUses = OrderVoucher::where('voucher_id', $voucher->id)
                ->whereHas('order', fn ($q) => $q->where('user_id', $userId))
                ->count();

            if ($userUses >= $voucher->usage_limit_per_user) {
                return ['voucher' => null, 'discount' => 0, 'error' => "You have already used voucher '{$voucher->code}'."];
            }
        }

        if ($voucher->discount_type === VoucherDiscountType::Percentage) {
            $discount = (int) floor($subtotal * $voucher->discount_value / 100);
            if ($voucher->max_discount_amount !== null) {
                $discount = min($discount, $voucher->max_discount_amount);
            }
        } else {
            $discount = min($subtotal, $voucher->discount_value);
        }

        return [
            'voucher' => $voucher,
            'discount' => max(0, min($subtotal, $discount)),
            'error' => null,
        ];
    }

    public function render()
    {
        app(ExpiredOrderReleaser::class)->release(force: true);

        $cart = Cart::where('user_id', Auth::id())
            ->with([
                'items.productVariant.product',
                'items.productVariant.optionValues',
                'items.productVariant.inventory',
                'items.productVariant.stockSource.inventory',
            ])
            ->first();

        $allItems = $cart?->items ?? collect();
        $items = $this->filterCheckoutItems($allItems);
        $unselectedCount = max(0, $allItems->count() - $items->count());
        $subtotal = (int) $items->sum(fn ($item) => ($item->productVariant?->price ?? 0) * $item->quantity);
        $discount = $this->appliedVoucherCode ? min($subtotal, $this->appliedDiscount) : 0;

        $pickupPoints = PickupPoint::active()->orderBy('name')->get();
        $addresses = Address::where('user_id', Auth::id())
            ->with('city.province')
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        $shipping = app(ShippingRateProvider::class);
        $shippingOrigin = $shipping->origin();
        $totalWeightGrams = $this->currentCartWeightGrams($items);
        $billableKg = $shipping->billableKg($totalWeightGrams);
        $selectedAddress = $this->address_id !== ''
            ? $addresses->firstWhere('id', (int) $this->address_id)
            : null;
        $zoneInfo = $selectedAddress ? $shipping->resolveZone($selectedAddress) : null;
        $courierOptions = $shipping->availableCouriersForAddress($selectedAddress, $totalWeightGrams);
        $activeCourierOption = collect($courierOptions)->firstWhere('code', $this->courier);
        $serviceOptions = $activeCourierOption['services'] ?? [];
        $shippingQuote = $this->fulfillment_method === FulfillmentMethod::Delivery->value
            ? $shipping->quote($selectedAddress, $this->courier, $this->service, $totalWeightGrams)
            : null;

        $shippingCost = $this->fulfillment_method === FulfillmentMethod::Delivery->value
            ? (int) ($shippingQuote['cost'] ?? 0)
            : 0;
        $grandTotal = max(0, $subtotal - $discount) + $shippingCost;

        $appliedVoucher = $this->appliedVoucherCode
            ? Voucher::where('code', $this->appliedVoucherCode)->first()
            : null;

        return view('livewire.customer.checkout-form', [
            'items' => $items,
            'unselectedCount' => $unselectedCount,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shippingCost' => $shippingCost,
            'grandTotal' => $grandTotal,
            'pickupPoints' => $pickupPoints,
            'addresses' => $addresses,
            'appliedVoucher' => $appliedVoucher,
            'shippingOrigin' => $shippingOrigin,
            'totalWeightGrams' => $totalWeightGrams,
            'billableKg' => $billableKg,
            'selectedAddress' => $selectedAddress,
            'zoneInfo' => $zoneInfo,
            'courierOptions' => $courierOptions,
            'serviceOptions' => $serviceOptions,
            'shippingQuote' => $shippingQuote,
        ]);
    }
}