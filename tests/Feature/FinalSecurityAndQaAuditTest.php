<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\SettingType;
use App\Livewire\Admin\BannerManager;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\FaqManager;
use App\Livewire\Admin\PickupPointManager;
use App\Livewire\Admin\ReviewModerationManager;
use App\Livewire\Admin\VoucherManager;
use App\Livewire\ContactForm;
use App\Livewire\Customer\CheckoutForm;
use App\Livewire\Customer\OrderHistory;
use App\Livewire\Operations\StockMovementLedger;
use App\Livewire\Operations\SupplierManager;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\City;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class FinalSecurityAndQaAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_rbac_route_matrix_across_admin_and_operations_backoffice(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $adminOnlyRoutes = [
            '/manage/admin/catalogue',
            '/manage/admin/cms',
            '/manage/admin/users',
            '/manage/admin/vouchers',
            '/manage/admin/reviews',
        ];

        $sharedOpsRoutes = [
            '/manage',
            '/manage/ops/inventory',
            '/manage/ops/restocks',
            '/manage/ops/orders',
            '/manage/ops/shipments',
            '/manage/ops/reports',
            '/manage/ops/inbox',
        ];

        foreach (array_merge($adminOnlyRoutes, $sharedOpsRoutes) as $route) {
            $this->get($route)->assertRedirect(route('login'));
        }

        foreach (array_merge($adminOnlyRoutes, $sharedOpsRoutes) as $route) {
            $this->actingAs($customer)->get($route)->assertForbidden();
        }

        foreach ($adminOnlyRoutes as $route) {
            $this->actingAs($manager)->get($route)->assertForbidden();
            $this->actingAs($admin)->get($route)->assertOk();
        }

        foreach ($sharedOpsRoutes as $route) {
            $this->actingAs($manager)->get($route)->assertOk();
            $this->actingAs($admin)->get($route)->assertOk();
        }
    }

    public function test_livewire_backoffice_components_enforce_defense_in_depth_permission_guards(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        $adminComponents = [
            BannerManager::class,
            CategoryManager::class,
            FaqManager::class,
            PickupPointManager::class,
            ReviewModerationManager::class,
            VoucherManager::class,
        ];

        foreach ($adminComponents as $component) {
            Livewire::actingAs($customer)->test($component)->assertForbidden();
            Livewire::actingAs($manager)->test($component)->assertForbidden();
        }

        foreach ([SupplierManager::class, StockMovementLedger::class] as $opsComponent) {
            Livewire::actingAs($customer)->test($opsComponent)->assertForbidden();
        }
    }

    public function test_cross_customer_idor_protections_block_invoice_cancellation_and_foreign_addresses(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customerA = User::where('email', 'customer@seduh.test')->firstOrFail();
        $customerB = User::factory()->create(['email_verified_at' => now()]);
        $customerB->assignRole('customer');

        $addressA = $customerA->addresses()->firstOrFail();
        $city = City::firstOrFail();
        Address::create([
            'user_id' => $customerB->id,
            'city_id' => $city->id,
            'label' => 'Customer B Address',
            'recipient_name' => $customerB->name,
            'recipient_phone' => '081299990001',
            'street_line' => 'Jl. Kebon Jeruk Barat No. 88',
            'district' => 'Kebon Jeruk',
            'postal_code' => '11530',
            'is_default' => true,
        ]);

        $orderA = Order::create([
            'order_number' => 'SDH-IDOR-0001',
            'user_id' => $customerA->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 20000,
            'discount_total' => 0,
            'grand_total' => 20000,
            'placed_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        // 1. Cross-customer invoice download blocked
        $this->actingAs($customerB)
            ->get(route('orders.invoice', $orderA->order_number))
            ->assertForbidden();

        // 2. Cross-customer cancellation blocked cleanly
        Livewire::actingAs($customerB)
            ->test(OrderHistory::class)
            ->call('cancelUnpaidOrder', $orderA->id);

        $this->assertSame(OrderStatus::PendingPayment, $orderA->fresh()->status);

        // 3. Cross-customer address tampering in CheckoutForm blocked cleanly
        $variant = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();
        $cartB = Cart::create(['user_id' => $customerB->id]);
        CartItem::create([
            'cart_id' => $cartB->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $ordersBefore = Order::count();

        Livewire::actingAs($customerB)
            ->test(CheckoutForm::class)
            ->set('fulfillment_method', FulfillmentMethod::Delivery->value)
            ->set('address_id', (string) $addressA->id)
            ->set('courier', 'JNE')
            ->set('service', 'REG')
            ->call('placeOrder')
            ->assertHasErrors(['address_id']);

        $this->assertSame($ordersBefore, Order::count());
    }

    public function test_contact_form_rate_limiting_auth_throttles_and_strict_csrf_exclusion_scope(): void
    {
        $this->seed(DatabaseSeeder::class);
        RateLimiter::clear('contact-form:ip:127.0.0.1');

        for ($i = 1; $i <= 5; $i++) {
            Livewire::test(ContactForm::class)
                ->set('name', "Visitor {$i}")
                ->set('email', "visitor{$i}@seduh.test")
                ->set('topic', 'Product & Seaweed Sachet')
                ->set('message', 'Checking edible seaweed pouch availability for BiFest.')
                ->call('submit')
                ->assertHasNoErrors();
        }

        $this->assertSame(5, ContactMessage::count());

        Livewire::test(ContactForm::class)
            ->set('name', 'Spammer')
            ->set('email', 'spam@seduh.test')
            ->set('topic', 'Other')
            ->set('message', 'Sixth consecutive submission within one minute should fail.')
            ->call('submit')
            ->assertHasErrors(['message']);

        $this->assertSame(5, ContactMessage::count());

        // Verify throttle middleware presence on public & auth POST/GET endpoints
        $routes = Route::getRoutes();
        $postRegisterRoute = collect($routes->getRoutesByMethod()['POST'] ?? [])
            ->first(fn ($r): bool => $r->uri() === 'register');
        $this->assertNotNull($postRegisterRoute, 'POST register route missing.');
        $this->assertStringContainsString('throttle:', implode('|', $postRegisterRoute->gatherMiddleware()));

        foreach (['password.email', 'password.store', 'track.index', 'webhooks.midtrans'] as $routeName) {
            $route = $routes->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} missing.");
            $middleware = implode('|', $route->gatherMiddleware());
            $this->assertStringContainsString('throttle:', $middleware, "Route {$routeName} must be rate-limited.");
        }

        // Verify CSRF exclusion applies strictly to webhooks/midtrans only
        $bootstrapContent = file_get_contents(base_path('bootstrap/app.php'));
        $this->assertStringContainsString("validateCsrfTokens(except: [\n            'webhooks/midtrans',\n        ])", (string) $bootstrapContent);
    }

    public function test_site_settings_request_cache_eliminates_homepage_n_plus_one_queries_and_invalidates_on_save(): void
    {
        $this->seed(DatabaseSeeder::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get('/')->assertOk();

        $singleLookupQueries = collect(DB::getQueryLog())
            ->filter(fn (array $q): bool => str_contains(strtolower($q['query']), 'site_settings')
                && str_contains(strtolower($q['query']), 'where `site_settings`.`key`')
                && ! str_contains(strtolower($q['query']), 'information_schema'))
            ->count();

        $totalSettingQueries = collect(DB::getQueryLog())
            ->filter(fn (array $q): bool => str_contains(strtolower($q['query']), 'site_settings')
                && ! str_contains(strtolower($q['query']), 'information_schema'))
            ->count();

        $this->assertSame(0, $singleLookupQueries, 'Single-key site_settings N+1 lookups must be 0 on homepage.');
        $this->assertLessThanOrEqual(4, $totalSettingQueries, 'Homepage should read site_settings cleanly via request cache.');

        // Repeated reads on the same request trigger zero extra SQL queries
        DB::flushQueryLog();
        $this->assertNotNull(SiteSetting::getValue('store.name'));
        $this->assertNotNull(SiteSetting::getLocalizedValue('store.tagline'));
        $this->assertNotNull(SiteSetting::getValue('seo.og_image'));
        $this->assertCount(0, DB::getQueryLog());

        // Verify immediate invalidation when admin updates a setting
        SiteSetting::flushRequestCache();
        $setting = SiteSetting::updateOrCreate(
            ['key' => 'store.name'],
            ['value' => 'Seduh QA Updated', 'type' => SettingType::String, 'group' => 'general']
        );
        $this->assertSame('Seduh QA Updated', SiteSetting::getValue('store.name'));
        $this->assertNotNull($setting);
    }
}
