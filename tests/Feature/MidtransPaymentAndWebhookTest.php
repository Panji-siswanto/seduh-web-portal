<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Livewire\Customer\BagAndOrdersHub;
use App\Livewire\Customer\CheckoutForm;
use App\Livewire\Customer\OrderHistory;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentNotification;
use App\Models\PickupPoint;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\MidtransGateway;
use App\Services\MidtransService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class MidtransPaymentAndWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function configureSandboxCredentials(): void
    {
        config([
            'midtrans.client_key' => 'SB-Mid-client-test-key',
            'midtrans.server_key' => 'SB-Mid-server-test-key',
            'midtrans.signature_secret_key' => 'SB-Mid-server-test-key',
            'midtrans.is_production' => false,
        ]);
    }

    private function createPendingPickupOrderWithDuoPack(User $customer, int $qty = 1): array
    {
        $pickup = PickupPoint::active()->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();
        $poolInventory = $variant->effectiveInventory();
        $initialOnHand = $poolInventory->quantity_on_hand;

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => $qty, // 1 duo pack = 2 base cups
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();

        return [$order, $variant, $poolInventory, $initialOnHand];
    }

    public function test_checkout_generates_midtrans_snap_payment_with_balanced_item_details_and_reuses_token(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->configureSandboxCredentials();

        $capturedPayload = null;
        $callCount = 0;

        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')
            ->twice()
            ->andReturnUsing(function (array $params) use (&$capturedPayload, &$callCount) {
                $callCount++;
                $capturedPayload = $params;

                return [
                    'token' => "snap-token-attempt-{$callCount}",
                    'redirect_url' => "https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-attempt-{$callCount}",
                ];
            });
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $pickup = PickupPoint::active()->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2, // 54,000 - SEDUH10 (5,400) = 48,600
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Pickup->value)
            ->set('pickup_point_id', (string) $pickup->id)
            ->set('pickup_scheduled_at', now()->addHours(2)->format('Y-m-d\TH:i'))
            ->set('voucherCode', 'SEDUH10')
            ->call('applyVoucher')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::where('user_id', $customer->id)->with('latestPayment')->latest('id')->firstOrFail();

        $this->assertNotNull($order->latestPayment);
        $this->assertSame("{$order->order_number}-A1", $order->latestPayment->midtrans_order_id);
        $this->assertSame('snap-token-attempt-1', $order->latestPayment->snap_token);
        $this->assertSame(48600, $order->latestPayment->gross_amount);
        $this->assertSame(PaymentStatus::Pending, $order->latestPayment->transaction_status);

        // Verify item_details sum matches gross_amount cleanly (including negative voucher discount line).
        $this->assertNotNull($capturedPayload);
        $this->assertSame(48600, $capturedPayload['transaction_details']['gross_amount']);
        $sumItems = collect($capturedPayload['item_details'])->sum(fn ($row) => $row['price'] * $row['quantity']);
        $this->assertSame(48600, $sumItems);

        // Calling startPayment without force reuses existing valid Snap token (no extra API call).
        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('startPayment', $order->id)
            ->assertDispatched('midtrans-open-snap', token: 'snap-token-attempt-1', orderId: $order->id);

        $this->assertSame(1, $order->payments()->count());

        // Calling startPayment with forceNewAttempt=true creates attempt -A2.
        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('startPayment', $order->id, true)
            ->assertDispatched('midtrans-open-snap', token: 'snap-token-attempt-2', orderId: $order->id);

        $this->assertSame(2, $order->payments()->count());
        $this->assertSame("{$order->order_number}-A2", $order->latestPayment()->first()->midtrans_order_id);
    }

    public function test_valid_sha512_settlement_webhook_commits_reserved_stock_logs_audit_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->configureSandboxCredentials();

        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')->once()->andReturn([
            'token' => 'snap-token-qris-1',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-qris-1',
        ]);
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        [$order, $variant, $poolInventory, $initialOnHand] = $this->createPendingPickupOrderWithDuoPack($customer, 2); // 4 base units

        $payment = $order->latestPayment()->firstOrFail();
        $this->assertSame(4, $poolInventory->fresh()->quantity_reserved);

        $grossAmount = number_format((float) $payment->gross_amount, 2, '.', '');
        $signature = app(MidtransService::class)->computeSignature($payment->midtrans_order_id, '200', $grossAmount);

        $payload = [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'transaction_id' => 'midtrans-tx-998877',
            'signature_key' => $signature,
        ];

        $this->postJson('/webhooks/midtrans', $payload)
            ->assertOk()
            ->assertJson(['order_status' => OrderStatus::Paid->value]);

        $order->refresh();
        $payment->refresh();
        $poolInventory->refresh();

        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(PaymentStatus::Settlement, $payment->transaction_status);
        $this->assertSame('qris', $payment->payment_type);
        $this->assertSame('midtrans-tx-998877', $payment->transaction_id);
        $this->assertNotNull($payment->paid_at);

        // Shared-pool stock committed cleanly: 4 reserved -> 0, on_hand decremented by 4.
        $this->assertSame(0, $poolInventory->quantity_reserved);
        $this->assertSame($initialOnHand - 4, $poolInventory->quantity_on_hand);

        $saleMovements = StockMovement::where('type', StockMovementType::SaleOut)
            ->where('product_variant_id', $poolInventory->product_variant_id)
            ->where('quantity_change', -4)
            ->count();
        $this->assertSame(1, $saleMovements);

        $this->assertDatabaseHas('payment_notifications', [
            'payment_id' => $payment->id,
            'midtrans_order_id' => $payment->midtrans_order_id,
            'signature_valid' => true,
            'transaction_status' => 'settlement',
        ]);

        // Duplicate webhook retry must be 100% idempotent (no double stock deduction!).
        $this->postJson('/webhooks/midtrans', $payload)
            ->assertOk()
            ->assertJson(['order_status' => OrderStatus::Paid->value]);

        $this->assertSame($initialOnHand - 4, $poolInventory->fresh()->quantity_on_hand);
        $this->assertSame(2, PaymentNotification::where('payment_id', $payment->id)->count());
        $this->assertSame(1, StockMovement::where('type', StockMovementType::SaleOut)
            ->where('product_variant_id', $poolInventory->product_variant_id)
            ->where('quantity_change', -4)
            ->count());
    }

    public function test_invalid_sha512_webhook_signature_is_rejected_with_403_and_logged(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->configureSandboxCredentials();

        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')->once()->andReturn([
            'token' => 'snap-token-sig-test',
            'redirect_url' => null,
        ]);
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        [$order, , $poolInventory, $initialOnHand] = $this->createPendingPickupOrderWithDuoPack($customer, 1);
        $payment = $order->latestPayment()->firstOrFail();

        $this->postJson('/webhooks/midtrans', [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => number_format((float) $payment->gross_amount, 2, '.', ''),
            'transaction_status' => 'settlement',
            'signature_key' => str_repeat('a', 128),
        ])->assertForbidden();

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame($initialOnHand, $poolInventory->fresh()->quantity_on_hand);
        $this->assertSame(2, $poolInventory->fresh()->quantity_reserved);

        $this->assertDatabaseHas('payment_notifications', [
            'payment_id' => $payment->id,
            'signature_valid' => false,
        ]);
    }

    public function test_webhook_gross_amount_mismatch_is_rejected_with_422(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->configureSandboxCredentials();

        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')->once()->andReturn([
            'token' => 'snap-token-amt',
            'redirect_url' => null,
        ]);
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        [$order] = $this->createPendingPickupOrderWithDuoPack($customer, 1);
        $payment = $order->latestPayment()->firstOrFail();

        $tamperedAmount = '1000.00';
        $signature = app(MidtransService::class)->computeSignature($payment->midtrans_order_id, '200', $tamperedAmount);

        $this->postJson('/webhooks/midtrans', [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $tamperedAmount,
            'transaction_status' => 'settlement',
            'signature_key' => $signature,
        ])->assertUnprocessable();

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_expire_webhook_on_stale_attempt_does_not_expire_order_while_latest_attempt_does(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->configureSandboxCredentials();

        $attempt = 0;
        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')->twice()->andReturnUsing(function () use (&$attempt) {
            $attempt++;

            return ['token' => "snap-retry-{$attempt}", 'redirect_url' => null];
        });
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        [$order, , $poolInventory] = $this->createPendingPickupOrderWithDuoPack($customer, 1);

        $attempt1 = $order->latestPayment()->firstOrFail();
        $attempt2 = app(MidtransService::class)->createOrReusePayment($order->fresh(), forceNewAttempt: true);

        $grossAmount = number_format((float) $order->grand_total, 2, '.', '');
        $service = app(MidtransService::class);

        // Stale -A1 expiry should NOT kill the order while -A2 is active.
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $attempt1->midtrans_order_id,
            'status_code' => '202',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'expire',
            'signature_key' => $service->computeSignature($attempt1->midtrans_order_id, '202', $grossAmount),
        ])->assertOk();

        $this->assertSame(PaymentStatus::Expire, $attempt1->fresh()->transaction_status);
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame(2, $poolInventory->fresh()->quantity_reserved);

        // Latest -A2 expiry transitions order to Expired and releases reserved stock.
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $attempt2->midtrans_order_id,
            'status_code' => '202',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'expire',
            'signature_key' => $service->computeSignature($attempt2->midtrans_order_id, '202', $grossAmount),
        ])->assertOk();

        $this->assertSame(PaymentStatus::Expire, $attempt2->fresh()->transaction_status);
        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertSame(0, $poolInventory->fresh()->quantity_reserved);
    }

    public function test_capture_with_challenge_fraud_status_keeps_order_pending(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->configureSandboxCredentials();

        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')->once()->andReturn([
            'token' => 'snap-card-1',
            'redirect_url' => null,
        ]);
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        [$order] = $this->createPendingPickupOrderWithDuoPack($customer, 1);
        $payment = $order->latestPayment()->firstOrFail();

        $grossAmount = number_format((float) $payment->gross_amount, 2, '.', '');
        $signature = app(MidtransService::class)->computeSignature($payment->midtrans_order_id, '200', $grossAmount);

        $this->postJson('/webhooks/midtrans', [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
            'payment_type' => 'credit_card',
            'signature_key' => $signature,
        ])->assertOk();

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame('challenge', $payment->fresh()->fraud_status);
    }

    public function test_customer_check_payment_status_syncs_server_side_without_webhook(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->configureSandboxCredentials();

        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')->once()->andReturn([
            'token' => 'snap-sync-1',
            'redirect_url' => null,
        ]);
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        [$order, , $poolInventory, $initialOnHand] = $this->createPendingPickupOrderWithDuoPack($customer, 1);
        $payment = $order->latestPayment()->firstOrFail();

        $mockGateway->shouldReceive('getTransactionStatus')
            ->once()
            ->with($payment->midtrans_order_id)
            ->andReturn([
                'order_id' => $payment->midtrans_order_id,
                'status_code' => '200',
                'gross_amount' => number_format((float) $payment->gross_amount, 2, '.', ''),
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'payment_type' => 'gopay',
                'transaction_id' => 'midtrans-sync-tx-42',
            ]);

        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('checkPaymentStatus', $order->id)
            ->assertSee('Payment confirmed')
            ->assertDispatched('orders-updated');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame('gopay', $payment->fresh()->payment_type);
        $this->assertSame(0, $poolInventory->fresh()->quantity_reserved);
        $this->assertSame($initialOnHand - 2, $poolInventory->fresh()->quantity_on_hand);
    }

    public function test_local_dev_simulator_is_blocked_in_production_and_works_in_local_env(): void
    {
        $this->seed(DatabaseSeeder::class);
        config([
            'midtrans.client_key' => '',
            'midtrans.server_key' => '',
            'midtrans.signature_secret_key' => '',
            'midtrans.is_production' => false,
        ]);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        [$order, , $poolInventory, $initialOnHand] = $this->createPendingPickupOrderWithDuoPack($customer, 1);

        // In PHPUnit default env ('testing'), simulator must be blocked.
        $this->assertFalse(app(MidtransService::class)->canUseDevSimulator());
        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('simulateSandboxPayment', $order->id, 'settlement')
            ->assertSee('disabled in this environment');

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);

        // Switch app environment to 'local' while is_production=true -> STILL blocked!
        $this->app['env'] = 'local';
        config(['midtrans.is_production' => true]);
        $this->assertFalse(app(MidtransService::class)->canUseDevSimulator());

        // Local + non-production -> simulator works via full SHA-512 signed webhook pipeline!
        config(['midtrans.is_production' => false]);
        $this->assertTrue(app(MidtransService::class)->canUseDevSimulator());

        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('simulateSandboxPayment', $order->id, 'settlement')
            ->assertSee('Simulated Midtrans QRIS settlement')
            ->assertDispatched('orders-updated');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(0, $poolInventory->fresh()->quantity_reserved);
        $this->assertSame($initialOnHand - 2, $poolInventory->fresh()->quantity_on_hand);
        $this->assertDatabaseHas('payment_notifications', [
            'signature_valid' => true,
            'transaction_status' => 'settlement',
        ]);
    }

    public function test_release_expired_orders_marks_pending_midtrans_payments_expired(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->configureSandboxCredentials();

        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')->once()->andReturn([
            'token' => 'snap-exp-1',
            'redirect_url' => null,
        ]);
        $mockGateway->shouldReceive('cancelTransactionSilently')->once();
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        [$order, , $poolInventory] = $this->createPendingPickupOrderWithDuoPack($customer, 1);
        $payment = $order->latestPayment()->firstOrFail();

        $order->update(['expires_at' => now()->subMinutes(5)]);

        $this->artisan('orders:release-expired')->assertSuccessful();

        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Expire, $payment->fresh()->transaction_status);
        $this->assertSame(0, $poolInventory->fresh()->quantity_reserved);
    }

    public function test_webhook_uses_separate_signature_secret_key_when_configured(): void
    {
        $this->seed(DatabaseSeeder::class);
        config([
            'midtrans.client_key' => 'SB-Mid-client-test-key',
            'midtrans.server_key' => 'SB-Mid-server-api-only',
            'midtrans.signature_secret_key' => 'SB-Mid-sig-dedicated',
            'midtrans.is_production' => false,
        ]);

        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')->once()->andReturn([
            'token' => 'snap-sep-sig-1',
            'redirect_url' => null,
        ]);
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        [$order] = $this->createPendingPickupOrderWithDuoPack($customer, 1);
        $payment = $order->latestPayment()->firstOrFail();

        $grossAmount = number_format((float) $payment->gross_amount, 2, '.', '');
        $service = app(MidtransService::class);

        // Signature computed with API server_key instead of signature_secret_key must be rejected (403).
        $wrongSig = $service->computeSignature($payment->midtrans_order_id, '200', $grossAmount, 'SB-Mid-server-api-only');
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key' => $wrongSig,
        ])->assertForbidden();

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);

        // Signature computed with configured signature_secret_key succeeds (200) and settles order.
        $validSig = $service->computeSignature($payment->midtrans_order_id, '200', $grossAmount);
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'signature_key' => $validSig,
        ])->assertOk();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_viewing_orders_hub_automatically_expires_timed_out_pending_orders_and_releases_stock(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->configureSandboxCredentials();

        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')->once()->andReturn([
            'token' => 'snap-auto-exp-1',
            'redirect_url' => null,
        ]);
        $mockGateway->shouldReceive('cancelTransactionSilently')->once();
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        [$order, , $poolInventory] = $this->createPendingPickupOrderWithDuoPack($customer, 1);
        $payment = $order->latestPayment()->firstOrFail();

        $this->assertSame(2, $poolInventory->fresh()->quantity_reserved);

        // Simulate 30-minute hold elapsed without scheduler running yet.
        $order->update(['expires_at' => now()->subMinutes(5)]);

        Livewire::actingAs($customer)
            ->test(BagAndOrdersHub::class, ['initialStage' => 'all'])
            ->assertSee('Cancelled');

        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Expire, $payment->fresh()->transaction_status);
        $this->assertSame(0, $poolInventory->fresh()->quantity_reserved);

        // Calling livewire expiry action again is a safe no-op (no double stock release or extra cancel call).
        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('expireTimedOutOrders')
            ->assertHasNoErrors();

        $this->assertSame(0, $poolInventory->fresh()->quantity_reserved);
    }

    public function test_payment_required_box_switches_buttons_when_payment_is_ongoing_and_restarts_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->configureSandboxCredentials();

        $attempt = 0;
        $mockGateway = Mockery::mock(MidtransGateway::class);
        $mockGateway->shouldReceive('isConfigured')->andReturn(true);
        $mockGateway->shouldReceive('createSnapTransaction')
            ->twice()
            ->andReturnUsing(function () use (&$attempt) {
                $attempt++;

                return [
                    'token' => "snap-ongoing-{$attempt}",
                    'redirect_url' => "https://app.sandbox.midtrans.com/snap/v4/redirection/snap-ongoing-{$attempt}",
                ];
            });
        $mockGateway->shouldReceive('getTransactionStatus')
            ->twice()
            ->andThrow(new \RuntimeException('Midtrans API returned HTTP 404: Transaction doesn\'t exist.'));
        $mockGateway->shouldReceive('cancelTransactionSilently')
            ->once()
            ->with(Mockery::pattern('/-A1$/'));
        $this->app->instance(MidtransGateway::class, $mockGateway);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        [$order] = $this->createPendingPickupOrderWithDuoPack($customer, 1);
        $attempt1 = $order->latestPayment()->firstOrFail();

        // 1. Fresh pending order shows Pay Now + Check Status only (no Midtrans suffix, no Retry/Continue/Hosted link).
        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('selectOrder', $order->id)
            ->assertSee('Pay Now')
            ->assertSee('Check Status')
            ->assertDontSee('Pay Now (Midtrans)')
            ->assertDontSee('Continue Payment')
            ->assertDontSee('Restart Payment')
            ->assertDontSee('Retry New Attempt')
            ->assertDontSee('Open Hosted Page');

        // 2. Closing Snap before selecting a method triggers silent 404 sync: no error, remains non-ongoing.
        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('selectOrder', $order->id)
            ->call('syncPaymentAfterModalClose', $order->id)
            ->assertHasNoErrors()
            ->assertSee('Pay Now')
            ->assertDontSee('Continue Payment');

        $this->assertFalse($attempt1->fresh()->isOngoing());

        // 3. Selecting a payment method in Snap fires handleSnapPending -> payment becomes ongoing -> buttons switch!
        $component = Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('selectOrder', $order->id)
            ->call('handleSnapPending', $order->id, 'bank_transfer', 'tx-ongoing-100')
            ->assertSee('Continue Payment')
            ->assertSee('Restart Payment')
            ->assertSee('Check Status')
            ->assertSee('Ongoing')
            ->assertDontSee('Pay Now');

        $this->assertTrue($attempt1->fresh()->isOngoing());
        $this->assertSame('bank_transfer', $attempt1->fresh()->payment_type);

        // 4. Clicking Restart Payment cancels -A1 silently, creates fresh -A2, and resets buttons to Pay Now + Check Status.
        $component->call('startPayment', $order->id, true)
            ->assertDispatched('midtrans-open-snap', token: 'snap-ongoing-2', orderId: $order->id)
            ->assertSee('Pay Now')
            ->assertSee('Check Status')
            ->assertDontSee('Continue Payment')
            ->assertDontSee('Restart Payment');

        $attempt2 = $order->fresh()->latestPayment()->firstOrFail();
        $this->assertSame(PaymentStatus::Cancel, $attempt1->fresh()->transaction_status);
        $this->assertSame("{$order->order_number}-A2", $attempt2->midtrans_order_id);
        $this->assertFalse($attempt2->isOngoing());
    }
}
