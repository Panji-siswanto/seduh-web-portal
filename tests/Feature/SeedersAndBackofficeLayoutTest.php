<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Banner;
use App\Models\Category;
use App\Models\City;
use App\Models\Faq;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Province;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\Content\FaqSeeder;
use Database\Seeders\Content\ReviewSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Users\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedersAndBackofficeLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_all_regions_demo_accounts_and_catalogue_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(38, Province::count());
        $this->assertSame(514, City::count());
        $this->assertSame(3, Category::count());
        $this->assertSame(3, Product::count());
        $this->assertSame(10, ProductVariant::count());
        $this->assertSame(10, Inventory::count());
        $this->assertSame(1, PickupPoint::count());
        $this->assertSame('BINUS Anggrek Campus - West Lobby Booth', PickupPoint::firstOrFail()->name);
        $this->assertSame(3, Banner::count());
        $this->assertSame(4, Faq::count());
        $this->assertSame(30, SiteSetting::count());
        $this->assertSame(3, Review::count());
        $this->assertDatabaseHas('reviews', ['reviewer_name' => 'Nelly']);
        $this->assertDatabaseHas('reviews', ['reviewer_name' => 'Student 1']);
        $this->assertDatabaseHas('reviews', ['reviewer_name' => 'Student 2']);
        $this->assertDatabaseMissing('reviews', ['reviewer_name' => 'Nadia Putri']);
        $this->assertDatabaseMissing('reviews', ['reviewer_name' => 'Bima Pratama']);
        $this->assertDatabaseMissing('reviews', ['reviewer_name' => 'Clara Wijaya']);
        $this->assertSame(0, Order::count());
        $this->assertSame(3, Voucher::count());
        $this->assertSame(2, Supplier::count());
        $this->assertSame(3, User::count());

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($manager->hasRole('manager'));
        $this->assertTrue($customer->hasRole('customer'));
        $this->assertCount(1, $customer->addresses);
    }

    public function test_admin_sees_full_unified_backoffice_sidebar_and_can_access_all_routes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        $response = $this->actingAs($admin)->get('/manage');

        $response->assertOk();
        $response->assertSee('Back-Office Overview');
        $response->assertSee('Operations');
        $response->assertSee('Administration');
        $response->assertSee('Inventory &amp; Stock', false);
        $response->assertSee('Website CMS');
        $response->assertSee('Promo Vouchers');
        $response->assertSee('Review Moderation');
        $response->assertSee('Users &amp; Roles', false);

        $this->actingAs($admin)->get('/manage/admin/catalogue')->assertOk();
        $this->actingAs($admin)->get('/manage/admin/cms')->assertOk();
        $this->actingAs($admin)->get('/manage/admin/vouchers')->assertOk();
        $this->actingAs($admin)->get('/manage/admin/reviews')->assertOk();
        $this->actingAs($admin)->get('/manage/admin/users')->assertOk();
        $this->actingAs($admin)->get('/manage/ops/inventory')->assertOk();
        $this->actingAs($admin)->get('/manage/ops/orders')->assertOk();
    }

    public function test_manager_sees_operations_sidebar_only_and_is_blocked_from_admin_routes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        $response = $this->actingAs($manager)->get('/manage');

        $response->assertOk();
        $response->assertSee('Operations');
        $response->assertSee('Inventory &amp; Stock', false);
        $response->assertSee('Order Queue');
        $response->assertSee('Contact Inbox');
        $response->assertDontSee('Administration');
        $response->assertDontSee('Website CMS');
        $response->assertDontSee('Promo Vouchers');
        $response->assertDontSee('Review Moderation');
        $response->assertDontSee('Users &amp; Roles', false);

        $this->actingAs($manager)->get('/manage/ops/inventory')->assertOk();
        $this->actingAs($manager)->get('/manage/ops/restocks')->assertOk();
        $this->actingAs($manager)->get('/manage/ops/orders')->assertOk();
        $this->actingAs($manager)->get('/manage/ops/shipments')->assertOk();
        $this->actingAs($manager)->get('/manage/ops/reports')->assertOk();
        $this->actingAs($manager)->get('/manage/ops/inbox')->assertOk();

        $this->actingAs($manager)->get('/manage/admin/catalogue')->assertForbidden();
        $this->actingAs($manager)->get('/manage/admin/cms')->assertForbidden();
        $this->actingAs($manager)->get('/manage/admin/vouchers')->assertForbidden();
        $this->actingAs($manager)->get('/manage/admin/reviews')->assertForbidden();
        $this->actingAs($manager)->get('/manage/admin/users')->assertForbidden();
    }

    public function test_customer_is_blocked_from_all_backoffice_routes_but_can_access_storefront(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->actingAs($customer)->get('/catalogue')->assertOk();
        $this->actingAs($customer)->get('/profile')->assertOk();

        $this->actingAs($customer)->get('/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/manage')->assertForbidden();
        $this->actingAs($customer)->get('/manage/ops/inventory')->assertForbidden();
        $this->actingAs($customer)->get('/manage/admin/cms')->assertForbidden();
    }

    public function test_navbar_shows_backoffice_link_only_to_staff(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->actingAs($admin)->get('/')->assertOk()->assertSee('Back-Office');
        $this->actingAs($customer)->get('/')->assertOk()->assertDontSee('Back-Office');
    }

    public function test_individual_folder_seeders_and_model_factories_work_independently(): void
    {
        $this->seed(DemoUserSeeder::class);
        $this->assertSame(3, User::count());
        $this->assertSame(0, Faq::count());

        $this->seed(FaqSeeder::class);
        $this->assertSame(4, Faq::count());

        $this->seed(ReviewSeeder::class);
        $this->assertSame(3, Review::count());

        $product = Product::factory()->featured()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $inventory = Inventory::factory()->lowStock()->create(['product_variant_id' => $variant->id]);
        $banner = Banner::factory()->hero()->create();
        $faq = Faq::factory()->create();
        $review = Review::factory()->featured()->create();
        $supplier = Supplier::factory()->create();
        $voucher = Voucher::factory()->fixedAmount(5000)->create();
        $pickupPoint = PickupPoint::factory()->create();
        $address = Address::factory()->defaultAddress()->create();

        $this->assertTrue($product->is_featured);
        $this->assertTrue($inventory->isLowStock());
        $this->assertNotNull($banner->id);
        $this->assertNotNull($faq->id);
        $this->assertTrue($review->is_featured);
        $this->assertNotNull($supplier->id);
        $this->assertSame(5000, $voucher->discount_value);
        $this->assertNotNull($pickupPoint->id);
        $this->assertTrue($address->is_default);
    }
}
