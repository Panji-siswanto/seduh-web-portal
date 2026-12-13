<?php

namespace App\Livewire\Customer;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Services\ExpiredOrderReleaser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class ProductDetail extends Component
{
    public Product $product;

    public ?int $selectedVariantId = null;

    public string $activeImageUrl = '';

    public int $quantity = 1;

    public string $notes = '';

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public ?string $stockWarning = null;

    public function mount(Product $product): void
    {
        abort_unless($product->is_active && ! $product->trashed(), 404);

        $this->product = $product->load([
            'category',
            'images',
            'primaryImage',
        ]);

        $this->reloadActiveVariants();

        $primary = $this->product->primaryImage ?? $this->product->images->first();
        $this->activeImageUrl = $primary ? $primary->url : asset('seduh-assets/seduh-pouch.jpg');

        $firstInStock = $this->product->variants->first(fn (ProductVariant $v) => $v->available_stock > 0);
        $this->selectedVariantId = $firstInStock?->id ?? $this->product->variants->first()?->id;
    }

    private function reloadActiveVariants(): void
    {
        $this->product->load([
            'variants' => fn ($q) => $q->where('is_active', true)
                ->with(['optionValues.optionType', 'inventory', 'stockSource.inventory'])
                ->orderBy('price')
                ->orderBy('id'),
        ]);
    }

    public function selectImage(string $url): void
    {
        $this->activeImageUrl = $url;
    }

    public function selectVariant(int $variantId): void
    {
        $exists = $this->product->variants->contains('id', $variantId);
        if (! $exists) {
            return;
        }

        $this->selectedVariantId = $variantId;
        $this->quantity = 1;
        $this->errorMessage = null;
        $this->statusMessage = null;
        $this->stockWarning = null;
    }

    public function incrementQty(): void
    {
        $variant = $this->selectedVariant;
        if (! $variant) {
            return;
        }

        $ctx = $this->computeVariantStockContext($variant);

        if ($ctx['available'] <= 0) {
            $this->stockWarning = 'This item is currently out of stock.';

            return;
        }

        if ($ctx['max_addable'] <= 0) {
            $this->stockWarning = $ctx['in_cart'] > 0
                ? "All {$ctx['available']} available unit(s) are already in your cart."
                : "Maximum shared stock already reserved in your cart ({$ctx['pool_available']} base cup(s) total).";

            return;
        }

        $cap = min(20, $ctx['max_addable']);

        if ($this->quantity >= $cap) {
            if ($ctx['max_addable'] < 20) {
                $this->stockWarning = $ctx['base_used_in_cart'] > 0
                    ? "Maximum stock reached — you can add at most {$ctx['max_addable']} more ({$ctx['available']} available in stock, some already in your cart)."
                    : "Maximum available stock reached ({$ctx['available']} left in stock).";
            } else {
                $this->stockWarning = 'Maximum 20 units per add.';
            }

            return;
        }

        $this->quantity++;
        $this->stockWarning = null;
    }

    public function decrementQty(): void
    {
        $this->quantity = max(1, $this->quantity - 1);
        $this->stockWarning = null;
    }

    public function getSelectedVariantProperty(): ?ProductVariant
    {
        if (! $this->selectedVariantId) {
            return null;
        }

        return $this->product->variants->firstWhere('id', $this->selectedVariantId);
    }

    public function addToCart(): void
    {
        $validated = $this->validate([
            'selectedVariantId' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $variant = ProductVariant::sellable()
            ->where('product_id', $this->product->id)
            ->with(['product', 'optionValues', 'inventory', 'stockSource.inventory'])
            ->find($validated['selectedVariantId']);

        if (! $variant) {
            $this->statusMessage = null;
            $this->errorMessage = 'Selected variant is unavailable.';

            return;
        }

        $ctx = $this->computeVariantStockContext($variant);
        $requestedQty = (int) $validated['quantity'];

        if ($ctx['available'] <= 0 || $requestedQty > $ctx['max_addable']) {
            $this->statusMessage = null;
            $message = $ctx['available'] <= 0
                ? "Sorry, {$variant->product->name} ({$variant->label}) is currently out of stock."
                : ($ctx['base_used_in_cart'] > 0
                    ? "Only {$ctx['max_addable']} more unit(s) can be added for {$variant->product->name} ({$variant->label}) — {$ctx['available']} available in stock and you already have items in your cart."
                    : "Only {$ctx['available']} unit(s) available for {$variant->product->name} ({$variant->label}).");

            $this->errorMessage = $message;
            $this->stockWarning = $message;

            return;
        }

        $cart = Cart::firstOrCreate(['user_id' => Auth::id()]);
        $existing = CartItem::where('cart_id', $cart->id)
            ->where('product_variant_id', $variant->id)
            ->first();

        $desiredQty = ($existing?->quantity ?? 0) + $requestedQty;
        $cleanNotes = trim($validated['notes'] ?? '') ?: null;

        if ($existing) {
            $existing->update([
                'quantity' => $desiredQty,
                'notes' => $cleanNotes ?? $existing->notes,
            ]);
        } else {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_variant_id' => $variant->id,
                'quantity' => $requestedQty,
                'notes' => $cleanNotes,
            ]);
        }

        Cache::forget('seduh.catalogue.cart_membership');
        Cache::forget('seduh.variant.other_carts.'.$variant->id);

        $this->quantity = 1;
        $this->notes = '';
        $this->errorMessage = null;
        $this->stockWarning = null;
        $this->statusMessage = "Added {$variant->product->name} ({$variant->label}) to your cart.";
        $this->dispatch('cart-updated');
    }

    /**
     * @return array{available: int, in_cart: int, base_used_in_cart: int, max_addable: int, multiplier: int, pool_available: int}
     */
    private function computeVariantStockContext(ProductVariant $variant): array
    {
        $poolId = $variant->effectiveStockVariantId();
        $multiplier = $variant->effectiveMultiplier();
        $poolAvailable = $variant->effectiveInventory()?->available ?? 0;
        $available = intdiv(max(0, $poolAvailable), $multiplier);

        $baseUsedInCart = 0;
        $sameVariantInCart = 0;

        $myCart = Cart::where('user_id', Auth::id())
            ->with('items.productVariant')
            ->first();

        if ($myCart) {
            foreach ($myCart->items as $ci) {
                $ciPoolId = $ci->productVariant?->effectiveStockVariantId() ?? $ci->product_variant_id;
                if ($ciPoolId === $poolId) {
                    $baseUsedInCart += $ci->quantity * ($ci->productVariant?->effectiveMultiplier() ?? 1);
                }
                if ($ci->product_variant_id === $variant->id) {
                    $sameVariantInCart += $ci->quantity;
                }
            }
        }

        $remainingBase = max(0, $poolAvailable - $baseUsedInCart);
        $maxAddable = intdiv($remainingBase, $multiplier);

        return [
            'available' => $available,
            'in_cart' => $sameVariantInCart,
            'base_used_in_cart' => $baseUsedInCart,
            'max_addable' => $maxAddable,
            'multiplier' => $multiplier,
            'pool_available' => $poolAvailable,
        ];
    }

    public function render()
    {
        app(ExpiredOrderReleaser::class)->release();
        $this->reloadActiveVariants();

        $selectedVariant = $this->selectedVariant;
        $selectedStockContext = $selectedVariant ? $this->computeVariantStockContext($selectedVariant) : null;
        $otherCartsCount = 0;

        if ($selectedVariant) {
            $cartIds = Cache::remember('seduh.variant.other_carts.'.$selectedVariant->id, 60, function () use ($selectedVariant): array {
                return CartItem::query()
                    ->where('product_variant_id', $selectedVariant->id)
                    ->distinct()
                    ->pluck('cart_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            });

            $myCartId = Cart::where('user_id', Auth::id())->value('id');
            $otherCartsCount = count(array_diff($cartIds, $myCartId ? [(int) $myCartId] : []));
        }

        $reviews = Review::published()
            ->with(['orderItem.order.user', 'orderItem.productVariant', 'product'])
            ->where(function ($query) {
                $query->where('product_id', $this->product->id)
                    ->orWhereHas('orderItem.productVariant', fn ($q) => $q->withTrashed()->where('product_id', $this->product->id));
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $averageRating = $reviews->isNotEmpty() ? round((float) $reviews->avg('rating'), 1) : null;

        return view('livewire.customer.product-detail', [
            'selectedVariant' => $selectedVariant,
            'selectedStockContext' => $selectedStockContext,
            'otherCartsCount' => $otherCartsCount,
            'reviews' => $reviews,
            'averageRating' => $averageRating,
        ]);
    }
}
