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
    /** @var array<int, string> */
    public array $itemNotes = [];

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->syncItemNotes();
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
        $item->delete();
        unset($this->itemNotes[$itemId]);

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

    private function syncItemNotes(): void
    {
        $cart = Cart::where('user_id', Auth::id())->with('items')->first();

        if (! $cart) {
            $this->itemNotes = [];

            return;
        }

        foreach ($cart->items as $item) {
            $this->itemNotes[$item->id] = $item->notes ?? '';
        }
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
        $subtotal = 0;
        $totalQty = 0;
        $totalWeightGrams = 0;
        $hasIssues = false;

        if ($cart) {
            $poolBaseUsed = [];
            foreach ($cart->items as $ci) {
                $v = $ci->productVariant;
                if ($this->isVariantSellable($v)) {
                    $pid = $v->effectiveStockVariantId();
                    $poolBaseUsed[$pid] = ($poolBaseUsed[$pid] ?? 0) + ($ci->quantity * $v->effectiveMultiplier());
                }
            }

            foreach ($cart->items as $item) {
                if (! array_key_exists($item->id, $this->itemNotes)) {
                    $this->itemNotes[$item->id] = $item->notes ?? '';
                }

                $variant = $item->productVariant;
                $product = $variant?->product;
                $sellable = $this->isVariantSellable($variant);
                $available = $variant?->available_stock ?? 0;
                $poolId = $variant?->effectiveStockVariantId();
                $poolAvailable = $variant?->effectiveInventory()?->available ?? 0;
                $poolTotalUsed = $poolId !== null ? ($poolBaseUsed[$poolId] ?? 0) : 0;
                $sharedPoolExceeded = $sellable && $poolTotalUsed > $poolAvailable;
                $exceedsStock = $sellable && ($available <= 0 || $item->quantity > $available || $sharedPoolExceeded);

                if (! $sellable || $exceedsStock) {
                    $hasIssues = true;
                }

                $price = $variant?->price ?? 0;
                $lineTotal = $price * $item->quantity;
                $subtotal += $lineTotal;
                $totalQty += $item->quantity;
                $totalWeightGrams += ($variant?->weight_grams ?? 0) * $item->quantity;

                $image = $product?->primaryImage ?? $product?->images->first();
                $imageUrl = $image ? $image->url : asset('seduh-assets/seduh-pouch.jpg');

                $rows->push([
                    'item' => $item,
                    'variant' => $variant,
                    'product' => $product,
                    'image_url' => $imageUrl,
                    'sellable' => $sellable,
                    'available' => $available,
                    'exceeds_stock' => $exceedsStock,
                    'shared_pool_exceeded' => $sharedPoolExceeded && $item->quantity <= $available,
                    'line_total' => $lineTotal,
                ]);
            }
        }

        return view('livewire.customer.shopping-cart', [
            'rows' => $rows,
            'subtotal' => $subtotal,
            'totalQty' => $totalQty,
            'totalWeightGrams' => $totalWeightGrams,
            'hasIssues' => $hasIssues,
        ]);
    }
}