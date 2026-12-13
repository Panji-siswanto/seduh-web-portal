<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Livewire\Customer\AddressBook;
use App\Livewire\Customer\CartBadge;
use App\Livewire\Customer\CheckoutForm;
use App\Livewire\Customer\ShoppingCart;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\City;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerCartAndAddressesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_and_addresses_routes_require_authentication(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/cart')->assertRedirect(route('login'));
        $this->get('/addresses')->assertRedirect(route('login'));

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->actingAs($customer)->get('/cart')->assertOk()->assertSee('Shopping Cart');
        $this->actingAs($customer)->get('/addresses')->assertOk()->assertSee('Saved Addresses');
    }

    public function test_customer_can_update_cart_quantities_notes_and_remove_items_with_stock_validation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();
        $variant->effectiveInventory()->update(['quantity_on_hand' => 4, 'quantity_reserved' => 0]);

        $cart = Cart::create(['user_id' => $customer->id]);
        $item = CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        Livewire::actingAs($customer)
            ->test(ShoppingCart::class)
            ->assertDontSee('SDH-DUO-PACK')
            ->call('incrementItem', $item->id)
            ->assertHasNoErrors()
            ->call('incrementItem', $item->id)
            ->assertSee('Only 2 unit(s) currently available');

        $this->assertSame(2, $item->fresh()->quantity);

        Livewire::actingAs($customer)
            ->test(ShoppingCart::class)
            ->set("itemNotes.{$item->id}", 'Extra cold please')
            ->call('saveNote', $item->id)
            ->call('decrementItem', $item->id);

        $item->refresh();
        $this->assertSame('Extra cold please', $item->notes);
        $this->assertSame(1, $item->quantity);

        Livewire::actingAs($customer)
            ->test(ShoppingCart::class)
            ->call('removeItem', $item->id);

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_cart_flags_archived_variant_and_clears_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-LESS')->firstOrFail();

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $variant->delete();

        Livewire::actingAs($customer)
            ->test(ShoppingCart::class)
            ->assertSee('Unavailable / Archived')
            ->call('clearCart')
            ->assertSee('Your Seduh Cart is Empty');

        $this->assertSame(0, CartItem::count());
    }

    public function test_customer_can_create_address_with_cascading_province_city_and_single_default(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $seededDefault = $customer->addresses()->where('is_default', true)->firstOrFail();
        $city = City::where('name', 'Bandung')->where('type', 'kota')->firstOrFail();

        Livewire::actingAs($customer)
            ->test(AddressBook::class)
            ->call('openCreateModal')
            ->set('label', 'Bandung Family Home')
            ->set('recipient_name', 'Panji Customer')
            ->set('recipient_phone', '081299998888')
            ->set('province_id', (string) $city->province_id)
            ->set('city_id', (string) $city->id)
            ->set('district', 'Coblong')
            ->set('postal_code', '40132')
            ->set('street_line', 'Jl. Dago Asri No. 12')
            ->set('is_default', true)
            ->call('save')
            ->assertHasNoErrors();

        $newAddress = Address::where('label', 'Bandung Family Home')->firstOrFail();
        $this->assertTrue($newAddress->is_default);
        $this->assertFalse($seededDefault->fresh()->is_default);
        $this->assertStringContainsString('Kec. Coblong', $newAddress->full_address);
    }

    public function test_deleting_default_address_promotes_remaining_address(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $seededDefault = $customer->addresses()->where('is_default', true)->firstOrFail();
        $city = City::firstOrFail();

        $backup = Address::create([
            'user_id' => $customer->id,
            'city_id' => $city->id,
            'label' => 'Campus Studio',
            'recipient_name' => 'Customer Seduh',
            'recipient_phone' => '081200009999',
            'street_line' => 'Jl. Syahdan No. 9',
            'district' => 'Palmerah',
            'postal_code' => '11480',
            'is_default' => false,
        ]);

        Livewire::actingAs($customer)
            ->test(AddressBook::class)
            ->call('deleteAddress', $seededDefault->id);

        $this->assertDatabaseMissing('addresses', ['id' => $seededDefault->id]);
        $this->assertTrue($backup->fresh()->is_default);
    }

    public function test_navbar_renders_live_cart_icon_badge_without_full_catalogue_button(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::firstOrFail();

        $this->actingAs($customer)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Full Catalogue')
            ->assertSee('Catalogue &amp; Shop', false)
            ->assertSee('aria-label="Shopping Cart (0)"', false);

        $component = Livewire::actingAs($customer)
            ->test(CartBadge::class)
            ->assertSet('count', 0)
            ->assertSee('aria-label="Shopping Cart (0)"', false);

        $cart = Cart::create(['user_id' => $customer->id]);
        $item = CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 3,
        ]);

        $component->dispatch('cart-updated')
            ->assertSet('count', 3)
            ->assertDispatched('cart-count-synced', count: 3)
            ->assertSee('aria-label="Shopping Cart (3)"', false);

        $item->delete();

        $component->dispatch('cart-updated')
            ->assertSet('count', 0)
            ->assertDispatched('cart-count-synced', count: 0);
    }

    public function test_customer_cannot_edit_or_delete_another_users_address(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $otherUser = User::factory()->create();
        $seededAddress = $customer->addresses()->firstOrFail();

        Livewire::actingAs($otherUser)
            ->test(AddressBook::class)
            ->call('deleteAddress', $seededAddress->id)
            ->assertSee('Address not found');

        $this->assertDatabaseHas('addresses', ['id' => $seededAddress->id]);
    }

    public function test_customer_can_select_specific_cart_items_and_partially_checkout_leaving_unselected_items_in_cart(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $pickup = PickupPoint::active()->firstOrFail();

        $pouch = ProductVariant::where('sku', 'SDH-POUCH-LESS')->firstOrFail();
        $cup = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();
        $duo = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();

        $cart = Cart::create(['user_id' => $customer->id]);
        $pouchItem = CartItem::create(['cart_id' => $cart->id, 'product_variant_id' => $pouch->id, 'quantity' => 3]); // 81,000
        $cupItem = CartItem::create(['cart_id' => $cart->id, 'product_variant_id' => $cup->id, 'quantity' => 1]);     // 20,000
        $duoItem = CartItem::create(['cart_id' => $cart->id, 'product_variant_id' => $duo->id, 'quantity' => 2]);     // 68,000

        // 1. Toggling one item unchecks ONLY that item; Select All toggles cleanly; 0 selected blocks checkout.
        Livewire::actingAs($customer)
            ->test(ShoppingCart::class)
            ->assertSet('selectedItemIds', [$pouchItem->id, $cupItem->id, $duoItem->id])
            ->assertSee('Rp 169.000')
            ->assertSee('Proceed to Checkout (3)')
            ->call('toggleItem', $duoItem->id)
            ->assertSet('selectedItemIds', [$pouchItem->id, $cupItem->id])
            ->assertSee('Rp 101.000')
            ->assertSee('Proceed to Checkout (2)')
            ->call('toggleSelectAll')
            ->assertSet('selectedItemIds', [$pouchItem->id, $cupItem->id, $duoItem->id])
            ->call('toggleSelectAll')
            ->assertSet('selectedItemIds', [])
            ->assertSee('Select Items to Checkout')
            ->call('proceedToCheckout')
            ->assertSee('Please select at least one item')
            ->call('toggleItem', $pouchItem->id)
            ->call('toggleItem', $cupItem->id)
            ->call('proceedToCheckout')
            ->assertRedirect(route('checkout', ['items' => "{$pouchItem->id},{$cupItem->id}"]));

        // 2. CheckoutForm creates an order ONLY for selected items & leaves the unselected Duo Pack in cart.
        Livewire::actingAs($customer)
            ->withQueryParams(['items' => "{$pouchItem->id},{$cupItem->id}"])
            ->test(CheckoutForm::class)
            ->assertSet('selectedItemIds', [$pouchItem->id, $cupItem->id])
            ->assertSee('1 unselected item(s) will stay in your cart')
            ->assertSee('Rp 101.000')
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::where('user_id', $customer->id)->with('items')->latest('id')->firstOrFail();
        $this->assertCount(2, $order->items);
        $this->assertSame(101000, $order->subtotal);
        $this->assertSame(101000, $order->grand_total);
        $this->assertSame(3, $pouch->inventory->fresh()->quantity_reserved);
        $this->assertSame(1, $cup->inventory->fresh()->quantity_reserved); // NOT 1 + (2 * 2) = 5

        $this->assertDatabaseMissing('cart_items', ['id' => $pouchItem->id]);
        $this->assertDatabaseMissing('cart_items', ['id' => $cupItem->id]);
        $this->assertDatabaseHas('cart_items', ['id' => $duoItem->id, 'quantity' => 2]);
    }
}