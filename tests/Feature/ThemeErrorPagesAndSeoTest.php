<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class ThemeErrorPagesAndSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_theme_init_script_and_toggle_render_across_storefront_auth_and_backoffice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        foreach (['/', '/login'] as $publicUrl) {
            $this->get($publicUrl)
                ->assertOk()
                ->assertSee('seduh-theme', false)
                ->assertSee('prefers-color-scheme', false)
                ->assertSee('window.seduhToggleTheme', false);
        }

        $this->actingAs($admin)
            ->get('/manage')
            ->assertOk()
            ->assertSee('seduh-theme', false)
            ->assertSee('prefers-color-scheme', false)
            ->assertSee('window.seduhToggleTheme', false)
            ->assertSee('name="robots" content="noindex, nofollow"', false);

        // Theme switcher Blade component remains intact & ready when uncommented in layouts
        $toggleHtml = view('components.theme-switcher')->render();
        $this->assertStringContainsString('window.seduhToggleTheme()', $toggleHtml);
    }

    public function test_seo_opengraph_and_favicons_render_dynamically_on_homepage_and_product_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->withSession(['locale' => 'en'])
            ->get('/')
            ->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('Handcrafted Indonesian Robusta', false)
            ->assertSee('<meta property="og:locale" content="en_US"', false)
            ->assertSee('<meta property="og:image"', false)
            ->assertSee('seduh-assets/seduh-cup-balcony.jpg', false)
            ->assertSee('favicon.ico', false)
            ->assertSee('seduh-assets/seduh-logo.jpg', false);

        $this->withSession(['locale' => 'id'])
            ->get('/')
            ->assertOk()
            ->assertSee('Racikan kopi Robusta Indonesia', false)
            ->assertSee('<meta property="og:locale" content="id_ID"', false);

        $product = Product::where('slug', 'seduh-latte-pouch')->firstOrFail();
        $expectedImage = $product->primaryImage?->url ?? $product->images()->first()?->url;

        $this->actingAs($customer)
            ->withSession(['locale' => 'en'])
            ->get(route('catalogue.show', $product->slug))
            ->assertOk()
            ->assertSee('<title>'.$product->name.' — Seduh Catalogue</title>', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('<meta name="description" content="'.$product->short_description.'">', false)
            ->assertSee($expectedImage, false);

        $this->actingAs($customer)
            ->withSession(['locale' => 'id'])
            ->get(route('catalogue.show', $product->slug))
            ->assertOk()
            ->assertSee('<title>'.$product->localized('name').' — Katalog Seduh</title>', false)
            ->assertSee($product->short_description_id, false);
    }

    public function test_custom_branded_404_and_403_error_pages_render_bilingually(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->withSession(['locale' => 'en'])
            ->get('/this-seduh-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('Page Not Found')
            ->assertSee('Back to Home')
            ->assertSee('Browse Catalogue')
            ->assertSee('seduh-theme', false);

        $this->withSession(['locale' => 'id'])
            ->get('/this-seduh-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Beranda')
            ->assertSee('Lihat Katalog');

        $this->withCookie('seduh_locale', 'id')
            ->get('/this-another-missing-route')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan');

        $this->actingAs($customer)
            ->withSession(['locale' => 'en'])
            ->get('/manage/admin/cms')
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee('Access Restricted')
            ->assertSee('Back to Home');

        $this->actingAs($customer)
            ->withSession(['locale' => 'id'])
            ->get('/manage/admin/cms')
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee('Akses Dibatasi')
            ->assertSee('Kembali ke Beranda');
    }

    public function test_419_and_500_custom_error_views_render_cleanly_in_english_and_indonesian(): void
    {
        App::setLocale('en');
        $html419En = view('errors.419')->render();
        $html500En = view('errors.500')->render();

        $this->assertStringContainsString('419', $html419En);
        $this->assertStringContainsString('Session Expired', $html419En);
        $this->assertStringContainsString('Refresh Page', $html419En);
        $this->assertStringContainsString('500', $html500En);
        $this->assertStringContainsString('Server Error', $html500En);

        App::setLocale('id');
        $html419Id = view('errors.419')->render();
        $html500Id = view('errors.500')->render();

        $this->assertStringContainsString('Sesi Kedaluwarsa', $html419Id);
        $this->assertStringContainsString('Muat Ulang Halaman', $html419Id);
        $this->assertStringContainsString('Kesalahan Server', $html500Id);
    }

    public function test_site_setting_seeder_populates_seo_keys_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(32, SiteSetting::count());
        $this->assertNotNull(SiteSetting::find('seo.meta_description'));
        $this->assertNotNull(SiteSetting::find('seo.meta_description')?->value_id);
        $this->assertSame('seduh-assets/seduh-cup-balcony.jpg', SiteSetting::getValue('seo.og_image'));
    }
}
