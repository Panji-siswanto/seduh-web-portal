<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Customer\CheckoutForm;
use App\Livewire\Customer\OrderHistory;
use App\Livewire\Customer\PublicOrderTracker;
use App\Livewire\Operations\OrderQueueManager;
use App\Livewire\Operations\SalesSummaryReport;
use App\Livewire\Operations\ShipmentManager;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PickupPoint;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\OrderFulfillmentUpdatedNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\PaymentConfirmedNotification;
use App\Services\MidtransGateway;
use App\Services\MidtransService;
use App\Services\OrderQrCodeService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class InvoicesQrTrackingEmailsCsvTest extends TestCase
{
    use RefreshDatabase;

    private function createPaidOrder(
        User $customer,
        FulfillmentMethod $method = FulfillmentMethod::Pickup,
        OrderStatus $status = OrderStatus::Paid,
    ): Order {
        $pickup = PickupPoint::active()->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        $order = Order::create([
            'order_number' => 'SDH-'.now()->format('Ymd').'-'.strtoupper(substr(md5((string) microtime(true).$customer->id.$method->value), 0, 4)),
            'user_id' => $customer->id,
            'fulfillment_method' => $method,
            'pickup_point_id' => $method === FulfillmentMethod::Pickup ? $pickup->id : null,
            'pickup_scheduled_at' => $method === FulfillmentMethod::Pickup ? now()->addHours(2) : null,
            'status' => $status,
            'subtotal' => 27000,
            'discount_total' => 0,
            'grand_total' => $method === FulfillmentMethod::Delivery ? 39000 : 27000,
            'customer_note' => 'SECRET-CUSTOMER-NOTE-991',
            'placed_at' => now()->subMinutes(10),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => 27000,
            'unit_cost' => 15000,
            'quantity' => 1,
        ]);

        if ($method === FulfillmentMethod::Delivery) {
            Shipment::create([
                'order_id' => $order->id,
                'courier' => 'JNE',
                'service' => 'REG',
                'tracking_number' => 'JNE-RESI-778899',
                'shipping_cost' => 12000,
                'recipient_name' => 'Secret Recipient Name',
                'recipient_phone' => '089912345678',
                'full_address' => 'Jl. Rahasia Tersembunyi No. 99, Kec. Kebon Jeruk, Kota Jakarta Barat, DKI Jakarta, 11530',
                'shipped_at' => $status === OrderStatus::Shipped ? now() : null,
            ]);
        }

        Payment::create([
            'order_id' => $order->id,
            'midtrans_order_id' => "{$order->order_number}-A1",
            'snap_token' => 'snap-token-invoice',
            'gross_amount' => $order->grand_total,
            'payment_type' => 'qris',
            'transaction_status' => PaymentStatus::Settlement,
            'paid_at' => now(),
        ]);

        return $order;
    }

    public function test_authorized_customer_and_staff_can_download_pdf_invoice_while_unauthorized_users_get_403(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');

        $order = $this->createPaidOrder($customer, FulfillmentMethod::Pickup, OrderStatus::ReadyForPickup);

        // Guest redirected to login
        $this->get(route('orders.invoice', $order->order_number))->assertRedirect(route('login'));

        // Different customer forbidden (403 IDOR guard)
        $this->actingAs($otherCustomer)
            ->get(route('orders.invoice', $order->order_number))
            ->assertForbidden();

        // Owner downloads valid PDF invoice
        $ownerResponse = $this->actingAs($customer)
            ->get(route('orders.invoice', $order->order_number));
        $ownerResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $ownerResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $ownerResponse->getContent());

        // Operations manager downloads valid PDF invoice
        $staffResponse = $this->actingAs($manager)
            ->get(route('orders.invoice', $order->order_number));
        $staffResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $staffResponse->getContent());

        // OrderHistory detail displays invoice download button & inline pickup QR code
        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('selectOrder', $order->id)
            ->assertSee('Download Invoice (PDF)')
            ->assertSee('Pickup QR Code');
    }

    public function test_operations_can_verify_and_complete_campus_pickup_via_qr_payload_or_code(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        $readyPickup = $this->createPaidOrder($customer, FulfillmentMethod::Pickup, OrderStatus::ReadyForPickup);
        $paidPickup = $this->createPaidOrder($customer, FulfillmentMethod::Pickup, OrderStatus::Paid);
        $deliveryOrder = $this->createPaidOrder($customer, FulfillmentMethod::Delivery, OrderStatus::Shipped);

        // Lookup with full QR payload string completes Ready for Pickup -> Finished
        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('openPickupModal')
            ->set('pickupLookupCode', "SEDUH-PICKUP:{$readyPickup->order_number}")
            ->call('lookupPickupOrder')
            ->assertSet('verifiedOrderId', $readyPickup->id)
            ->assertSee('Confirm Handover')
            ->call('completeVerifiedPickup')
            ->assertHasNoErrors()
            ->assertSee('Pickup verified');

        $this->assertSame(OrderStatus::Finished, $readyPickup->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $readyPickup->id,
            'from_status' => OrderStatus::ReadyForPickup->value,
            'to_status' => OrderStatus::Finished->value,
            'changed_by' => $manager->id,
        ]);

        // Paid-only pickup order cannot bypass preparation stage via QR completion
        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('openPickupModal')
            ->set('pickupLookupCode', $paidPickup->order_number)
            ->call('lookupPickupOrder')
            ->assertSet('verifiedOrderId', $paidPickup->id)
            ->call('completeVerifiedPickup')
            ->assertSee('Only orders in Ready for Pickup');

        $this->assertSame(OrderStatus::Paid, $paidPickup->fresh()->status);

        // Delivery order rejected from Campus Pickup handover
        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('openPickupModal')
            ->set('pickupLookupCode', $deliveryOrder->order_number)
            ->call('lookupPickupOrder')
            ->call('completeVerifiedPickup')
            ->assertSee('Courier Delivery order');
    }

    public function test_public_order_tracker_works_without_login_and_strictly_masks_pii(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $deliveryOrder = $this->createPaidOrder($customer, FulfillmentMethod::Delivery, OrderStatus::Shipped);

        $response = $this->get(route('track.show', $deliveryOrder->order_number));
        $response->assertOk()
            ->assertSee($deliveryOrder->order_number)
            ->assertSee('Shipped')
            ->assertSee('JNE-RESI-778899')
            ->assertSee('Kota Jakarta Barat, DKI Jakarta')
            ->assertDontSee('customer@seduh.test')
            ->assertDontSee('089912345678')
            ->assertDontSee('Secret Recipient Name')
            ->assertDontSee('Jl. Rahasia Tersembunyi No. 99')
            ->assertDontSee('SECRET-CUSTOMER-NOTE-991');

        // Also supports manual tracking input via Livewire (including pasted QR/URL format)
        $qrUrl = app(OrderQrCodeService::class)->payload($deliveryOrder);
        Livewire::test(PublicOrderTracker::class)
            ->set('orderCode', $qrUrl)
            ->call('track')
            ->assertSet('searchedCode', $deliveryOrder->order_number)
            ->assertSee('JNE-RESI-778899')
            ->assertDontSee('Jl. Rahasia Tersembunyi No. 99');
    }

    public function test_transactional_emails_fire_on_checkout_payment_settlement_and_fulfillment_updates(): void
    {
        Notification::fake();

        $this->seed(DatabaseSeeder::class);
        config([
            'midtrans.client_key' => 'SB-Mid-client-test-key',
            'midtrans.server_key' => 'SB-Mid-server-test-key',
            'midtrans.signature_secret_key' => 'SB-Mid-server-test-key',
            'midtrans.is_production' => false,
        ]);

        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')->once()->andReturn([
            'token' => 'snap-mail-test-1',
            'redirect_url' => null,
        ]);
        $this->app->instance(MidtransGateway::class, $mockGateway);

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

        // 1. Checkout -> OrderPlacedNotification
        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
        Notification::assertSentToTimes($customer, OrderPlacedNotification::class, 1);

        // 2. Midtrans Settlement Webhook (plus duplicate retry!) -> PaymentConfirmedNotification sent strictly ONCE
        $payment = $order->latestPayment()->firstOrFail();
        $gross = number_format((float) $payment->gross_amount, 2, '.', '');
        $sig = app(MidtransService::class)->computeSignature($payment->midtrans_order_id, '200', $gross);

        $webhookPayload = [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'transaction_id' => 'mid-mail-tx-1',
            'signature_key' => $sig,
        ];

        $this->postJson('/webhooks/midtrans', $webhookPayload)->assertOk();
        $this->postJson('/webhooks/midtrans', $webhookPayload)->assertOk();

        Notification::assertSentToTimes($customer, PaymentConfirmedNotification::class, 1);

        // 3. Operations moves Paid -> Processing -> ReadyForPickup -> OrderFulfillmentUpdatedNotification
        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('selectOrder', $order->id)
            ->set('targetStatus', OrderStatus::Processing->value)
            ->call('transitionOrder')
            ->set('targetStatus', OrderStatus::ReadyForPickup->value)
            ->call('transitionOrder')
            ->assertHasNoErrors();

        Notification::assertSentToTimes($customer, OrderFulfillmentUpdatedNotification::class, 1);

        // 4. Delivery order dispatch via ShipmentManager -> OrderFulfillmentUpdatedNotification
        $deliveryOrder = $this->createPaidOrder($customer, FulfillmentMethod::Delivery, OrderStatus::Processing);
        Livewire::actingAs($manager)
            ->test(ShipmentManager::class)
            ->call('markDispatched', $deliveryOrder->shipment->id)
            ->assertHasNoErrors();

        Notification::assertSentToTimes($customer, OrderFulfillmentUpdatedNotification::class, 2);
    }

    public function test_sales_summary_and_order_queue_export_filtered_utf8_csv_and_block_customers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        $finishedPickup = $this->createPaidOrder($customer, FulfillmentMethod::Pickup, OrderStatus::Finished);
        $paidDelivery = $this->createPaidOrder($customer, FulfillmentMethod::Delivery, OrderStatus::Paid);

        // Unauthorized customer blocked from SalesSummaryReport::exportCsv()
        Livewire::actingAs($customer)
            ->test(SalesSummaryReport::class)
            ->call('exportCsv')
            ->assertForbidden();

        // Sales Summary CSV with scope = 'finished' includes finished order only
        $salesComponent = Livewire::actingAs($manager)
            ->test(SalesSummaryReport::class)
            ->set('scope', 'finished')
            ->call('exportCsv');

        $salesCsv = $salesComponent->effects['download']['content'] ?? base64_decode((string) ($salesComponent->effects['download']['content'] ?? ''), true);
        $salesEffect = $salesComponent->effects['download'] ?? null;
        $this->assertNotNull($salesEffect);
        $this->assertStringContainsString('seduh-sales-summary-', (string) $salesEffect['name']);
        $salesContent = base64_decode((string) $salesEffect['content'], true);
        $this->assertIsString($salesContent);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $salesContent);
        $this->assertStringContainsString('Seduh Sales Summary Report', $salesContent);
        $this->assertStringContainsString($finishedPickup->order_number, $salesContent);
        $this->assertStringNotContainsString($paidDelivery->order_number, $salesContent);

        // Order Queue CSV with methodFilter = 'delivery' includes delivery order only
        $ordersComponent = Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->set('methodFilter', FulfillmentMethod::Delivery->value)
            ->call('exportCsv');

        $ordersEffect = $ordersComponent->effects['download'] ?? null;
        $this->assertNotNull($ordersEffect);
        $this->assertStringContainsString('seduh-orders-', (string) $ordersEffect['name']);
        $ordersContent = base64_decode((string) $ordersEffect['content'], true);
        $this->assertIsString($ordersContent);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $ordersContent);
        $this->assertStringContainsString($paidDelivery->order_number, $ordersContent);
        $this->assertStringContainsString('JNE-RESI-778899', $ordersContent);
        $this->assertStringNotContainsString($finishedPickup->order_number, $ordersContent);
    }

    public function test_campus_pickup_cannot_be_finished_without_matching_pickup_qr_verification(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        $orderA = $this->createPaidOrder($customer, FulfillmentMethod::Pickup, OrderStatus::ReadyForPickup);
        $orderB = $this->createPaidOrder($customer, FulfillmentMethod::Pickup, OrderStatus::ReadyForPickup);
        $deliveryShipped = $this->createPaidOrder($customer, FulfillmentMethod::Delivery, OrderStatus::Shipped);

        // Selecting Ready for Pickup shows Verify Pickup QR & Finish inside detail panel and blocks direct Finished transition
        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('selectOrder', $orderA->id)
            ->assertSee('Verify Pickup QR &amp; Finish', false)
            ->set('targetStatus', OrderStatus::Finished->value)
            ->call('transitionOrder')
            ->assertSee('must be verified via Verify Pickup QR');

        $this->assertSame(OrderStatus::ReadyForPickup, $orderA->fresh()->status);

        // Modal scoped to orderA rejects orderB's QR code, then accepts orderA's matching QR code
        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('selectOrder', $orderA->id)
            ->call('openPickupModal', $orderA->id)
            ->set('pickupLookupCode', "SEDUH-PICKUP:{$orderB->order_number}")
            ->call('lookupPickupOrder')
            ->assertSet('verifiedOrderId', null)
            ->assertSee("does not match selected order '{$orderA->order_number}'")
            ->set('pickupLookupCode', "SEDUH-PICKUP:{$orderA->order_number}")
            ->call('lookupPickupOrder')
            ->assertSet('verifiedOrderId', $orderA->id)
            ->call('completeVerifiedPickup')
            ->assertHasNoErrors();

        $this->assertSame(OrderStatus::Finished, $orderA->fresh()->status);
        $this->assertSame(OrderStatus::ReadyForPickup, $orderB->fresh()->status);

        // Courier Delivery Shipped -> Finished via transitionOrder continues working directly
        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('selectOrder', $deliveryShipped->id)
            ->set('targetStatus', OrderStatus::Finished->value)
            ->call('transitionOrder')
            ->assertHasNoErrors();

        $this->assertSame(OrderStatus::Finished, $deliveryShipped->fresh()->status);
    }

    public function test_order_status_history_display_note_normalizes_legacy_verbose_notes_on_tracking_views(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $order = $this->createPaidOrder($customer, FulfillmentMethod::Pickup, OrderStatus::Paid);

        $legacyPlaced = OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => null,
            'to_status' => OrderStatus::PendingPayment,
            'changed_by' => $customer->id,
            'note' => 'Order placed (30-minute stock reservation active).',
        ]);

        $legacyPaid = OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => OrderStatus::PendingPayment,
            'to_status' => OrderStatus::Paid,
            'changed_by' => null,
            'note' => 'Payment confirmed via Midtrans (QRIS · SDH-20261213-ABCD-A1).',
        ]);

        $this->assertSame('Order placed.', $legacyPlaced->displayNote());
        $this->assertSame('Payment confirmed via QRIS.', $legacyPaid->displayNote());

        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('selectOrder', $order->id)
            ->assertSee('Order placed.')
            ->assertSee('Payment confirmed via QRIS.')
            ->assertDontSee('30-minute stock reservation active');

        Livewire::test(PublicOrderTracker::class)
            ->set('orderCode', $order->order_number)
            ->call('track')
            ->assertSee('Order placed.')
            ->assertSee('Payment confirmed via QRIS.')
            ->assertDontSee('30-minute stock reservation active');
    }
}
