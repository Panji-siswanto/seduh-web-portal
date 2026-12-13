<?php

namespace Tests\Feature;

use App\Enums\ContactStatus;
use App\Enums\ContactTopic;
use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Customer\OrderHistory;
use App\Livewire\Operations\OrderQueueManager;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PickupPoint;
use App\Models\ProductVariant;
use App\Models\Restock;
use App\Models\RestockItem;
use App\Models\Review;
use App\Models\Shipment;
use App\Models\User;
use App\Services\BackofficeBadgeService;
use App\Services\MidtransService;
use Database\Seeders\Catalogue\DemoProductSeeder;
use Database\Seeders\Catalogue\LiveDemoPricingSeeder;
use Database\Seeders\Catalogue\ProductSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Operations\OpeningRestockSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class MidtransProductionAndPoliciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_legal_policy_pages_render_in_english_and_indonesian_and_are_linked_in_footer(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee(route('policy.terms'), false)
            ->assertSee(route('policy.privacy'), false)
            ->assertSee(route('policy.refund'), false);

        foreach ([
            '/terms' => 'Terms & Conditions',
            '/privacy' => 'Privacy Policy',
            '/refund-policy' => 'Refund & Cancellation Policy',
        ] as $url => $heading) {
            $this->get($url)
                ->assertOk()
                ->assertSee($heading)
                ->assertSee('BINUS Kampus Anggrek')
                ->assertSee('hello@seduh.test');
        }

        $this->withSession(['locale' => 'id'])
            ->get('/terms')
            ->assertOk()
            ->assertSee('Syarat & Ketentuan')
            ->assertSee('BINUS Kampus Anggrek');

        $this->withSession(['locale' => 'id'])
            ->get('/privacy')
            ->assertOk()
            ->assertSee('Kebijakan Privasi');

        $this->withSession(['locale' => 'id'])
            ->get('/refund-policy')
            ->assertOk()
            ->assertSee('Kebijakan Pengembalian Dana & Pembatalan');
    }

    public function test_midtrans_service_forwards_enabled_payments_and_switches_production_snap_js_url(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();

        $order = Order::create([
            'order_number' => 'SDH-PROD-0001',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 20000,
            'discount_total' => 0,
            'grand_total' => 20000,
            'placed_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => 20000,
            'quantity' => 1,
        ]);

        $order->load(['user.info', 'items', 'shipment']);

        config(['midtrans.enabled_payments' => ['qris', 'gopay']]);
        $midtrans = app(MidtransService::class);
        $payload = $midtrans->buildSnapPayload($order, 'SDH-PROD-0001-A1', 30);
        $this->assertSame(['qris', 'gopay'], $payload['enabled_payments'] ?? null);

        config(['midtrans.enabled_payments' => []]);
        $payloadAllChannels = $midtrans->buildSnapPayload($order, 'SDH-PROD-0001-A2', 30);
        $this->assertArrayNotHasKey('enabled_payments', $payloadAllChannels);

        config([
            'midtrans.client_key' => 'Mid-client-prod-test-key',
            'midtrans.is_production' => false,
        ]);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/snap.js', $midtrans->snapJsUrl());

        config(['midtrans.is_production' => true]);
        $this->assertSame('https://app.midtrans.com/snap/snap.js', $midtrans->snapJsUrl());

        $this->actingAs($customer)
            ->get('/orders')
            ->assertOk()
            ->assertSee('https://app.midtrans.com/snap/snap.js', false);
    }

    public function test_dev_simulator_is_blocked_whenever_production_env_or_midtrans_production_is_active(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $order = Order::create([
            'order_number' => 'SDH-SIM-GUARD',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 20000,
            'discount_total' => 0,
            'grand_total' => 20000,
            'placed_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        // Case 1: APP_ENV=production even with sandbox keys
        $this->app->detectEnvironment(fn () => 'production');
        config(['midtrans.is_production' => false]);
        $midtrans = app(MidtransService::class);
        $this->assertFalse($midtrans->canUseDevSimulator());

        // Case 2: APP_ENV=local with MIDTRANS_IS_PRODUCTION=true
        $this->app->detectEnvironment(fn () => 'local');
        config(['midtrans.is_production' => true]);
        $this->assertFalse($midtrans->canUseDevSimulator());

        $this->expectException(RuntimeException::class);
        $midtrans->simulateLocalWebhook($order);
    }

    public function test_live_demo_pricing_seeder_temporarily_lowers_prices_and_product_seeder_restores_them(): void
    {
        $this->seed(DatabaseSeeder::class);

        $openingCostFor = function (string $sku): int {
            $restockId = Restock::where('reference_no', 'RST-OPENING-001')->value('id');
            $variantId = ProductVariant::where('sku', $sku)->value('id');

            return (int) RestockItem::query()
                ->where('restock_id', $restockId)
                ->where('product_variant_id', $variantId)
                ->value('unit_cost');
        };

        $this->assertSame(20000, ProductVariant::where('sku', 'SDH-CUP-ICED')->value('price'));
        $this->assertSame(27000, ProductVariant::where('sku', 'SDH-POUCH-ORIG')->value('price'));
        $this->assertSame(34000, ProductVariant::where('sku', 'SDH-DUO-PACK')->value('price'));
        $this->assertSame(16000, $openingCostFor('SDH-CUP-ICED'));
        $this->assertSame(12000, $openingCostFor('SDH-POUCH-ORIG'));
        $this->assertSame(12000, $openingCostFor('SDH-POUCH-LESS'));

        $this->seed(DemoProductSeeder::class);

        $this->assertSame(1000, ProductVariant::where('sku', 'SDH-CUP-ICED')->value('price'));
        $this->assertSame(1500, ProductVariant::where('sku', 'SDH-POUCH-ORIG')->value('price'));
        $this->assertSame(2000, ProductVariant::where('sku', 'SDH-DUO-PACK')->value('price'));
        $this->assertSame(800, $openingCostFor('SDH-CUP-ICED'));
        $this->assertSame(600, $openingCostFor('SDH-POUCH-ORIG'));
        $this->assertSame(600, $openingCostFor('SDH-POUCH-LESS'));

        $this->seed(ProductSeeder::class);
        $this->seed(OpeningRestockSeeder::class);

        $this->assertSame(20000, ProductVariant::where('sku', 'SDH-CUP-ICED')->value('price'));
        $this->assertSame(27000, ProductVariant::where('sku', 'SDH-POUCH-ORIG')->value('price'));
        $this->assertSame(34000, ProductVariant::where('sku', 'SDH-DUO-PACK')->value('price'));
        $this->assertSame(16000, $openingCostFor('SDH-CUP-ICED'));
        $this->assertSame(12000, $openingCostFor('SDH-POUCH-ORIG'));
        $this->assertSame(12000, $openingCostFor('SDH-POUCH-LESS'));

        // Backward-compatible alias continues applying the same demo prices & scaled costs
        $this->seed(LiveDemoPricingSeeder::class);

        $this->assertSame(1000, ProductVariant::where('sku', 'SDH-CUP-ICED')->value('price'));
        $this->assertSame(1500, ProductVariant::where('sku', 'SDH-POUCH-ORIG')->value('price'));
        $this->assertSame(2000, ProductVariant::where('sku', 'SDH-DUO-PACK')->value('price'));
        $this->assertSame(800, $openingCostFor('SDH-CUP-ICED'));
        $this->assertSame(600, $openingCostFor('SDH-POUCH-ORIG'));
        $this->assertSame(600, $openingCostFor('SDH-POUCH-LESS'));
    }

    public function test_force_https_flag_forces_https_generated_urls_when_enabled(): void
    {
        config(['app.force_https' => true]);
        URL::forceScheme('https');

        try {
            $this->assertStringStartsWith('https://', route('policy.terms'));
        } finally {
            URL::forceScheme(null);
            config(['app.force_https' => false]);
        }
    }

    public function test_paid_wording_qr_zoom_camera_scanner_and_backoffice_sidebar_badges(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('Paid', PaymentStatus::Settlement->label());

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $pickup = PickupPoint::active()->firstOrFail();

        $paidOrder = Order::create([
            'order_number' => 'SDH-PAID-QR01',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'pickup_point_id' => $pickup->id,
            'pickup_scheduled_at' => now()->addHour(),
            'status' => OrderStatus::Paid,
            'subtotal' => 20000,
            'discount_total' => 0,
            'grand_total' => 20000,
            'placed_at' => now(),
        ]);

        Payment::create([
            'order_id' => $paidOrder->id,
            'midtrans_order_id' => 'SDH-PAID-QR01-A1',
            'gross_amount' => 20000,
            'payment_type' => 'qris',
            'transaction_status' => PaymentStatus::Settlement,
            'paid_at' => now(),
        ]);

        Shipment::create([
            'order_id' => Order::create([
                'order_number' => 'SDH-SHIP-0001',
                'user_id' => $customer->id,
                'fulfillment_method' => FulfillmentMethod::Delivery,
                'status' => OrderStatus::Processing,
                'subtotal' => 27000,
                'discount_total' => 0,
                'grand_total' => 36000,
                'placed_at' => now(),
            ])->id,
            'courier' => 'JNE',
            'service' => 'REG',
            'shipping_cost' => 9000,
            'recipient_name' => $customer->name,
            'recipient_phone' => '081200000003',
            'full_address' => 'Jl. Kebon Jeruk Raya, Jakarta Barat',
        ]);

        ContactMessage::create([
            'name' => 'BiFest Visitor',
            'email' => 'visitor@seduh.test',
            'topic' => ContactTopic::Product,
            'message' => 'Asking about pouch bundle.',
            'status' => ContactStatus::New,
        ]);

        $variant = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();
        Review::create([
            'product_id' => $variant->product_id,
            'reviewer_name' => 'Pending Tester',
            'rating' => 5,
            'comment' => 'Awaiting moderation.',
            'is_published' => false,
            'is_featured' => false,
        ]);

        // Customer order detail uses "Paid" instead of "Settled" and includes click-to-zoom QR modal
        Livewire::actingAs($customer)
            ->test(OrderHistory::class)
            ->call('selectOrder', $paidOrder->id)
            ->assertSee('Paid')
            ->assertDontSee('Settled')
            ->assertSee('Tap QR to enlarge')
            ->assertSee('qrZoomOpen = true');

        // Staff pickup verification modal exposes live camera scanner and image scan fallback
        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('openPickupModal')
            ->assertSee('Scan Camera')
            ->assertSee('Scan Image')
            ->assertSee('seduh-qr-reader');

        // Back-Office sidebar badge counts reflect active orders, shipments, inbox, and low stock
        $badges = app(BackofficeBadgeService::class)->countsFor($manager);
        $this->assertSame(2, $badges['orders']);
        $this->assertSame(1, $badges['shipments']);
        $this->assertSame(1, $badges['inbox']);
        $this->assertGreaterThanOrEqual(1, $badges['inventory']);

        $this->actingAs($manager)
            ->get('/manage/ops/orders')
            ->assertOk()
            ->assertSee('Order Queue');
    }
}
