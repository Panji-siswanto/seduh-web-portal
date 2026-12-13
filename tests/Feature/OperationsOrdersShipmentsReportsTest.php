<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Livewire\Customer\CheckoutForm;
use App\Livewire\Operations\OrderQueueManager;
use App\Livewire\Operations\SalesSummaryReport;
use App\Livewire\Operations\ShipmentManager;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\PickupPoint;
use App\Models\ProductVariant;
use App\Models\Restock;
use App\Models\RestockItem;
use App\Models\Shipment;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OperationsOrdersShipmentsReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_shipments_and_reports_routes_enforce_operations_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        foreach (['/manage/ops/orders', '/manage/ops/shipments', '/manage/ops/reports'] as $uri) {
            $this->actingAs($manager)->get($uri)->assertOk()->assertDontSee('Scheduled for M3');
            $this->actingAs($admin)->get($uri)->assertOk()->assertDontSee('Scheduled for M3');
            $this->actingAs($customer)->get($uri)->assertForbidden();
        }
    }

    public function test_confirming_pending_order_as_paid_commits_reserved_stock_and_logs_history(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $pickup = PickupPoint::firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        $variant->inventory->update([
            'quantity_on_hand' => 20,
            'quantity_reserved' => 3,
        ]);

        $order = Order::create([
            'order_number' => 'SDH-20261207-1001',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'pickup_point_id' => $pickup->id,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 57000,
            'discount_total' => 0,
            'grand_total' => 57000,
            'placed_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => 19000,
            'unit_cost' => 9500,
            'quantity' => 3,
        ]);

        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('selectOrder', $order->id)
            ->set('targetStatus', OrderStatus::Paid->value)
            ->set('transitionNote', 'Verified bank transfer')
            ->call('transitionOrder')
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);

        $variant->inventory->refresh();
        $this->assertSame(17, $variant->inventory->quantity_on_hand);
        $this->assertSame(0, $variant->inventory->quantity_reserved);

        $movement = StockMovement::where('order_item_id', $item->id)->firstOrFail();
        $this->assertSame(StockMovementType::SaleOut, $movement->type);
        $this->assertSame(-3, $movement->quantity_change);

        $history = OrderStatusHistory::where('order_id', $order->id)->firstOrFail();
        $this->assertSame(OrderStatus::PendingPayment, $history->from_status);
        $this->assertSame(OrderStatus::Paid, $history->to_status);
        $this->assertSame($manager->id, $history->changed_by);
    }

    public function test_cancelling_pending_order_releases_reservation_without_deducting_on_hand(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        $variant->inventory->update([
            'quantity_on_hand' => 20,
            'quantity_reserved' => 4,
        ]);

        $order = Order::create([
            'order_number' => 'SDH-20261207-1002',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 76000,
            'discount_total' => 0,
            'grand_total' => 76000,
            'placed_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => 19000,
            'unit_cost' => 9500,
            'quantity' => 4,
        ]);

        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('selectOrder', $order->id)
            ->set('targetStatus', OrderStatus::Cancelled->value)
            ->call('transitionOrder')
            ->assertHasNoErrors();

        $variant->inventory->refresh();
        $this->assertSame(20, $variant->inventory->quantity_on_hand);
        $this->assertSame(0, $variant->inventory->quantity_reserved);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_cancelling_paid_order_restocks_via_return_in_and_invalid_transitions_are_blocked(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        $variant->inventory->update(['quantity_on_hand' => 15, 'quantity_reserved' => 0]);

        $order = Order::create([
            'order_number' => 'SDH-20261207-1003',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::Processing,
            'subtotal' => 38000,
            'discount_total' => 0,
            'grand_total' => 38000,
            'placed_at' => now(),
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => 19000,
            'unit_cost' => 9500,
            'quantity' => 2,
        ]);

        // Pickup order cannot transition to Shipped
        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('selectOrder', $order->id)
            ->set('targetStatus', OrderStatus::Shipped->value)
            ->call('transitionOrder')
            ->assertSee('not allowed');

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);

        // Cancelling Processing order returns 2 units to inventory
        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('selectOrder', $order->id)
            ->set('targetStatus', OrderStatus::Cancelled->value)
            ->call('transitionOrder')
            ->assertHasNoErrors();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(17, $variant->inventory->fresh()->quantity_on_hand);

        $movement = StockMovement::where('order_item_id', $item->id)->firstOrFail();
        $this->assertSame(StockMovementType::ReturnIn, $movement->type);
        $this->assertSame(2, $movement->quantity_change);
    }

    public function test_shipment_manager_requires_resi_before_dispatch_and_syncs_order_status(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $order = Order::create([
            'order_number' => 'SDH-20261207-1004',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Delivery,
            'status' => OrderStatus::Processing,
            'subtotal' => 45000,
            'discount_total' => 0,
            'grand_total' => 45000,
            'placed_at' => now(),
        ]);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'courier' => 'JNE',
            'service' => 'REG',
            'shipping_cost' => 11000,
            'recipient_name' => 'Seduh Customer',
            'recipient_phone' => '081200001111',
            'full_address' => 'Jl. Kebon Jeruk Raya No. 27, Jakarta Barat',
        ]);

        // Blocked without tracking number
        Livewire::actingAs($manager)
            ->test(ShipmentManager::class)
            ->call('markDispatched', $shipment->id)
            ->assertSee('tracking number');

        $this->assertNull($shipment->fresh()->shipped_at);

        // Update resi, dispatch, then mark delivered
        Livewire::actingAs($manager)
            ->test(ShipmentManager::class)
            ->call('openEditModal', $shipment->id)
            ->set('tracking_number', 'jne-88990011')
            ->call('saveShipment')
            ->assertHasNoErrors()
            ->call('markDispatched', $shipment->id)
            ->call('markDelivered', $shipment->id);

        $shipment->refresh();
        $order->refresh();

        $this->assertSame('JNE-88990011', $shipment->tracking_number);
        $this->assertNotNull($shipment->shipped_at);
        $this->assertNotNull($shipment->delivered_at);
        $this->assertSame(OrderStatus::Finished, $order->status);
        $this->assertSame(2, OrderStatusHistory::where('order_id', $order->id)->count());
    }

    public function test_sales_summary_report_computes_revenue_cogs_margin_and_excludes_unpaid_orders(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        $finishedOrder = Order::create([
            'order_number' => 'SDH-20261207-2001',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::Finished,
            'subtotal' => 76000,
            'discount_total' => 6000,
            'grand_total' => 70000,
            'placed_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $finishedOrder->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Seduh Latte Pouch',
            'variant_label' => '1 Pouch',
            'sku' => 'SDH-POUCH-ORIG',
            'unit_price' => 19000,
            'unit_cost' => 10000,
            'quantity' => 4,
        ]);

        $cancelledOrder = Order::create([
            'order_number' => 'SDH-20261207-2002',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::Cancelled,
            'subtotal' => 190000,
            'discount_total' => 0,
            'grand_total' => 190000,
            'placed_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $cancelledOrder->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Seduh Latte Pouch',
            'variant_label' => '1 Pouch',
            'sku' => 'SDH-POUCH-ORIG',
            'unit_price' => 19000,
            'unit_cost' => 10000,
            'quantity' => 10,
        ]);

        // Revenue = 70,000 | COGS = 4 * 10,000 = 40,000 | Margin = 30,000 | Discounts = 6,000
        Livewire::actingAs($manager)
            ->test(SalesSummaryReport::class)
            ->assertSee('Rp 70.000')
            ->assertSee('Rp 40.000')
            ->assertSee('Rp 30.000')
            ->assertSee('Rp 6.000')
            ->assertSee('SDH-20261207-2001')
            ->assertDontSee('SDH-20261207-2002');
    }

    public function test_manager_can_visit_all_five_operations_modules_and_remains_blocked_from_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        foreach ([
            '/manage/ops/inventory',
            '/manage/ops/restocks',
            '/manage/ops/orders',
            '/manage/ops/shipments',
            '/manage/ops/reports',
            '/manage/ops/inbox',
        ] as $opsRoute) {
            $this->actingAs($manager)->get($opsRoute)->assertOk();
        }

        $this->actingAs($manager)->get('/manage/admin/catalogue')->assertForbidden();
        $this->actingAs($manager)->get('/manage/admin/cms')->assertForbidden();
        $this->actingAs($manager)->get('/manage/admin/vouchers')->assertForbidden();
        $this->actingAs($manager)->get('/manage/admin/reviews')->assertForbidden();
        $this->actingAs($manager)->get('/manage/admin/users')->assertForbidden();
    }

    public function test_checkout_freezes_weighted_average_cost_across_restocks_and_multipliers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $pickup = PickupPoint::active()->firstOrFail();

        // OpeningRestockSeeder seeds SDH-CUP-ICED with 50 @ Rp 16.000.
        // Add a second batch of 50 @ Rp 14.000 -> WAC = (800,000 + 700,000) / 100 = Rp 15.000.
        $cupIced = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();
        $duoPack = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();

        $restock = Restock::create([
            'received_by' => $manager->id,
            'reference_no' => 'RST-WAC-TEST-01',
            'received_at' => now(),
        ]);

        RestockItem::create([
            'restock_id' => $restock->id,
            'product_variant_id' => $cupIced->id,
            'quantity' => 50,
            'unit_cost' => 14000,
        ]);

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $duoPack->id,
            'quantity' => 2,
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::where('user_id', $customer->id)->with('items')->latest('id')->firstOrFail();
        // Duo Pack uses stock_multiplier = 2 on SDH-CUP-ICED pool: 15,000 * 2 = 30,000 per Duo Pack.
        $this->assertSame(30000, $order->items->firstOrFail()->unit_cost);
    }

    public function test_financial_report_separates_shipping_tracks_restock_outflow_waste_and_inventory_valuation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $pouchOrig = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        // OpeningRestockSeeder seeds: 60*12,000 + 10*12,000 + 50*16,000 = 1,640,000.
        // Add a today restock of 10 x 12,000 = 120,000 for SDH-POUCH-ORIG so Today preset isolates it cleanly.
        $todayRestock = Restock::create([
            'received_by' => $manager->id,
            'reference_no' => 'RST-TODAY-FIN-01',
            'received_at' => now(),
        ]);

        RestockItem::create([
            'restock_id' => $todayRestock->id,
            'product_variant_id' => $pouchOrig->id,
            'quantity' => 10,
            'unit_cost' => 12000,
        ]);

        $pouchOrig->inventory->increment('quantity_on_hand', 10); // now 70 on hand -> asset = 70*12k + 10*12k + 50*16k = 1,760,000

        // Delivery order today: 2 pouches (subtotal 54,000) - discount 4,000 = net product 50,000 + shipping 12,000 = grand total 62,000
        $deliveryOrder = Order::create([
            'order_number' => 'SDH-FIN-DEL-01',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Delivery,
            'status' => OrderStatus::Finished,
            'subtotal' => 54000,
            'discount_total' => 4000,
            'grand_total' => 62000,
            'placed_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $deliveryOrder->id,
            'product_variant_id' => $pouchOrig->id,
            'product_name' => 'Seduh Latte Pouch',
            'variant_label' => '20-Bag Box / Normal',
            'sku' => 'SDH-POUCH-ORIG',
            'unit_price' => 27000,
            'unit_cost' => 12000,
            'quantity' => 2,
        ]);

        Shipment::create([
            'order_id' => $deliveryOrder->id,
            'courier' => 'JNE',
            'service' => 'REG',
            'shipping_cost' => 12000,
            'recipient_name' => 'Seduh Customer',
            'recipient_phone' => '081200001111',
            'full_address' => 'Jl. Kebon Jeruk Raya No. 27, Jakarta Barat',
        ]);

        // Waste movement today: -1 SDH-POUCH-ORIG @ Rp 12,000 WAC = Rp 12,000 waste loss
        StockMovement::create([
            'product_variant_id' => $pouchOrig->id,
            'type' => StockMovementType::Waste,
            'quantity_change' => -1,
            'performed_by' => $manager->id,
            'reason' => 'Damaged box during packing',
        ]);

        // Today window expected numbers:
        // P&L: Net Product = 50,000 | COGS = 24,000 | Gross Profit = 26,000 | Waste Loss = 12,000 | Operating Profit = 14,000
        // Cash Flow: Inflow = 62,000 | Outflow = 120,000 (restock) + 12,000 (courier) = 132,000 | Net Cash Flow = -70,000
        // Inventory Asset Value: Rp 1.760.000 (130 base units on hand) | Net Position = 1.690.000
        $component = Livewire::actingAs($manager)
            ->test(SalesSummaryReport::class)
            ->call('applyPreset', 'today')
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 24.000')
            ->assertSee('Rp 26.000')
            ->assertSee('Rp 14.000')
            ->assertSee('Rp 62.000')
            ->assertSee('Rp 132.000')
            ->assertSee('-Rp 70.000')
            ->assertSee('Rp 1.760.000')
            ->assertSee('RST-TODAY-FIN-01')
            ->assertSee('Period Total')
            ->assertSee('Financial Summary')
            ->assertSee('Rp 1.690.000')
            ->assertSee('3 units left')
            ->assertSee('41.7%');

        $csvExport = $component->call('exportCsv');
        $csvEffect = $csvExport->effects['download'] ?? null;
        $this->assertNotNull($csvEffect);
        $csvText = base64_decode((string) $csvEffect['content'], true);
        $this->assertIsString($csvText);
        $this->assertStringContainsString('"Net Product Sales (IDR)",50000', $csvText);
        $this->assertStringContainsString('"Waste Loss (IDR)",12000', $csvText);
        $this->assertStringContainsString('"Operating Profit (IDR)",14000', $csvText);
        $this->assertStringContainsString('"Restock Outflow (IDR)",120000', $csvText);
        $this->assertStringContainsString('"Net Cash Flow (IDR)",-70000', $csvText);
        $this->assertStringContainsString('RST-TODAY-FIN-01', $csvText);
        $this->assertStringContainsString('TOTAL,,,,,2,50000,12000,4000,62000,24000,26000', $csvText);
        $this->assertStringContainsString('TOTAL,,,,10,120000,', $csvText);
        $this->assertStringContainsString('"--- Financial Summary ---"', $csvText);
        $this->assertStringContainsString('"P&L Status",PROFIT', $csvText);
        $this->assertStringContainsString('"Net Position (IDR)",1690000', $csvText);
        $this->assertStringContainsString('"Cash To BEP (IDR)",70000', $csvText);
        $this->assertStringContainsString('"BEP Progress (%)",41.7', $csvText);
        $this->assertStringContainsString('"Units Left to BEP",3', $csvText);
        $this->assertStringNotContainsString('Conclusion Summary', $csvText);
    }

    public function test_fresh_seeded_report_with_zero_sales_shows_no_sales_status_and_bep_units_to_recover_opening_stock(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        // Opening stock: 50 cups @ 16k (800k / 20k = 40 units) + 60 orig pouch @ 12k (720k / 27k = 27 units) + 10 less pouch @ 12k (120k / 27k = 5 units) = 72 BEP units
        $component = Livewire::actingAs($manager)
            ->test(SalesSummaryReport::class)
            ->assertSee('Financial Summary')
            ->assertSee('-Rp 1.640.000')
            ->assertSee('Rp 1.640.000')
            ->assertSee('72 units left')
            ->assertSee('Need Rp 1.640.000 sales to recover restock cost')
            ->assertSee('40 units')
            ->assertSee('27 units')
            ->assertSee('5 units');

        $csvExport = $component->call('exportCsv');
        $csvEffect = $csvExport->effects['download'] ?? null;
        $this->assertNotNull($csvEffect);
        $csvText = base64_decode((string) $csvEffect['content'], true);
        $this->assertIsString($csvText);
        $this->assertStringContainsString('"P&L Status","NO SALES"', $csvText);
        $this->assertStringContainsString('"Cash Flow Status",STOCK-UP', $csvText);
        $this->assertStringContainsString('"Net Position (IDR)",0', $csvText);
        $this->assertStringContainsString('"Cash To BEP (IDR)",1640000', $csvText);
        $this->assertStringContainsString('"BEP Progress (%)",0.0', $csvText);
        $this->assertStringContainsString('"Units Left to BEP",72', $csvText);
    }
}