<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class AcademicNoticeAndNoPlaceholdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_blade_view_contains_html_placeholder_attributes(): void
    {
        $viewsPath = resource_path('views');
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsPath));
        $violations = [];

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            if ($contents !== false && preg_match('/(?:^|[\s:])placeholder\s*=/i', $contents) === 1) {
                $violations[] = str_replace($viewsPath.DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        $this->assertSame([], $violations, 'Unexpected placeholder attributes found in Blade views: '.implode(', ', $violations));
    }

    public function test_academic_project_warning_renders_across_public_auth_checkout_and_orders_pages(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('University project — payments are live and charge real funds.')
            ->assertSee('No physical products will be delivered, and purchases are non-refundable.')
            ->assertDontSee('Academic Project');

        $this->get('/login')
            ->assertOk()
            ->assertSee('No physical products will be delivered, and purchases are non-refundable.');

        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();
        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Live Payment Notice')
            ->assertSee('Payments are live and charge real funds. No physical products will be delivered');

        $this->actingAs($customer)
            ->get('/orders')
            ->assertOk()
            ->assertSee('Payments are live and charge real funds. No physical products will be delivered, and purchases are non-refundable.');

        $this->withSession(['locale' => 'id'])
            ->get('/')
            ->assertOk()
            ->assertSee('Proyek tugas kuliah')
            ->assertSee('memotong dana asli');
    }
}
