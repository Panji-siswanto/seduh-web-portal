<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Livewire\Customer\CheckoutForm;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\City;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\MidtransGateway;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class DynamicShippingCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function createAddressInCity(User $user, string $cityExternalId, string $label, string $district, string $postalCode): Address
    {
        $city = City::where('external_id', $cityExternalId)->firstOrFail();

        return Address::create([
            'user_id' => $user->id,
            'city_id' => $city->id,
            'label' => $label,
            'recipient_name' => $user->name,
            'recipient_phone' => '081200000099',
            'street_line' => "Jl. Contoh No. 10 ({$label})",
            'district' => $district,
            'postal_code' => $postalCode,
            'is_default' => false,
        ]);
    }

    public function test_checkout_dynamically_recalculates_rates_by_address_and_auto_falls_back_outside_jabodetabek(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $binusAddress = $customer->addresses()->firstOrFail(); // 31.73 Kebon Jeruk 11530 -> Zone 0
        $tangselAddress = $this->createAddressInCity($customer, '36.74', 'BSD Office', 'Serpong', '15310'); // Zone 2
        $surabayaAddress = $this->createAddressInCity($customer, '35.78', 'Surabaya Home', 'Gubeng', '60281'); // Zone 4
        $jayapuraAddress = $this->createAddressInCity($customer, '91.71', 'Jayapura Campus', 'Abepura', '99351'); // Zone 7

        $variant = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail(); // 20,000 | 350g -> 1 kg
        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $component = Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Delivery->value)
            ->set('address_id', (string) $binusAddress->id)
            ->assertSee('BINUS Kampus Anggrek')
            ->assertViewHas('shippingCost', 9000)
            ->set('courier', 'GrabExpress')
            ->set('service', 'Same Day')
            ->assertViewHas('shippingCost', 12000)
            // Switch to Bodetabek (Zone 2): GrabExpress Same Day rises to 24,000
            ->set('address_id', (string) $tangselAddress->id)
            ->assertSet('courier', 'GrabExpress')
            ->assertSet('service', 'Same Day')
            ->assertViewHas('shippingCost', 24000)
            // Switch outside Jabodetabek (Zone 4 Surabaya): GrabExpress auto-falls back to JNE REG (22,000)
            ->set('address_id', (string) $surabayaAddress->id)
            ->assertSet('courier', 'JNE')
            ->assertSet('service', 'REG')
            ->assertViewHas('shippingCost', 22000)
            ->assertSee('Switched automatically');

        // Switch to Jayapura (Zone 7): JNE REG rises to 68,000
        $component->set('address_id', (string) $jayapuraAddress->id)
            ->assertSet('courier', 'JNE')
            ->assertSet('service', 'REG')
            ->assertViewHas('shippingCost', 68000);
    }

    public function test_place_order_rejects_unavailable_courier_for_outside_jabodetabek_address(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $surabayaAddress = $this->createAddressInCity($customer, '35.78', 'Surabaya Home', 'Gubeng', '60281');
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();
        $initialReserved = $variant->inventory->quantity_reserved;
        $ordersBefore = Order::count();

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        // Tamper test: force GrabExpress on Surabaya destination and placeOrder directly
        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Delivery->value)
            ->set('address_id', (string) $surabayaAddress->id)
            ->set('courier', 'GrabExpress')
            ->set('service', 'Same Day')
            ->call('placeOrder')
            ->assertSee('not available for the selected delivery address');

        $this->assertSame($ordersBefore, Order::count());
        $this->assertSame($initialReserved, $variant->inventory->fresh()->quantity_reserved);
    }

    public function test_multi_kg_weight_and_midtrans_payload_sync_with_dynamic_shipping_cost(): void
    {
        $this->seed(DatabaseSeeder::class);

        config([
            'midtrans.client_key' => 'SB-Mid-client-test-key',
            'midtrans.server_key' => 'SB-Mid-server-test-key',
            'midtrans.signature_secret_key' => 'SB-Mid-server-test-key',
            'midtrans.is_production' => false,
        ]);

        $capturedPayload = null;
        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')
            ->once()
            ->andReturnUsing(function (array $params) use (&$capturedPayload) {
                $capturedPayload = $params;

                return [
                    'token' => 'snap-token-shipping-weight',
                    'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-shipping-weight',
                ];
            });
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $surabayaAddress = $this->createAddressInCity($customer, '35.78', 'Surabaya Home', 'Gubeng', '60281');

        // 4 x SDH-DUO-PACK = 4 * 34,000 = 136,000 | 4 * 700g = 2,800g -> 3 billable kg
        // Zone 4 JNE REG for 3 kg = 22,000 + (3 - 1) * 20,000 = 62,000 | grand_total = 198,000
        $variant = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();
        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 4,
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Delivery->value)
            ->set('address_id', (string) $surabayaAddress->id)
            ->set('courier', 'JNE')
            ->set('service', 'REG')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::where('user_id', $customer->id)->with('shipment')->latest('id')->firstOrFail();
        $this->assertSame(136000, $order->subtotal);
        $this->assertSame(62000, $order->shipment->shipping_cost);
        $this->assertSame(198000, $order->grand_total);

        $this->assertNotNull($capturedPayload);
        $this->assertSame(198000, $capturedPayload['transaction_details']['gross_amount']);
        $shippingRow = collect($capturedPayload['item_details'])->firstWhere('id', 'SHIPPING-FEE');
        $this->assertNotNull($shippingRow);
        $this->assertSame(62000, $shippingRow['price']);

        $sumItems = collect($capturedPayload['item_details'])->sum(fn ($row) => $row['price'] * $row['quantity']);
        $this->assertSame(198000, $sumItems);
    }

    public function test_campus_pickup_remains_free_regardless_of_heavy_weight_or_distant_saved_address(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $this->createAddressInCity($customer, '91.71', 'Jayapura Dorm', 'Abepura', '99351');
        $pickup = PickupPoint::active()->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 3, // 102,000 subtotal
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->assertViewHas('shippingCost', 0)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::where('user_id', $customer->id)->with('shipment')->latest('id')->firstOrFail();
        $this->assertSame(102000, $order->grand_total);
        $this->assertNull($order->shipment);
    }
}
