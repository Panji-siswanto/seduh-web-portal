<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Livewire\CatalogueBrowser;
use App\Livewire\Customer\ProductDetail;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerCatalogueAndProductDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_renders_live_database_products_and_hides_inactive_or_archived_items(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $archived = Product::where('slug', 'seduh-signature-cup')->firstOrFail();
        $archived->delete();

        $inactive = Product::where('slug', 'seduh-duo-bundling')->firstOrFail();
        $inactive->update(['is_active' => false]);

        $this->actingAs($customer)
            ->get('/catalogue')
            ->assertOk()
            ->assertSee('Seduh Latte Pouch')
            ->assertDontSee('Seduh Signature Cup')
            ->assertDontSee('Seduh Bundling (Duo Pack)');
    }

    public function test_catalogue_filters_by_database_category_slug_and_search_query(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        Livewire::actingAs($customer)
            ->test(CatalogueBrowser::class, ['fullMode' => true])
            ->call('setCategory', 'sachet-pouches')
            ->assertSee('Seduh Latte Pouch')
            ->assertDontSee('Seduh Signature Cup')
            ->call('setCategory', 'all')
            ->set('search', 'Signature')
            ->assertSee('Seduh Signature Cup')
            ->assertDontSee('Seduh Latte Pouch');
    }

    public function test_product_detail_displays_variants_other_carts_social_proof_and_published_reviews(): void
    {
        $this->seed(DatabaseSeeder::class);
        Cache::flush();

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $otherBuyer = User::factory()->create();
        $product = Product::where('slug', 'seduh-latte-pouch')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        $otherCart = Cart::create(['user_id' => $otherBuyer->id]);
        CartItem::create([
            'cart_id' => $otherCart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $order = Order::create([
            'order_number' => 'SDH-REV-001',
            'user_id' => $otherBuyer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::Finished,
            'subtotal' => 27000,
            'discount_total' => 0,
            'grand_total' => 27000,
            'placed_at' => now(),
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => $variant->price,
            'quantity' => 1,
        ]);

        Review::create([
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'comment' => 'Dissolves cleanly in hot water with rich Robusta aroma!',
            'is_published' => true,
            'is_featured' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('catalogue.show', $product->slug))
            ->assertOk()
            ->assertSee('Seduh Latte Pouch')
            ->assertSee('20-Bag Box / Normal')
            ->assertDontSee('SDH-POUCH-ORIG')
            ->assertSee('In 1 other cart')
            ->assertSee('Dissolves cleanly in hot water with rich Robusta aroma!');
    }

    public function test_archived_or_inactive_product_detail_returns_404(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $inactive = Product::where('slug', 'seduh-duo-bundling')->firstOrFail();
        $inactive->update(['is_active' => false]);

        $archived = Product::where('slug', 'seduh-signature-cup')->firstOrFail();
        $archived->delete();

        $this->actingAs($customer)->get('/catalogue/seduh-duo-bundling')->assertNotFound();
        $this->actingAs($customer)->get('/catalogue/seduh-signature-cup')->assertNotFound();
    }

    public function test_product_detail_adds_variant_to_persistent_cart_and_enforces_stock_limit(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $product = Product::where('slug', 'seduh-duo-bundling')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();

        // SDH-DUO-PACK shares SDH-CUP-ICED pool (2x); setting 12 base cups yields 6 Duo Packs available.
        $variant->effectiveInventory()->update(['quantity_on_hand' => 12, 'quantity_reserved' => 0]);

        Livewire::actingAs($customer)
            ->test(ProductDetail::class, ['product' => $product])
            ->set('selectedVariantId', $variant->id)
            ->set('quantity', 10)
            ->call('addToCart')
            ->assertSee('Only 6 unit(s) available')
            ->assertDontSee('SDH-DUO-PACK');

        $this->assertSame(0, CartItem::count());

        // Clicking + past available stock shows a live warning instead of silently failing.
        Livewire::actingAs($customer)
            ->test(ProductDetail::class, ['product' => $product])
            ->set('selectedVariantId', $variant->id)
            ->set('quantity', 6)
            ->call('incrementQty')
            ->assertSet('quantity', 6)
            ->assertSee('Maximum available stock reached (6 left in stock).');

        Livewire::actingAs($customer)
            ->test(ProductDetail::class, ['product' => $product])
            ->set('selectedVariantId', $variant->id)
            ->set('quantity', 2)
            ->set('notes', 'Less ice please')
            ->call('addToCart')
            ->assertHasNoErrors()
            ->assertDispatched('cart-updated');

        $cartItem = CartItem::firstOrFail();
        $this->assertSame($variant->id, $cartItem->product_variant_id);
        $this->assertSame(2, $cartItem->quantity);
        $this->assertSame('Less ice please', $cartItem->notes);
    }

    public function test_quick_inspect_modal_adds_selected_variant_to_persistent_cart(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-LESS')->firstOrFail();

        Livewire::actingAs($customer)
            ->test(CatalogueBrowser::class, ['fullMode' => true])
            ->call('inspectProduct', 'seduh-latte-pouch')
            ->set('selectedVariantId', $variant->id)
            ->set('selectedQuantity', 3)
            ->call('addToBag')
            ->assertDispatched('cart-updated')
            ->assertSee('Estimated Subtotal')
            ->assertSee('Rp 81.000');

        $this->assertDatabaseHas('cart_items', [
            'product_variant_id' => $variant->id,
            'quantity' => 3,
        ]);
    }
}