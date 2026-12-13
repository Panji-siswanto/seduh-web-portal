<?php

namespace Tests\Feature;

use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\ProductManager;
use App\Models\Category;
use App\Models\OptionType;
use App\Models\OptionValue;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCatalogueCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_page_enforces_admin_manage_catalogue_permission(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->actingAs($admin)
            ->get('/manage/admin/catalogue')
            ->assertOk()
            ->assertSee('Products &amp; Images', false)
            ->assertSee('Categories')
            ->assertSee('Seduh Latte Pouch');

        $this->actingAs($manager)->get('/manage/admin/catalogue')->assertForbidden();
        $this->actingAs($customer)->get('/manage/admin/catalogue')->assertForbidden();
    }

    public function test_admin_can_create_edit_toggle_and_delete_unused_category(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(CategoryManager::class)
            ->call('openCreateModal')
            ->set('name', 'Seasonal Editions')
            ->set('description', 'Limited campus tasting menus.')
            ->set('sort_order', 10)
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::where('slug', 'seasonal-editions')->firstOrFail();
        $this->assertTrue($category->is_active);

        Livewire::actingAs($admin)
            ->test(CategoryManager::class)
            ->call('openEditModal', $category->id)
            ->set('name', 'Limited Editions')
            ->set('slug', 'limited-editions')
            ->call('save')
            ->assertHasNoErrors()
            ->call('toggleActive', $category->id);

        $category->refresh();
        $this->assertSame('Limited Editions', $category->name);
        $this->assertFalse($category->is_active);

        Livewire::actingAs($admin)
            ->test(CategoryManager::class)
            ->call('deleteCategory', $category->id);

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_admin_cannot_delete_category_that_still_has_products(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $category = Category::where('slug', 'sachet-pouches')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(CategoryManager::class)
            ->call('deleteCategory', $category->id)
            ->assertSee('Cannot delete');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_admin_can_create_edit_and_toggle_product(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $category = Category::where('slug', 'sachet-pouches')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->call('openCreateModal')
            ->set('category_id', (string) $category->id)
            ->set('name', 'Seduh Matcha Pouch')
            ->set('short_description', 'Edible seaweed matcha milk sachet.')
            ->set('is_featured', true)
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::where('slug', 'seduh-matcha-pouch')->firstOrFail();
        $this->assertSame($admin->id, $product->created_by);
        $this->assertTrue($product->is_active);
        $this->assertTrue($product->is_featured);

        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->call('openEditModal', $product->id)
            ->set('name', 'Seduh Uji Matcha Pouch')
            ->call('save')
            ->assertHasNoErrors()
            ->call('toggleActive', $product->id)
            ->call('toggleFeatured', $product->id);

        $product->refresh();
        $this->assertSame('Seduh Uji Matcha Pouch', $product->name);
        $this->assertFalse($product->is_active);
        $this->assertFalse($product->is_featured);
    }

    public function test_admin_can_archive_and_restore_product_with_archive_only_soft_delete(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $product = Product::where('slug', 'seduh-latte-pouch')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->call('archive', $product->id);

        $archived = Product::withTrashed()->findOrFail($product->id);
        $this->assertTrue($archived->trashed());
        $this->assertFalse($archived->is_active);
        $this->assertFalse(Product::sellable()->where('id', $product->id)->exists());
        $this->assertSame(0, ProductVariant::where('product_id', $product->id)->count());

        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->set('statusFilter', 'archived')
            ->assertSee('Seduh Latte Pouch')
            ->call('restore', $product->id);

        $restored = Product::findOrFail($product->id);
        $this->assertFalse($restored->trashed());
        $this->assertTrue($restored->is_active);
        $this->assertSame(2, ProductVariant::where('product_id', $product->id)->where('is_active', true)->count());
    }

    public function test_admin_can_create_product_with_initial_variants_and_see_it_immediately_on_shop_and_catalogue(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $rtdCategory = Category::where('slug', 'ready-to-drink')->firstOrFail();
        $pouchCategory = Category::where('slug', 'sachet-pouches')->firstOrFail();
        $serving = OptionType::where('name', 'Serving')->firstOrFail();
        $sweetness = OptionType::where('name', 'Sweetness')->firstOrFail();
        $iced = OptionValue::where('option_type_id', $serving->id)->where('value', 'Iced')->firstOrFail();
        $hot = OptionValue::where('option_type_id', $serving->id)->where('value', 'Hot')->firstOrFail();
        $box = OptionValue::where('option_type_id', $serving->id)->where('value', '20-Bag Box')->firstOrFail();
        $normal = OptionValue::where('option_type_id', $sweetness->id)->where('value', 'Normal')->firstOrFail();
        $less = OptionValue::where('option_type_id', $sweetness->id)->where('value', 'Less Sugar')->firstOrFail();

        // Sachet Pouches shows 20-Bag Box and hides Iced/Hot; Ready-to-Drink shows Iced/Hot and hides 20-Bag Box.
        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->call('openCreateModal')
            ->set('createInitialVariants', true)
            ->set('category_id', (string) $pouchCategory->id)
            ->assertSee('20-Bag Box')
            ->assertDontSee('Iced')
            ->assertDontSee('Hot')
            ->set('initialSelectedOptionIds', [(string) $box->id])
            ->set('category_id', (string) $rtdCategory->id)
            ->assertSee('Iced')
            ->assertSee('Hot')
            ->assertDontSee('20-Bag Box')
            ->assertSet('initialSelectedOptionIds', [])
            ->set('name', 'Test Rasa Baru')
            ->set('short_description', 'New seasonal flavor cup.')
            ->set('is_featured', true)
            ->set('initial_price', 22000)
            ->set('initial_weight_grams', 350)
            ->set('initial_stock_mode', 'shared_new')
            ->set('initial_stock', 30)
            ->set('initialSelectedOptionIds', [(string) $iced->id, (string) $hot->id, (string) $normal->id, (string) $less->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('catalogue-updated');

        $product = Product::where('slug', 'test-rasa-baru')->with('variants.inventory')->firstOrFail();
        $this->assertCount(4, $product->variants);

        $poolOwners = $product->variants->whereNull('stock_source_variant_id');
        $this->assertCount(1, $poolOwners);
        $this->assertSame(30, $poolOwners->first()->inventory->quantity_on_hand);
        $this->assertSame(30, $product->variants->last()->available_stock);

        $this->assertTrue(
            Product::sellable()
                ->whereHas('variants', fn ($q) => $q->where('is_active', true))
                ->where('slug', 'test-rasa-baru')
                ->exists()
        );
        $this->assertTrue(
            Product::featured()->where('slug', 'test-rasa-baru')->exists()
        );
    }

    public function test_admin_can_upload_set_primary_and_delete_product_images(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $category = Category::where('slug', 'ready-to-drink')->firstOrFail();

        $product = Product::create([
            'category_id' => $category->id,
            'created_by' => $admin->id,
            'name' => 'Seduh Cold Brew Cup',
            'slug' => 'seduh-cold-brew-cup',
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->call('openImagesModal', $product->id)
            ->set('newImage', UploadedFile::fake()->image('first.jpg'))
            ->set('newImageAlt', 'First angle')
            ->call('uploadImage')
            ->assertHasNoErrors()
            ->set('newImage', UploadedFile::fake()->image('second.jpg'))
            ->set('newImageAlt', 'Second angle')
            ->call('uploadImage')
            ->assertHasNoErrors();

        $images = ProductImage::where('product_id', $product->id)->orderBy('sort_order')->get();
        $this->assertCount(2, $images);
        $this->assertTrue($images[0]->is_primary);
        $this->assertFalse($images[1]->is_primary);
        $this->assertTrue(Storage::disk('public')->exists($images[0]->path));
        $this->assertStringContainsString('/storage/products/', $images[0]->url);

        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->call('openImagesModal', $product->id)
            ->call('setPrimaryImage', $images[1]->id)
            ->call('deleteImage', $images[1]->id);

        $this->assertFalse(Storage::disk('public')->exists($images[1]->path));
        $this->assertDatabaseMissing('product_images', ['id' => $images[1]->id]);
        $this->assertTrue($images[0]->fresh()->is_primary);
    }

    public function test_deleting_seeded_seduh_asset_image_removes_db_row_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $product = Product::where('slug', 'seduh-latte-pouch')->firstOrFail();
        $seededImage = $product->images()->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->call('openImagesModal', $product->id)
            ->call('deleteImage', $seededImage->id);

        $this->assertDatabaseMissing('product_images', ['id' => $seededImage->id]);
        $this->assertFileExists(public_path($seededImage->path));
    }

    public function test_enhanced_backoffice_overview_displays_low_stock_watchlist_and_admin_metrics(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        $this->actingAs($admin)
            ->get('/manage')
            ->assertOk()
            ->assertSee('Low-Stock Watchlist')
            ->assertSee('SDH-POUCH-LESS')
            ->assertSee('New Inquiries')
            ->assertSee('Review Queue');

        $this->actingAs($manager)
            ->get('/manage')
            ->assertOk()
            ->assertSee('Low-Stock Watchlist')
            ->assertSee('SDH-POUCH-LESS')
            ->assertSee('New Inquiries')
            ->assertDontSee('Promo Vouchers')
            ->assertDontSee('Review Queue')
            ->assertDontSee('Website CMS')
            ->assertDontSee('Users &amp; Roles', false);
    }
}