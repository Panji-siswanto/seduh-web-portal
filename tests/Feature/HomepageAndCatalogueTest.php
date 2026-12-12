<?php

namespace Tests\Feature;

use App\Livewire\CatalogueBrowser;
use App\Livewire\ContactForm;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomepageAndCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_empty_state_when_database_has_no_content(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('No Company Profile Content Published Yet');
        $response->assertSee('Contact Seduh Team');
        $response->assertDontSee('Easier Way to Drink');
        $response->assertDontSee('id="about"', false);
        $response->assertDontSee('Explore Our Catalogue');
        $response->assertDontSee('How Seduh Works');
        $response->assertDontSee('id="shop"', false);
        $response->assertDontSee('id="reviews"', false);
        $response->assertDontSee('Frequently Asked Questions');
        $response->assertDontSee('Seduh Latte Pouch');
    }

    public function test_homepage_renders_all_required_sections_and_assets(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('No Company Profile Content Published Yet');
        $response->assertSee('SEDUH');
        $response->assertSee('Easier Way to Drink Coffee Milk.');
        $response->assertSee('About Seduh');
        $response->assertSee('Explore Our Catalogue');
        $response->assertSee('How Seduh Works');
        $response->assertSee('Customers Review');
        $response->assertSee('Super quick pickup at BINUS Anggrek West Lobby booth.');
        $response->assertSee('Frequently Asked Questions');
        $response->assertSee('Contact Seduh Team');
        $response->assertSee('Log in');
        $response->assertSee('Register');
        $response->assertSee('seduh-assets/seduh-logo.jpg');
    }

    public function test_guests_cannot_access_full_catalogue_or_shop_routes(): void
    {
        $this->get('/catalogue')->assertRedirect(route('login'));
        $this->get('/shop')->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_access_catalogue_and_shop(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/catalogue')
            ->assertOk()
            ->assertSee('Seduh Menu');

        $this->actingAs($user)
            ->get('/shop')
            ->assertOk()
            ->assertSee('Seduh Latte Pouch');
    }

    public function test_guest_clicking_product_in_catalogue_triggers_auth_modal(): void
    {
        $this->seed(DatabaseSeeder::class);

        Livewire::test(CatalogueBrowser::class)
            ->call('inspectProduct', 'seduh-latte-pouch')
            ->assertSet('showAuthModal', true)
            ->assertSet('selectedProduct', null)
            ->assertSee('Sign in to Continue');
    }

    public function test_authenticated_user_can_filter_and_inspect_catalogue_product(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(CatalogueBrowser::class, ['fullMode' => true])
            ->call('setCategory', 'sachet-pouches')
            ->assertSee('Seduh Latte Pouch')
            ->call('inspectProduct', 'seduh-latte-pouch')
            ->assertSet('showAuthModal', false)
            ->assertNotSet('selectedProduct', null)
            ->call('addToBag')
            ->assertSee('Estimated Subtotal');
    }

    public function test_livewire_contact_form_validates_and_submits(): void
    {
        Livewire::test(ContactForm::class)
            ->set('name', 'Panji')
            ->set('email', 'panji@binus.ac.id')
            ->set('topic', 'Campus Pick-Up / BiFest Booth')
            ->set('message', 'Hello Seduh team, can I pre-order 5 pouches for BiFest?')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('submitted', true)
            ->assertSee('Message Received');
    }

    public function test_homepage_reviews_scroll_horizontally_and_cap_at_two_rows_once_six_or_more_exist(): void
    {
        $this->seed(DatabaseSeeder::class);

        // With 3 seeded reviews (< 6), Section 6 renders strictly 1 horizontal row and uses Nelly.
        $this->get('/')
            ->assertOk()
            ->assertSee('Nelly')
            ->assertDontSee('Nadia Putri')
            ->assertSee('grid-rows-1', false)
            ->assertDontSee('grid-rows-2', false);

        // Once 6+ featured reviews exist, Section 6 switches to 2 horizontal scrollable rows (max 2 rows).
        Review::factory()->featured()->count(4)->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('grid-rows-2', false)
            ->assertSee('Scroll reviews right', false);
    }

    public function test_homepage_shop_featured_products_scroll_sideways_after_two_rows(): void
    {
        $this->seed(DatabaseSeeder::class);

        // With 3 seeded featured products (<= 6), Section 5 uses the standard grid without sideways scroll buttons.
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Scroll featured products right', false)
            ->assertDontSee('shopProductsTrack', false);

        // Create 4 more featured active products (total 7 > 6) so Section 5 caps at 2 rows and scrolls sideways.
        $category = Category::firstOrFail();
        for ($i = 1; $i <= 4; $i++) {
            $product = Product::create([
                'category_id' => $category->id,
                'name' => "Extra Featured Blend {$i}",
                'slug' => "extra-featured-blend-{$i}",
                'short_description' => "Seasonal blend #{$i} for testing sideways scroll.",
                'is_active' => true,
                'is_featured' => true,
            ]);

            $variant = ProductVariant::create([
                'product_id' => $product->id,
                'sku' => "SDH-EXTRA-{$i}",
                'name' => 'Iced / Normal',
                'price' => 22000,
                'weight_grams' => 300,
                'is_active' => true,
            ]);

            Inventory::create([
                'product_variant_id' => $variant->id,
                'quantity_on_hand' => 25,
                'quantity_reserved' => 0,
                'low_stock_threshold' => 5,
            ]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('shopProductsTrack', false)
            ->assertSee('grid-rows-2 grid-flow-col', false)
            ->assertSee('overflow-x-auto', false)
            ->assertSee('Scroll featured products right', false)
            ->assertSee('Extra Featured Blend 4');
    }
}