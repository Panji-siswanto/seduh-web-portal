<?php

namespace App\Livewire\Customer;

use App\Models\Cart;
use App\Models\CartItem;
use App\Services\ExpiredOrderReleaser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class ShoppingCart extends Component
{
    private const SELECTION_SESSION_KEY = 'checkout.selected_cart_item_ids';

    /** @var array<int, string> */
    public array $itemNotes = [];

    /** @var array<int, int> */
    public array $selectedItemIds = [];

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $cart = Cart::where('user_id', Auth::id())
            ->with('items.productVariant.product')
            ->first();

        if (! $cart) {
            $this->itemNotes = [];
            $this->selectedItemIds = [];

            return;
        }

        $sellableIds = [];
        foreach ($cart->items as $item) {
            $this->itemNotes[$item->id] = $item->notes ?? '';
            if ($this->isVariantSellable($item->productVariant)) {
                $sellableIds[] = (int) $item->id;
            }
        }

        if (session()->has(self::SELECTION_SESSION_KEY)) {
            $savedIds = array_map('intval', (array) session(self::SELECTION_SESSION_KEY, []));
            $this->selectedItemIds = array_values(array_intersect($sellableIds, $savedIds));
        } else {
            $this->selectedItemIds = $sellableIds;
        }
    }

    public function toggleItem(int $itemId): void
    {
        $item = $this->findOwnedItem($itemId);
        $id = (int) $item->id;

        if (in_array($id, $this->selectedItemIds, true)) {
            $this->selectedItemIds = array_values(array_filter(
                $this->selectedItemIds,
                fn (int $selectedId): bool => $selectedId !== $id
            ));
        } else {
            if (! $this->isVariantSellable($item->productVariant)) {
                $this->statusMessage = null;
                $this->errorMessage = 'Unavailable items cannot be selected for checkout. Remove them first.';

                return;
            }

            $this->selectedItemIds[] = $id;
            $this->selectedItemIds = array_values(array_unique(array_map('intval', $this->selectedItemIds)));
        }

        $this->errorMessage = null;
        session()->put(self::SELECTION_SESSION_KEY, $this->selectedItemIds);
    }

    public function toggleSelectAll(): void
    {
        $cart = Cart::where('user_id', Auth::id())
            ->with('items.productVariant.product')
            ->first();

        $sellableIds = $cart
            ? $cart->items
                ->filter(fn (CartItem $item): bool => $this->isVariantSellable($item->productVariant))
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all()
            : [];

        $allSelected = count($sellableIds) > 0 && count(array_diff($sellableIds, $this->selectedItemIds)) === 0;

        $this->selectedItemIds = $allSelected ? [] : $sellableIds;
        $this->errorMessage = null;
        session()->put(self::SELECTION_SESSION_KEY, $this->selectedItemIds);
    }

    public function proceedToCheckout(): void
    {
        $cart = Cart::where('user_id', Auth::id())
            ->with([
                'items.productVariant.product',
                'items.productVariant.optionValues',
                'items.productVariant.inventory',
                'items.productVariant.stockSource.inventory',
            ])
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            $this->statusMessage = null;
            $this->errorMessage = 'Your shopping cart is empty.';

            return;
        }

        $selectedLookup = array_flip(array_map('intval', $this->selectedItemIds));
        $selectedItems = $cart->items->filter(fn (CartItem $ci): bool => isset($selectedLookup[(int) $ci->id]))->values();

        if ($selectedItems->isEmpty()) {
            $this->statusMessage = null;
            $this->errorMessage = 'Please select at least one item to checkout.';

            return;
        }

        $poolUsed = [];
        foreach ($selectedItems as $ci) {
            $variant = $ci->productVariant;
            if (! $this->isVariantSellable($variant)) {
                $this->statusMessage = null;
                $this->errorMessage = 'One or more selected items are unavailable. Uncheck or remove them before checkout.';

                return;
            }

            $available = $variant->available_stock;
            if ($available <= 0 || $ci->quantity > $available) {
                $this->statusMessage = null;
                $this->errorMessage = "Insufficient stock for {$variant->product?->name} ({$variant->label}). Adjust quantity before checkout.";

                return;
            }

            $poolId = $variant->effectiveStockVariantId();
            $poolUsed[$poolId] = ($poolUsed[$poolId] ?? 0) + ($ci->quantity * $variant->effectiveMultiplier());
            $poolAvailable = $variant->effectiveInventory()?->available ?? 0;

            if ($poolUsed[$poolId] > $poolAvailable) {
                $this->statusMessage = null;
                $this->errorMessage = 'Combined selected items sharing a stock pool exceed available stock.';

                return;
            }
        }

        $validIds = $selectedItems->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        $this->selectedItemIds = $validIds;
        session()->put(self::SELECTION_SESSION_KEY, $validIds);

        $this->redirectRoute('checkout', ['items' => implode(',', $validIds)]);
    }

    public function incrementItem(int $itemId): void
    {
        $item = $this->findOwnedItem($itemId);
        $variant = $item->productVariant;

        if (! $this->isVariantSellable($variant)) {
            $this->statusMessage = null;
            $this->errorMessage = 'This variant is no longer available. Remove it to proceed.';

            return;
        }

        $poolId = $variant->effectiveStockVariantId();
        $multiplier = $variant->effectiveMultiplier();
        $poolAvailable = $variant->effectiveInventory()?->available ?? 0;

        $poolUsedInCart = (int) CartItem::query()
            ->with('productVariant')
            ->where('cart_id', $item->cart_id)
            ->get()
            ->sum(function (CartItem $ci) use ($poolId): int {
                if (($ci->productVariant?->effectiveStockVariantId() ?? $ci->product_variant_id) !== $poolId) {
                    return 0;
                }

                return $ci->quantity * ($ci->productVariant?->effectiveMultiplier() ?? 1);
            });

        if ($poolUsedInCart + $multiplier > $poolAvailable) {
            $available = $variant->available_stock;
            $remainingUnits = intdiv(max(0, $poolAvailable - $poolUsedInCart), $multiplier);
            $this->statusMessage = null;
            $this->errorMessage = $poolUsedInCart > ($item->quantity * $multiplier)
                ? "Stock limit reached for {$variant->product?->name} ({$variant->label}) — shared stock pool has {$remainingUnits} more unit(s) available alongside other items in your cart."
                : "Only {$available} unit(s) currently available for {$variant->product?->name} ({$variant->label}).";

            return;
        }

        $item->increment('quantity');
        $this->errorMessage = null;
        $this->statusMessage = "Updated quantity for {$variant->product?->name}.";
        $this->dispatch('cart-updated');
    }

    public function decrementItem(int $itemId): void
    {
        $item = $this->findOwnedItem($itemId);

        if ($item->quantity <= 1) {
            return;
        }

        $item->decrement('quantity');
        $this->errorMessage = null;
        $this->statusMessage = 'Cart quantity updated.';
        $this->dispatch('cart-updated');
    }

    public function saveNote(int $itemId): void
    {
        $item = $this->findOwnedItem($itemId);

        $this->validate([
            "itemNotes.{$itemId}" => ['nullable', 'string', 'max:255'],
        ]);

        $note = trim((string) ($this->itemNotes[$itemId] ?? '')) ?: null;
        $item->update(['notes' => $note]);

        $this->errorMessage = null;
        $this->statusMessage = 'Item note saved.';
    }

    public function removeItem(int $itemId): void
    {
        $item = $this->findOwnedItem($itemId);
        $variantId = $item->product_variant_id;
        $removedId = (int) $item->id;
        $item->delete();
        unset($this->itemNotes[$itemId]);

        $this->selectedItemIds = array_values(array_filter(
            $this->selectedItemIds,
            fn (int $id): bool => $id !== $removedId
        ));
        session()->put(self::SELECTION_SESSION_KEY, $this->selectedItemIds);

        Cache::forget('seduh.catalogue.cart_membership');
        Cache::forget('seduh.variant.other_carts.'.$variantId);

        $this->errorMessage = null;
        $this->statusMessage = 'Item removed from cart.';
        $this->dispatch('cart-updated');
    }

    public function clearCart(): void
    {
        $cart = Cart::where('user_id', Auth::id())->first();

        if ($cart) {
            $variantIds = $cart->items()->pluck('product_variant_id')->all();
            $cart->items()->delete();
            Cache::forget('seduh.catalogue.cart_membership');
            foreach ($variantIds as $variantId) {
                Cache::forget('seduh.variant.other_carts.'.$variantId);
            }
        }

        $this->itemNotes = [];
        $this->selectedItemIds = [];
        session()->forget(self::SELECTION_SESSION_KEY);

        $this->errorMessage = null;
        $this->statusMessage = 'Your cart has been cleared.';
        $this->dispatch('cart-updated');
    }

    private function findOwnedItem(int $itemId): CartItem
    {
        return CartItem::query()
            ->with([
                'productVariant.product',
                'productVariant.optionValues',
                'productVariant.inventory',
                'productVariant.stockSource.inventory',
            ])
            ->whereKey($itemId)
            ->whereHas('cart', fn ($q) => $q->where('user_id', Auth::id()))
            ->firstOrFail();
    }

    private function isVariantSellable(?\App\Models\ProductVariant $variant): bool
    {
        return $variant !== null
            && ! $variant->trashed()
            && $variant->is_active
            && $variant->product !== null
            && ! $variant->product->trashed()
            && $variant->product->is_active;
    }

    public function render()
    {
        app(ExpiredOrderReleaser::class)->release();

        $cart = Cart::where('user_id', Auth::id())
            ->with([
                'items.productVariant.product.primaryImage',
                'items.productVariant.product.images',
                'items.productVariant.optionValues',
                'items.productVariant.inventory',
                'items.productVariant.stockSource.inventory',
            ])
            ->first();

        $rows = collect();
        $totalQty = 0;
        $selectedCount = 0;
        $selectedQty = 0;
        $selectedSubtotal = 0;
        $selectedWeightGrams = 0;
        $hasSelectedIssues = false;
        $sellableIds = [];

        if ($cart) {
            foreach ($cart->items as $ci) {
                if ($this->isVariantSellable($ci->productVariant)) {
                    $sellableIds[] = (int) $ci->id;
                }
            }

            $this->selectedItemIds = array_values(array_intersect(
                $sellableIds,
                array_map('intval', $this->selectedItemIds)
            ));
            $selectedLookup = array_flip($this->selectedItemIds);

            $selectedPoolBaseUsed = [];
            foreach ($cart->items as $ci) {
                $v = $ci->productVariant;
                if (isset($selectedLookup[(int) $ci->id]) && $this->isVariantSellable($v)) {
                    $pid = $v->effectiveStockVariantId();
                    $selectedPoolBaseUsed[$pid] = ($selectedPoolBaseUsed[$pid] ?? 0) + ($ci->quantity * $v->effectiveMultiplier());
                }
            }

            foreach ($cart->items as $item) {
                if (! array_key_exists($item->id, $this->itemNotes)) {
                    $this->itemNotes[$item->id] = $item->notes ?? '';
                }

                $variant = $item->productVariant;
                $product = $variant?->product;
                $sellable = $this->isVariantSellable($variant);
                $isSelected = $sellable && isset($selectedLookup[(int) $item->id]);
                $available = $variant?->available_stock ?? 0;
                $poolId = $variant?->effectiveStockVariantId();
                $poolAvailable = $variant?->effectiveInventory()?->available ?? 0;
                $selectedPoolTotalUsed = $poolId !== null ? ($selectedPoolBaseUsed[$poolId] ?? 0) : 0;
                $sharedPoolExceeded = $sellable && $isSelected && $selectedPoolTotalUsed > $poolAvailable;
                $exceedsStock = $sellable && ($available <= 0 || $item->quantity > $available || $sharedPoolExceeded);

                $price = $variant?->price ?? 0;
                $lineTotal = $price * $item->quantity;
                $totalQty += $item->quantity;

                if ($isSelected) {
                    $selectedCount++;
                    $selectedQty += $item->quantity;
                    $selectedSubtotal += $lineTotal;
                    $selectedWeightGrams += ($variant?->weight_grams ?? 0) * $item->quantity;
                    if ($exceedsStock) {
                        $hasSelectedIssues = true;
                    }
                }

                $image = $product?->primaryImage ?? $product?->images->first();
                $imageUrl = $image ? $image->url : asset('seduh-assets/seduh-pouch.jpg');

                $rows->push([
                    'item' => $item,
                    'variant' => $variant,
                    'product' => $product,
                    'image_url' => $imageUrl,
                    'sellable' => $sellable,
                    'selected' => $isSelected,
                    'available' => $available,
                    'exceeds_stock' => $exceedsStock,
                    'shared_pool_exceeded' => $sharedPoolExceeded && $item->quantity <= $available,
                    'line_total' => $lineTotal,
                ]);
            }
        } else {
            $this->selectedItemIds = [];
        }

        $sellableCount = count($sellableIds);
        $allSellableSelected = $sellableCount > 0 && count(array_diff($sellableIds, $this->selectedItemIds)) === 0;

        return view('livewire.customer.shopping-cart', [
            'rows' => $rows,
            'totalQty' => $totalQty,
            'selectedCount' => $selectedCount,
            'sellableCount' => $sellableCount,
            'allSellableSelected' => $allSellableSelected,
            'selectedQty' => $selectedQty,
            'selectedSubtotal' => $selectedSubtotal,
            'selectedWeightGrams' => $selectedWeightGrams,
            'hasSelectedIssues' => $hasSelectedIssues,
        ]);
    }
}
