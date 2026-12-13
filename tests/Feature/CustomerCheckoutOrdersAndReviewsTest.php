<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Livewire\Admin\ProductManager;
use App\Livewire\Admin\VariantManager;
use App\Livewire\Customer\CheckoutForm;
use App\Livewire\Customer\OrderHistory;
use App\Livewire\Customer\ProductDetail;
use App\Livewire\Operations\InventoryMonitor;
use App\Livewire\Operations\OrderQueueManager;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerCheckoutOrdersAndReviewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_and_orders_routes_require_authentication(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/checkout')->assertRedirect(route('login'));
        $this->get('/orders')->assertRedirect(route('login'));

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->actingAs($customer)->get('/checkout')->assertOk()->assertSee('Checkout');
        $this->actingAs($customer)->get('/orders')->assertOk()->assertSee('My Orders');
    }

    public function test_campus_pickup_checkout_with_voucher_reserves_stock_creates_order_and_clears_cart(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $pickup = PickupPoint::active()->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2, // 2 * 27,000 = 54,000 (qualifies for SEDUH10: 10% = 5,400)
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->set('voucherCode', 'seduh10')
            ->call('applyVoucher')
            ->assertSet('appliedVoucherCode', 'SEDUH10')
            ->assertSet('appliedDiscount', 5400)
            ->set('customer_note', 'Pickup after class')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(FulfillmentMethod::Pickup, $order->fulfillment_method);
        $this->assertSame(54000, $order->subtotal);
        $this->assertSame(5400, $order->discount_total);
        $this->assertSame(48600, $order->grand_total);
        $this->assertNotNull($order->expires_at);
        $this->assertCount(1, $order->items);
        $this->assertCount(1, $order->orderVouchers);
        $this->assertCount(1, $order->statusHistories);

        $this->assertSame(2, $variant->inventory->fresh()->quantity_reserved);
        $this->assertSame(0, CartItem::count());
    }

    public function test_delivery_checkout_creates_shipment_snapshot_with_shipping_cost_and_reserves_stock(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $address = $customer->addresses()->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1, // 20,000 + 9,000 Zone 0 JNE REG (Kebon Jeruk, 350g -> 1 kg) = 29,000
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Delivery->value)
            ->set('address_id', (string) $address->id)
            ->set('courier', 'JNE')
            ->set('service', 'REG')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::where('user_id', $customer->id)->with('shipment')->latest('id')->firstOrFail();
        $this->assertSame(FulfillmentMethod::Delivery, $order->fulfillment_method);
        $this->assertSame(29000, $order->grand_total);
        $this->assertNotNull($order->shipment);
        $this->assertSame('JNE', $order->shipment->courier);
        $this->assertSame(9000, $order->shipment->shipping_cost);
        $this->assertStringContainsString('Kebon Jeruk', $order->shipment->full_address);
        $this->assertSame(1, $variant->inventory->fresh()->quantity_reserved);
    }

    public function test_checkout_blocks_order_when_requested_quantity_exceeds_available_stock(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $pickup = PickupPoint::active()->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();
        $poolInventory = $variant->effectiveInventory();
        $poolInventory->update(['quantity_on_hand' => 4, 'quantity_reserved' => 1]);
        $ordersBefore = Order::count();

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 3,
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->call('placeOrder')
            ->assertSee('Insufficient stock')
            ->assertDontSee('SDH-DUO-PACK');

        $this->assertSame($ordersBefore, Order::count());
        $this->assertSame(1, $poolInventory->fresh()->quantity_reserved);
    }

    public function test_shared_stock_pool_reserves_deducts_and_releases_multiplied_base_units(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $pickup = PickupPoint::active()->firstOrFail();

        $cupIced = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();
        $cupHot = ProductVariant::where('sku', 'SDH-CUP-HOT')->firstOrFail();
        $duoPack = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();

        // Seeded Cup Pool starts at 50 cups -> 50 Hot/Iced cups and 25 Duo Packs.
        $this->assertSame(50, $cupIced->available_stock);
        $this->assertSame(50, $cupHot->available_stock);
        $this->assertSame(25, $duoPack->available_stock);

        $cart = Cart::create(['user_id' => $customer->id]);
        // 3 Hot Cups (3x1 = 3) + 4 Duo Packs (4x2 = 8) = 11 base cups reserved!
        CartItem::create(['cart_id' => $cart->id, 'product_variant_id' => $cupHot->id, 'quantity' => 3]);
        CartItem::create(['cart_id' => $cart->id, 'product_variant_id' => $duoPack->id, 'quantity' => 4]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->call('placeOrder')
            ->assertHasNoErrors();

        $pool = $cupIced->inventory->fresh();
        $this->assertSame(50, $pool->quantity_on_hand);
        $this->assertSame(11, $pool->quantity_reserved);
        $this->assertSame(39, $cupHot->fresh()->available_stock);
        $this->assertSame(19, $duoPack->fresh()->available_stock);

        // Manager marks order Paid -> deducts 11 base units from Cup Pool & clears reservation.
        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
        Livewire::actingAs($manager)
            ->test(\App\Livewire\Operations\OrderQueueManager::class)
            ->call('selectOrder', $order->id)
            ->set('targetStatus', OrderStatus::Paid->value)
            ->call('transitionOrder')
            ->assertHasNoErrors();

        $pool->refresh();
        $this->assertSame(39, $pool->quantity_on_hand);
        $this->assertSame(0, $pool->quantity_reserved);

        // Manager cancels paid order -> restores all 11 base units to Cup Pool.
        Livewire::actingAs($manager)
            ->test(\App\Livewire\Operations\OrderQueueManager::class)
            ->call('selectOrder', $order->id)
            ->set('targetStatus', OrderStatus::Cancelled->value)
            ->call('transitionOrder')
            ->assertHasNoErrors();

        $pool->refresh();
        $this->assertSame(50, $pool->quantity_on_hand);
        $this->assertSame(0, $pool->quantity_reserved);
    }

    public function test_release_expired_orders_command_expires_unpaid_orders_and_releases_reserved_stock(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();
        $variant->inventory->update(['quantity_on_hand' => 60, 'quantity_reserved' => 5]);

        $expiredOrder = Order::create([
            'order_number' => 'SDH-EXP-0001',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 135000,
            'discount_total' => 0,
            'grand_total' => 135000,
            'placed_at' => now()->subMinutes(45),
            'expires_at' => now()->subMinutes(15),
        ]);

        OrderItem::create([
            'order_id' => $expiredOrder->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => 27000,
            'quantity' => 5,
        ]);

        $this->artisan('orders:release-expired')
            ->expectsOutput('Released 1 expired order(s).')
            ->assertSuccessful();

        $this->assertSame(OrderStatus::Expired, $expiredOrder->fresh()->status);
        $this->assertSame(0, $variant->inventory->fresh()->quantity_reserved);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $expiredOrder->id,
            'to_status' => OrderStatus::Expired->value,
        ]);
    }

    public function test_customer_order_history_preserves_archived_product_details_and_allows_unpaid_cancellation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();
        $poolInventory = $variant->effectiveInventory();
        $poolInventory->update(['quantity_on_hand' => 10, 'quantity_reserved' => 4]);

        $order = Order::create([
            'order_number' => 'SDH-HIST-0001',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 68000,
            'discount_total' => 0,
            'grand_total' => 68000,
            'placed_at' => now(),
            'expires_at' => now()->addMinutes(25),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Seduh Bundling (Duo Pack)',
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => 34000,
            'quantity' => 2,
        ]);

        // Archive both variant and parent product after order placement
        $variant->delete();
        $variant->product->delete();

        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('selectOrder', $order->id)
            ->assertSee('Seduh Bundling (Duo Pack)')
            ->assertSee($variant->label)
            ->assertDontSee('SDH-DUO-PACK')
            ->call('cancelUnpaidOrder', $order->id)
            ->assertHasNoErrors();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(0, $poolInventory->fresh()->quantity_reserved);
    }

    public function test_customer_can_submit_verified_review_only_once_for_finished_order_item(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        $finishedOrder = Order::create([
            'order_number' => 'SDH-DONE-0001',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::Finished,
            'subtotal' => 27000,
            'discount_total' => 0,
            'grand_total' => 27000,
            'placed_at' => now()->subDay(),
        ]);

        $item = OrderItem::create([
            'order_id' => $finishedOrder->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Seduh Latte Pouch',
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => 27000,
            'quantity' => 1,
        ]);

        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('selectOrder', $finishedOrder->id)
            ->call('openReviewModal', $item->id)
            ->set('reviewRating', 5)
            ->set('reviewComment', 'Super smooth seaweed coffee pouch, zero plastic trash!')
            ->call('submitReview')
            ->assertHasNoErrors()
            ->call('openReviewModal', $item->id)
            ->assertSee('already reviewed');

        $review = Review::where('order_item_id', $item->id)->firstOrFail();
        $this->assertSame(5, $review->rating);
        $this->assertFalse($review->is_published);
        $this->assertFalse($review->is_featured);
        $this->assertSame(1, Review::where('order_item_id', $item->id)->count());
    }

    public function test_unified_bag_and_orders_hub_filters_by_stage_buttons_and_shows_live_counts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $pendingOrder = Order::create([
            'order_number' => 'SDH-STAGE-PEND',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 27000,
            'discount_total' => 0,
            'grand_total' => 27000,
            'placed_at' => now(),
        ]);

        $finishedOrder = Order::create([
            'order_number' => 'SDH-STAGE-DONE',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::Finished,
            'subtotal' => 20000,
            'discount_total' => 0,
            'grand_total' => 20000,
            'placed_at' => now()->subHour(),
        ]);

        $shippedOrder = Order::create([
            'order_number' => 'SDH-STAGE-SHIP',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Delivery,
            'status' => OrderStatus::Shipped,
            'subtotal' => 32000,
            'discount_total' => 0,
            'grand_total' => 32000,
            'placed_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($customer)
            ->get('/cart')
            ->assertOk()
            ->assertSee('Shopping Cart &amp; My Orders', false)
            ->assertSee('Pending Payment')
            ->assertSee('Ready / Shipped')
            ->assertSee('Finished');

        Livewire::actingAs($customer)
            ->test(\App\Livewire\Customer\BagAndOrdersHub::class, ['initialStage' => 'cart'])
            ->assertSet('stage', 'cart')
            ->assertSee('Seduh Latte Pouch')
            ->call('setStage', 'pending_payment')
            ->assertSet('stage', 'pending_payment')
            ->assertSee($pendingOrder->order_number)
            ->assertDontSee($finishedOrder->order_number)
            ->call('setStage', 'ready_shipped')
            ->assertSee($shippedOrder->order_number)
            ->assertDontSee($pendingOrder->order_number)
            ->call('setStage', 'finished')
            ->assertSee($finishedOrder->order_number)
            ->assertDontSee($shippedOrder->order_number);
    }

    public function test_editing_product_or_variant_price_preserves_pending_order_payment_total_and_applies_to_new_orders(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $pickup = PickupPoint::active()->firstOrFail();

        $cupProduct = Product::where('slug', 'seduh-signature-cup')->firstOrFail();
        $cupIced = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();
        $this->assertSame(20000, $cupIced->price);

        // 1. Customer places Order #1 at original price (2 x Rp 20.000 = Rp 40.000) -> Pending Payment.
        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $cupIced->id,
            'quantity' => 2,
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->call('placeOrder')
            ->assertHasNoErrors();

        $pendingOrder = Order::where('user_id', $customer->id)->with('items')->firstOrFail();
        $this->assertSame(OrderStatus::PendingPayment, $pendingOrder->status);
        $this->assertSame(40000, $pendingOrder->subtotal);
        $this->assertSame(40000, $pendingOrder->grand_total);
        $this->assertSame(20000, $pendingOrder->items->first()->unit_price);

        // 2. Admin edits Signature Cup price in ProductManager (Apply All -> Rp 25.000) and sees pending-order lock notice.
        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->call('openEditModal', $cupProduct->id)
            ->assertSet('editingPendingOrdersCount', 1)
            ->assertSee('pending payment order')
            ->set('bulkEditPrice', 25000)
            ->call('applyBulkVariantPrice')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('catalogue-updated');

        $this->assertSame(4, ProductVariant::where('product_id', $cupProduct->id)->where('price', 25000)->count());

        // VariantManager Edit modal also shows pending-order price-lock warning.
        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->call('openEditModal', $cupIced->id)
            ->assertSet('editingPendingOrdersCount', 1)
            ->assertSee('locked payment amount will stay at the pre-change price')
            ->set('price', 26000)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(26000, $cupIced->fresh()->price);

        // 3. Existing Pending Payment order STILL has its original pre-change Rp 40.000 total everywhere!
        $pendingOrder->refresh();
        $this->assertSame(40000, $pendingOrder->subtotal);
        $this->assertSame(40000, $pendingOrder->grand_total);
        $this->assertSame(20000, $pendingOrder->items()->firstOrFail()->unit_price);

        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('selectOrder', $pendingOrder->id)
            ->assertSee('Rp 40.000')
            ->assertDontSee('Rp 52.000');

        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('selectOrder', $pendingOrder->id)
            ->assertSee('Rp 40.000')
            ->set('targetStatus', OrderStatus::Paid->value)
            ->call('transitionOrder')
            ->assertHasNoErrors();

        $this->assertSame(40000, $pendingOrder->fresh()->grand_total);

        // 4. A brand-new order placed AFTER the price edit uses the new Rp 26.000 price.
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $cupIced->id,
            'quantity' => 1,
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->call('placeOrder')
            ->assertHasNoErrors();

        $newOrder = Order::where('user_id', $customer->id)->where('id', '!=', $pendingOrder->id)->with('items')->firstOrFail();
        $this->assertSame(26000, $newOrder->subtotal);
        $this->assertSame(26000, $newOrder->grand_total);
        $this->assertSame(26000, $newOrder->items->first()->unit_price);
    }

    public function test_campus_pickup_requires_pickup_date_and_time_while_delivery_does_not(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $pickup = PickupPoint::active()->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', '')
            ->call('placeOrder')
            ->assertHasErrors(['pickup_scheduled_at' => 'required']);

        $this->assertSame(0, Order::count());

        $scheduledAt = now()->addHours(3)->startOfMinute();

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', $scheduledAt->format('Y-m-d\TH:i'))
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
        $this->assertNotNull($order->pickup_scheduled_at);
        $this->assertSame($scheduledAt->format('Y-m-d H:i'), $order->pickup_scheduled_at->format('Y-m-d H:i'));

        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('selectOrder', $order->id)
            ->assertSee('Scheduled Pickup:');

        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('selectOrder', $order->id)
            ->assertSee('Scheduled Pickup:');
    }

    public function test_inventory_monitor_and_product_detail_release_expired_holds_and_reflect_live_stock(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-LESS')->with('product')->firstOrFail();
        $variant->inventory->update(['quantity_on_hand' => 10, 'quantity_reserved' => 6]);

        $expiredOrder = Order::create([
            'order_number' => 'SDH-SYNC-EXP1',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 162000,
            'discount_total' => 0,
            'grand_total' => 162000,
            'placed_at' => now()->subMinutes(40),
            'expires_at' => now()->subMinutes(5),
        ]);

        OrderItem::create([
            'order_id' => $expiredOrder->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => $variant->price,
            'quantity' => 6,
        ]);

        // 1. Rendering InventoryMonitor releases the expired hold and shows full 10 available immediately.
        Livewire::actingAs($manager)
            ->test(InventoryMonitor::class)
            ->assertSee('SDH-POUCH-LESS')
            ->assertDontSee('6 reserved');

        $this->assertSame(OrderStatus::Expired, $expiredOrder->fresh()->status);
        $this->assertSame(0, $variant->inventory->fresh()->quantity_reserved);
        $this->assertSame(10, $variant->fresh()->available_stock);

        // 2. Rendering ProductDetail sweeps another expired hold and reflects updated stock cleanly.
        $variant->inventory->update(['quantity_on_hand' => 10, 'quantity_reserved' => 4]);

        $expiredOrder2 = Order::create([
            'order_number' => 'SDH-SYNC-EXP2',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 108000,
            'discount_total' => 0,
            'grand_total' => 108000,
            'placed_at' => now()->subMinutes(40),
            'expires_at' => now()->subMinutes(2),
        ]);

        OrderItem::create([
            'order_id' => $expiredOrder2->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => $variant->price,
            'quantity' => 4,
        ]);

        Livewire::actingAs($customer)
            ->test(ProductDetail::class, ['product' => $variant->product])
            ->call('selectVariant', $variant->id)
            ->assertSee('10 left in stock');

        $this->assertSame(OrderStatus::Expired, $expiredOrder2->fresh()->status);
        $this->assertSame(10, $variant->inventory->fresh()->available);
    }
}