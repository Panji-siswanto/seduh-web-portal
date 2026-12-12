<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Livewire\Operations\OrderQueueManager;
use App\Livewire\Operations\SalesSummaryReport;
use App\Livewire\Operations\ShipmentManager;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\PickupPoint;
use App\Models\ProductVariant;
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
            '/manage/ops/vouchers',
            '/manage/ops/inbox',
            '/manage/ops/reviews',
        ] as $opsRoute) {
            $this->actingAs($manager)->get($opsRoute)->assertOk();
        }

        $this->actingAs($manager)->get('/manage/admin/catalogue')->assertForbidden();
        $this->actingAs($manager)->get('/manage/admin/cms')->assertForbidden();
        $this->actingAs($manager)->get('/manage/admin/users')->assertForbidden();
    }
}