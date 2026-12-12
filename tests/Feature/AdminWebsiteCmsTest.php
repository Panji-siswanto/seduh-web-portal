<?php

namespace Tests\Feature;

use App\Enums\BannerPlacement;
use App\Livewire\Admin\BannerManager;
use App\Livewire\Admin\FaqManager;
use App\Livewire\Admin\HomepageSectionManager;
use App\Livewire\Admin\PickupPointManager;
use App\Livewire\Admin\SiteSettingManager;
use App\Models\Banner;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\PickupPoint;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminWebsiteCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cms_page_enforces_admin_manage_cms_permission(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->actingAs($admin)
            ->get('/manage/admin/cms')
            ->assertOk()
            ->assertSee('Homepage Sections')
            ->assertSee('Banners')
            ->assertSee('FAQs')
            ->assertSee('Pickup Points')
            ->assertSee('Site Settings');

        $this->actingAs($manager)->get('/manage/admin/cms')->assertForbidden();
        $this->actingAs($customer)->get('/manage/admin/cms')->assertForbidden();
    }

    public function test_admin_can_feed_and_clear_homepage_sections_dynamically(): void
    {
        Storage::fake('public');
        $this->seed(RoleAndPermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->get('/')
            ->assertOk()
            ->assertSee('No Company Profile Content Published Yet')
            ->assertDontSee('Custom About Story');

        Banner::create([
            'title' => 'Fresh Seaweed Latte',
            'subtitle' => 'Published live from CMS.',
            'image_path' => 'seduh-assets/hero-iced-coffee.jpg',
            'placement' => BannerPlacement::Hero,
            'link_url' => '#catalogue',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(HomepageSectionManager::class)
            ->set('promoTitle', 'Midterm Espresso Boost - Rp 18.000')
            ->set('promoSubtitle', 'Text-only announcement bar with zero image.')
            ->set('promoLinkUrl', '/shop')
            ->set('promoActive', true)
            ->call('savePromoStrip')
            ->assertHasNoErrors()
            ->set('heroBadge', 'Zero-Waste Prototype')
            ->set('heroInnovationLabel', 'Lab Tested')
            ->set('heroInnovationTitle', 'Edible Pouch')
            ->set('heroMetrics', [
                ['value' => '100%', 'label' => 'Dissolvable'],
            ])
            ->call('saveHeroSection')
            ->assertHasNoErrors()
            ->set('aboutEyebrow', 'Our Journey')
            ->set('aboutTitle', 'Custom About Story')
            ->set('aboutBody1', 'Crafted by BINUS students to remove plastic sachets.')
            ->set('aboutSustainabilityEnabled', true)
            ->call('saveAboutSection')
            ->assertHasNoErrors()
            ->set('newGalleryUpload', UploadedFile::fake()->image('gallery.jpg'))
            ->set('newGalleryCaption', 'Campus Tasting Session')
            ->call('addGalleryPhoto')
            ->assertHasNoErrors()
            ->set('howEyebrow', 'Brew Guide')
            ->set('howTitle', 'Brew in 30 Seconds')
            ->set('howSteps', [
                [
                    'number' => '01',
                    'title_hot' => 'Drop & Stir',
                    'desc_hot' => 'Dissolves cleanly in hot water.',
                    'title_iced' => 'Dissolve & Ice',
                    'desc_iced' => 'Melt with warm splash then add ice.',
                ],
            ])
            ->call('saveHowItWorksSection')
            ->assertHasNoErrors()
            ->set('shopEyebrow', 'Official Booth')
            ->set('shopTitle', 'Official Campus Shop')
            ->call('saveShopSection')
            ->assertHasNoErrors()
            ->set('storeName', 'SEDUH')
            ->set('storeFooterDescription', 'Dynamic footer stored directly in site_settings.')
            ->call('saveFooterSection')
            ->assertHasNoErrors();

        $promo = Banner::where('placement', BannerPlacement::PromoStrip)->firstOrFail();
        $this->assertSame('Midterm Espresso Boost - Rp 18.000', $promo->title);
        $this->assertSame('', $promo->image_path);

        $gallery = SiteSetting::getValue('about.gallery', []);
        $this->assertCount(1, $gallery);
        $this->assertTrue(Storage::disk('public')->exists($gallery[0]['path']));

        $this->get('/')
            ->assertOk()
            ->assertDontSee('No Company Profile Content Published Yet')
            ->assertSee('Midterm Espresso Boost - Rp 18.000')
            ->assertSee('Fresh Seaweed Latte')
            ->assertSee('Zero-Waste Prototype')
            ->assertSee('Custom About Story')
            ->assertSee('Brew in 30 Seconds')
            ->assertSee('Official Campus Shop')
            ->assertSee('Dynamic footer stored directly in site_settings.');

        Livewire::actingAs($admin)
            ->test(HomepageSectionManager::class)
            ->call('clearPromoStrip')
            ->call('clearAboutSection')
            ->call('clearShopSection');

        $this->assertFalse(Storage::disk('public')->exists($gallery[0]['path']));
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Midterm Espresso Boost - Rp 18.000')
            ->assertDontSee('Custom About Story')
            ->assertDontSee('Official Campus Shop')
            ->assertSee('Dynamic footer stored directly in site_settings.');
    }

    public function test_admin_can_create_toggle_and_delete_banner_with_upload(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        // BannerManager only lists visual banners (Hero & Menu Board), never text-only Promo Strip.
        Livewire::actingAs($admin)
            ->test(BannerManager::class)
            ->assertSee('Easier Way to Drink Coffee Milk.')
            ->assertSee('Official Seduh Menu Board')
            ->assertDontSee('Campus BiFest Duo Pack - Rp 34.000')
            ->call('openCreateModal')
            ->set('title', 'BiFest Special Menu Poster')
            ->set('subtitle', 'Fresh campus booth showcase visual.')
            ->set('imageUpload', UploadedFile::fake()->image('menu-poster.jpg'))
            ->set('placement', BannerPlacement::CatalogueTop->value)
            ->set('link_url', '/catalogue')
            ->call('save')
            ->assertHasNoErrors();

        $banner = Banner::where('title', 'BiFest Special Menu Poster')->firstOrFail();
        $this->assertTrue(Storage::disk('public')->exists($banner->image_path));

        Livewire::actingAs($admin)
            ->test(BannerManager::class)
            ->call('toggleActive', $banner->id)
            ->call('deleteBanner', $banner->id);

        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
        $this->assertFalse(Storage::disk('public')->exists($banner->image_path));
    }

    public function test_admin_can_manage_faq_categories_and_faqs_with_delete_guard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        $usedCategory = FaqCategory::firstOrFail();
        Livewire::actingAs($admin)
            ->test(FaqManager::class)
            ->call('deleteCategory', $usedCategory->id)
            ->assertSee('Cannot delete FAQ category');

        Livewire::actingAs($admin)
            ->test(FaqManager::class)
            ->set('newCategoryName', 'Bulk Orders')
            ->call('createCategory')
            ->assertHasNoErrors();

        $newCat = FaqCategory::where('name', 'Bulk Orders')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(FaqManager::class)
            ->call('openCreateModal')
            ->set('faq_category_id', (string) $newCat->id)
            ->set('question', 'Do you offer event catering?')
            ->set('answer', 'Yes, contact our BINUS team 3 days before your campus event.')
            ->call('save')
            ->assertHasNoErrors();

        $faq = Faq::where('question', 'Do you offer event catering?')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(FaqManager::class)
            ->call('togglePublished', $faq->id)
            ->call('deleteFaq', $faq->id)
            ->call('deleteCategory', $newCat->id);

        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
        $this->assertDatabaseMissing('faq_categories', ['id' => $newCat->id]);
    }

    public function test_admin_can_manage_pickup_points_and_site_settings(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(PickupPointManager::class)
            ->call('openCreateModal')
            ->set('name', 'BINUS Alam Sutera - Atrium Stand')
            ->set('location_detail', 'Main Atrium Floor 1')
            ->set('open_time', '09:00')
            ->set('close_time', '18:00')
            ->call('save')
            ->assertHasNoErrors();

        $booth = PickupPoint::where('name', 'BINUS Alam Sutera - Atrium Stand')->firstOrFail();
        $this->assertTrue($booth->is_active);

        Livewire::actingAs($admin)
            ->test(SiteSettingManager::class)
            ->set('values.store__is_open', false)
            ->call('saveSetting', 'store.is_open')
            ->set('newKey', 'store.whatsapp')
            ->set('newValue', '6281200009999')
            ->set('newType', 'string')
            ->set('newGroup', 'contact')
            ->call('createSetting')
            ->assertHasNoErrors();

        $this->assertFalse(SiteSetting::getValue('store.is_open'));
        $this->assertSame('6281200009999', SiteSetting::getValue('store.whatsapp'));
        $this->assertSame($admin->id, SiteSetting::find('store.whatsapp')->updated_by);
    }

    public function test_homepage_renders_live_cms_promo_banner_pickup_booths_and_faqs(): void
    {
        $this->seed(DatabaseSeeder::class);
        $faqCat = FaqCategory::firstOrFail();

        Faq::create([
            'faq_category_id' => $faqCat->id,
            'question' => 'Unique CMS Live Question?',
            'answer' => 'Served straight from MySQL/SQLite CMS!',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Campus BiFest Duo Pack - Rp 34.000')
            ->assertSee('BINUS Anggrek Campus - West Lobby Booth')
            ->assertSee('Unique CMS Live Question?');
    }
}