<?php

namespace App\Livewire;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ExpiredOrderReleaser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class CatalogueBrowser extends Component
{
    public bool $fullMode = false;

    public string $activeCategory = 'all';

    public string $search = '';

    public bool $showAuthModal = false;

    public ?array $selectedProduct = null;

    public ?int $selectedVariantId = null;

    public int $selectedQuantity = 1;

    public ?string $bagError = null;

    public ?string $stockWarning = null;

    private function hasDatabaseTables(): bool
    {
        return Schema::hasTable('products') && Schema::hasTable('product_variants');
    }

    public function getCategoriesProperty(): array
    {
        if (! $this->hasDatabaseTables()) {
            return [];
        }

        $categories = Category::active()
            ->whereHas('products', fn ($q) => $q->sellable()->whereHas('variants', fn ($vq) => $vq->where('is_active', true)))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Category $category): array => [
                $category->slug => (string) $category->localized('name'),
            ])
            ->all();

        if (count($categories) === 0) {
            return [];
        }

        return ['all' => __('seduh.catalogue.all_menu'), ...$categories];
    }

    public function getProductsProperty(): array
    {
        if (! $this->hasDatabaseTables()) {
            return [];
        }

        $cartMap = Cache::remember('seduh.catalogue.cart_membership', 60, function (): array {
            if (! Schema::hasTable('cart_items')) {
                return [];
            }

            $rows = CartItem::query()
                ->join('product_variants', 'product_variants.id', '=', 'cart_items.product_variant_id')
                ->select('product_variants.product_id', 'cart_items.cart_id')
                ->distinct()
                ->get();

            $map = [];
            foreach ($rows as $row) {
                $map[(int) $row->product_id][] = (int) $row->cart_id;
            }

            return $map;
        });

        $myCartId = (Auth::check() && Schema::hasTable('carts'))
            ? Cart::where('user_id', Auth::id())->value('id')
            : null;

        if (Schema::hasTable('orders')) {
            app(ExpiredOrderReleaser::class)->release();
        }

        $products = Product::sellable()
            ->with([
                'category',
                'primaryImage',
                'images',
                'variants' => fn ($q) => $q->where('is_active', true)
                    ->with(['optionValues', 'inventory', 'stockSource.inventory'])
                    ->orderBy('price')
                    ->orderBy('id'),
            ])
            ->whereHas('variants', fn ($q) => $q->where('is_active', true))
            ->when($this->activeCategory !== 'all', function ($query) {
                $query->whereHas('category', fn ($cq) => $cq->where('slug', $this->activeCategory));
            })
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('name_id', 'like', $term)
                        ->orWhere('short_description', 'like', $term)
                        ->orWhere('short_description_id', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('description_id', 'like', $term);
                });
            })
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->get();

        return $products->map(function (Product $product) use ($cartMap, $myCartId): array {
            $variants = $product->variants->map(function (ProductVariant $variant): array {
                $available = $variant->available_stock;

                return [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'label' => $variant->label,
                    'price' => $variant->price,
                    'price_display' => 'Rp '.number_format($variant->price, 0, ',', '.'),
                    'available' => $available,
                    'stock_pool_id' => $variant->effectiveStockVariantId(),
                    'stock_multiplier' => $variant->effectiveMultiplier(),
                    'weight_grams' => $variant->weight_grams,
                ];
            })->values()->all();

            $minPrice = collect($variants)->min('price') ?? 0;
            $totalAvailable = (int) collect($variants)
                ->groupBy('stock_pool_id')
                ->sum(fn ($group) => (int) $group->max('available'));
            $image = $product->primaryImage ?? $product->images->first();
            $imageUrl = $image ? $image->url : asset('seduh-assets/seduh-pouch.jpg');

            $cartIds = $cartMap[$product->id] ?? [];
            $otherCarts = count(array_diff($cartIds, $myCartId ? [(int) $myCartId] : []));

            $categoryLabel = $product->category?->localized('name');
            $shortDescription = $product->localized('short_description');
            $fullDescription = $product->localized('description');

            return [
                'id' => $product->id,
                'slug' => $product->slug,
                'name' => (string) $product->localized('name'),
                'subtitle' => $categoryLabel ?? __('seduh.catalogue.default_subtitle'),
                'category' => $product->category?->slug ?? 'all',
                'category_label' => $categoryLabel ?? __('seduh.catalogue.default_category_label'),
                'price' => $minPrice,
                'price_display' => 'Rp '.number_format($minPrice, 0, ',', '.'),
                'unit' => count($variants) > 1
                    ? __('seduh.catalogue.variant_plural', ['count' => count($variants)])
                    : ($variants[0]['label'] ?? __('seduh.catalogue.per_item')),
                'image_url' => $imageUrl,
                'badge' => $product->is_featured
                    ? __('seduh.catalogue.featured')
                    : ($totalAvailable <= 0 ? __('seduh.catalogue.sold_out') : __('seduh.catalogue.available')),
                'notes' => $shortDescription ?? '',
                'details' => $fullDescription ?? $shortDescription ?? '',
                'total_available' => $totalAvailable,
                'other_carts_count' => $otherCarts,
                'variants' => $variants,
            ];
        })->values()->all();
    }

    public function setCategory(string $category): void
    {
        $this->activeCategory = $category;
    }

    public function inspectProduct(string $slug): void
    {
        if (! Auth::check()) {
            $this->selectedProduct = null;
            $this->showAuthModal = true;

            return;
        }

        if (! Auth::user()?->hasVerifiedEmail()) {
            $this->redirectRoute('verification.notice');

            return;
        }

        $match = collect($this->products)->firstWhere('slug', $slug);
        if (! $match) {
            return;
        }

        $this->selectedProduct = $match;
        $this->selectedQuantity = 1;
        $this->bagError = null;
        $this->stockWarning = null;

        $firstInStock = collect($match['variants'])->first(fn (array $v) => $v['available'] > 0);
        $this->selectedVariantId = $firstInStock['id'] ?? ($match['variants'][0]['id'] ?? null);
    }

    public function updatedSelectedVariantId(): void
    {
        $this->selectedQuantity = 1;
        $this->stockWarning = null;
        $this->bagError = null;
    }

    public function closeModals(): void
    {
        $this->showAuthModal = false;
        $this->selectedProduct = null;
        $this->selectedVariantId = null;
        $this->bagError = null;
        $this->stockWarning = null;
    }

    public function incrementQty(): void
    {
        if (! $this->selectedVariantId) {
            return;
        }

        $variant = ProductVariant::sellable()
            ->with(['inventory', 'stockSource.inventory'])
            ->find($this->selectedVariantId);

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

        if ($this->selectedQuantity >= $cap) {
            $this->stockWarning = $ctx['max_addable'] < 20
                ? ($ctx['base_used_in_cart'] > 0
                    ? "Maximum stock reached — you can add at most {$ctx['max_addable']} more ({$ctx['available']} available in stock, some already in your cart)."
                    : "Maximum available stock reached ({$ctx['available']} left in stock).")
                : 'Maximum 20 units per add.';

            return;
        }

        $this->selectedQuantity++;
        $this->stockWarning = null;
    }

    public function decrementQty(): void
    {
        $this->selectedQuantity = max(1, $this->selectedQuantity - 1);
        $this->stockWarning = null;
    }

    public function addToBag(): void
    {
        if (! Auth::check() || ! $this->selectedProduct) {
            $this->showAuthModal = true;

            return;
        }

        if (! Auth::user()?->hasVerifiedEmail()) {
            $this->redirectRoute('verification.notice');

            return;
        }

        $variant = ProductVariant::sellable()
            ->with(['product', 'optionValues', 'inventory', 'stockSource.inventory'])
            ->find($this->selectedVariantId);

        if (! $variant) {
            $this->bagError = 'Selected variant is no longer available.';

            return;
        }

        $ctx = $this->computeVariantStockContext($variant);

        if ($ctx['available'] <= 0 || $this->selectedQuantity > $ctx['max_addable']) {
            $message = $ctx['available'] <= 0
                ? "Sorry, {$variant->product->name} ({$variant->label}) is currently out of stock."
                : ($ctx['base_used_in_cart'] > 0
                    ? "Only {$ctx['max_addable']} more unit(s) can be added for {$variant->product->name} ({$variant->label}) — {$ctx['available']} available in stock and you already have items in your cart."
                    : "Only {$ctx['available']} unit(s) currently available for {$variant->product->name} ({$variant->label}).");

            $this->bagError = $message;
            $this->stockWarning = $message;

            return;
        }

        $cart = Cart::firstOrCreate(['user_id' => Auth::id()]);
        $existingItem = CartItem::where('cart_id', $cart->id)
            ->where('product_variant_id', $variant->id)
            ->first();

        $newQty = ($existingItem?->quantity ?? 0) + $this->selectedQuantity;

        if ($existingItem) {
            $existingItem->update(['quantity' => $newQty]);
        } else {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_variant_id' => $variant->id,
                'quantity' => $this->selectedQuantity,
            ]);
        }

        Cache::forget('seduh.catalogue.cart_membership');
        Cache::forget('seduh.variant.other_carts.'.$variant->id);
        $this->dispatch('cart-updated');
        $this->selectedProduct = null;
        $this->selectedVariantId = null;
        $this->bagError = null;
        $this->stockWarning = null;
        session()->flash('bag_notice', 'Added to your Seduh cart! Proceed to Cart when ready to check out.');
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

        if (Auth::check() && Schema::hasTable('carts')) {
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

    public function removeFromBag(string $key): void
    {
        if (! $this->hasDatabaseTables() || ! Auth::check() || ! ctype_digit($key)) {
            return;
        }

        $cart = Cart::where('user_id', Auth::id())->first();
        if ($cart) {
            $variantId = $cart->items()->whereKey((int) $key)->value('product_variant_id');
            $cart->items()->whereKey((int) $key)->delete();
            Cache::forget('seduh.catalogue.cart_membership');
            if ($variantId) {
                Cache::forget('seduh.variant.other_carts.'.$variantId);
            }
            $this->dispatch('cart-updated');
        }
    }

    public function getBagItemsProperty(): array
    {
        if (! $this->hasDatabaseTables() || ! Auth::check() || ! Schema::hasTable('carts')) {
            return [];
        }

        $cart = Cart::where('user_id', Auth::id())
            ->with(['items.productVariant.product', 'items.productVariant.optionValues'])
            ->first();

        if (! $cart) {
            return [];
        }

        $rows = [];
        foreach ($cart->items as $item) {
            $rows[(string) $item->id] = [
                'name' => $item->productVariant?->product?->localized('name') ?? __('seduh.cart.archived_product'),
                'prep' => $item->productVariant?->label ?? $item->productVariant?->sku ?? 'Variant',
                'price' => $item->productVariant?->price ?? 0,
                'qty' => $item->quantity,
            ];
        }

        return $rows;
    }

    public function getBagTotalProperty(): int
    {
        return (int) collect($this->bagItems)->sum(fn (array $item) => $item['price'] * $item['qty']);
    }

    public function render()
    {
        return view('livewire.catalogue-browser');
    }
}