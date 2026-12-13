<?php

namespace Tests\Feature;

use App\Enums\BannerPlacement;
use App\Enums\ContactTopic;
use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\SettingType;
use App\Enums\VoucherDiscountType;
use App\Livewire\Admin\BannerManager;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\FaqManager;
use App\Livewire\Admin\HomepageSectionManager;
use App\Livewire\Admin\ProductManager;
use App\Livewire\Admin\ReviewModerationManager;
use App\Livewire\Admin\SiteSettingManager;
use App\Livewire\Admin\VoucherManager;
use App\Livewire\CatalogueBrowser;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Voucher;
use App\Services\OrderQrCodeService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class BilingualLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_locale_switch_persists_in_session_and_cookie_and_rejects_invalid_locales(): void
    {
        $response = $this->from('/')->post('/locale', ['locale' => 'id']);

        $response->assertRedirect('/');
        $response->assertSessionHas('locale', 'id');
        $response->assertCookie('seduh_locale', 'id');

        $invalidResponse = $this->from('/')->post('/locale', ['locale' => 'fr']);
        $invalidResponse->assertRedirect('/');
        $invalidResponse->assertSessionHasErrors('locale');

        // Even without session key, cookie fallback resolves to 'id'
        $this->withCookie('seduh_locale', 'id')
            ->get('/')
            ->assertOk()
            ->assertSee('lang="id"', false);
    }

    public function test_storefront_and_catalogue_render_in_indonesian_with_zero_external_http_calls(): void
    {
        Http::preventStrayRequests();

        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->withSession(['locale' => 'id'])
            ->get('/')
            ->assertOk()
            ->assertSee('lang="id"', false)
            ->assertSee('Cara Lebih Mudah Menikmati Kopi Susu.')
            ->assertSee('Tentang Seduh')
            ->assertSee('Jelajahi Katalog Kami')
            ->assertSee('Cara Kerja Seduh')
            ->assertSee('Ulasan Pelanggan')
            ->assertSee('Pertanyaan yang Sering Diajukan')
            ->assertSee('100% Sachet Rumput Laut Edibel Bebas Plastik')
            ->assertSee('Apakah kantung kopi rumput laut edibel 100% aman dikonsumsi?');

        $this->actingAs($customer)
            ->withSession(['locale' => 'id'])
            ->get('/catalogue')
            ->assertOk()
            ->assertSee('Menu &amp; Paket Sachet Seduh', false)
            ->assertSee('Pouch Sachet');

        $this->actingAs($customer)
            ->withSession(['locale' => 'id'])
            ->get('/catalogue/seduh-latte-pouch')
            ->assertOk()
            ->assertSee('20 sachet kopi susu rumput laut edibel dari biji Robusta Indonesia.')
            ->assertSee('Pilih Varian');

        // Livewire search matches Indonesian descriptions without external HTTP calls
        App::setLocale('id');
        Livewire::actingAs($customer)
            ->test(CatalogueBrowser::class, ['fullMode' => true])
            ->set('search', 'rumput laut')
            ->assertSee('Seduh Latte Pouch');

        $this->withSession(['locale' => 'id'])
            ->get('/track')
            ->assertOk()
            ->assertSee('Lacak Pesanan Seduh Anda');
    }

    public function test_localized_models_and_site_settings_fallback_cleanly_to_english_when_indonesian_is_blank(): void
    {
        $category = Category::create([
            'name' => 'Seasonal Drops',
            'name_id' => '   ',
            'slug' => 'seasonal-drops',
            'description' => 'Limited campus roast releases.',
            'description_id' => null,
            'sort_order' => 10,
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cold Brew Concentrate',
            'name_id' => '',
            'slug' => 'cold-brew-concentrate',
            'short_description' => 'Smooth overnight steep.',
            'short_description_id' => null,
            'description' => 'Full English details.',
            'description_id' => 'Detail Bahasa Indonesia.',
            'is_featured' => false,
            'is_active' => true,
        ]);

        $banner = Banner::create([
            'title' => 'Weekend Special',
            'title_id' => null,
            'subtitle' => 'Limited batch at BINUS booth.',
            'subtitle_id' => '',
            'image_path' => 'seduh-assets/seduh-menu.jpg',
            'placement' => BannerPlacement::Hero,
            'sort_order' => 9,
            'is_active' => true,
        ]);

        $faqCat = FaqCategory::create(['name' => 'General', 'name_id' => null, 'sort_order' => 1]);
        $faq = Faq::create([
            'faq_category_id' => $faqCat->id,
            'question' => 'Is it halal?',
            'question_id' => null,
            'answer' => 'Yes, 100% plant and halal certified.',
            'answer_id' => '',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        SiteSetting::create([
            'key' => 'promo.note',
            'value' => 'English Note',
            'value_id' => '   ',
            'type' => SettingType::String,
            'group' => 'general',
        ]);

        App::setLocale('id');

        $this->assertSame('Seasonal Drops', $category->localized('name'));
        $this->assertSame('Limited campus roast releases.', $category->localized('description'));
        $this->assertSame('Cold Brew Concentrate', $product->localized('name'));
        $this->assertSame('Detail Bahasa Indonesia.', $product->localized('description'));
        $this->assertSame('Weekend Special', $banner->localized('title'));
        $this->assertSame('Is it halal?', $faq->localized('question'));
        $this->assertSame('English Note', SiteSetting::getLocalizedValue('promo.note'));
    }

    public function test_enums_and_pdf_invoice_render_localized_labels_in_indonesian(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        App::setLocale('id');

        $this->assertSame('Menunggu Pembayaran', OrderStatus::PendingPayment->label());
        $this->assertSame('Selesai', OrderStatus::Finished->label());
        $this->assertSame('Ambil di Kampus', FulfillmentMethod::Pickup->label());
        $this->assertSame('Pengiriman Kurir', FulfillmentMethod::Delivery->label());
        $this->assertSame('Produk & Sachet Rumput Laut', ContactTopic::Product->label());

        $variant = \App\Models\ProductVariant::firstOrFail();

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'SDH-20261213-LOC1',
            'status' => OrderStatus::Paid,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'subtotal' => 27000,
            'discount_total' => 0,
            'grand_total' => 27000,
            'placed_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Seduh Latte Pouch',
            'variant_label' => '20-Bag Box / Normal',
            'sku' => $variant->sku,
            'unit_price' => 27000,
            'quantity' => 1,
        ]);

        $order->load(['user', 'items', 'pickupPoint', 'shipment', 'orderVouchers', 'latestPayment']);
        $qrService = app(OrderQrCodeService::class);

        $html = view('pdf.invoice', [
            'order' => $order,
            'storeName' => 'Seduh',
            'storeTagline' => 'Kopi Susu Rumput Laut Larut Seketika',
            'storeLocation' => 'Universitas BINUS — Kemanggisan, Jakarta',
            'storeEmail' => 'hello@seduh.test',
            'logoDataUri' => null,
            'qrDataUri' => $qrService->dataUri($order, 120),
            'qrPayload' => $qrService->payload($order),
        ])->render();

        $this->assertStringContainsString('Faktur', $html);
        $this->assertStringContainsString('Detail Pengambilan / Pengiriman', $html);
        $this->assertStringContainsString('Total Akhir', $html);
        $this->assertStringContainsString('Ambil di Kampus', $html);
    }

    public function test_admin_can_save_indonesian_translations_and_use_auto_fill_helper_without_silent_save(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        Http::fake([
            'api.mymemory.translated.net/*' => Http::sequence()
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Minuman Spesial']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Deskripsi Spesial']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Kopi Susu Spesial']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Ringkas Indonesia']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Penjelasan lengkap Indonesia']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Promo Akhir Pekan']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Pertanyaan Uji']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Jawaban Uji']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Promo Beranda ID']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Pengaturan ID']], 200),
        ]);

        // 1. CategoryManager: auto-fill populates Livewire properties ONLY (no silent save)
        $catComponent = Livewire::actingAs($admin)
            ->test(CategoryManager::class)
            ->call('openCreateModal')
            ->set('name', 'Special Drinks')
            ->set('description', 'Special description')
            ->call('autoFillIndonesian')
            ->assertSet('name_id', 'Minuman Spesial')
            ->assertSet('description_id', 'Deskripsi Spesial');

        $this->assertDatabaseMissing('categories', ['slug' => 'special-drinks']);

        $catComponent
            ->set('name_id', 'Minuman Spesial Seduh')
            ->call('save')
            ->assertHasNoErrors();

        $savedCategory = Category::where('slug', 'special-drinks')->firstOrFail();
        $this->assertSame('Minuman Spesial Seduh', $savedCategory->name_id);

        // 2. ProductManager: auto-fill then manual brand refinement before save
        $prodComponent = Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->call('openCreateModal')
            ->set('category_id', (string) $savedCategory->id)
            ->set('name', 'Special Coffee Milk')
            ->set('short_description', 'Short English')
            ->set('description', 'Full English')
            ->call('autoFillIndonesian')
            ->assertSet('name_id', 'Kopi Susu Spesial')
            ->assertSet('short_description_id', 'Ringkas Indonesia')
            ->assertSet('description_id', 'Penjelasan lengkap Indonesia');

        $this->assertDatabaseMissing('products', ['slug' => 'special-coffee-milk']);

        $prodComponent
            ->set('name_id', 'Seduh Spesial')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Seduh Spesial', Product::where('slug', 'special-coffee-milk')->firstOrFail()->name_id);

        // 3. BannerManager
        Livewire::actingAs($admin)
            ->test(BannerManager::class)
            ->call('openCreateModal')
            ->set('title', 'Weekend Promo')
            ->set('image_path', 'seduh-assets/seduh-menu.jpg')
            ->call('autoFillIndonesian')
            ->assertSet('title_id', 'Promo Akhir Pekan')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Promo Akhir Pekan', Banner::where('title', 'Weekend Promo')->firstOrFail()->title_id);

        // 4. FaqManager
        $faqCat = FaqCategory::firstOrFail();
        Livewire::actingAs($admin)
            ->test(FaqManager::class)
            ->call('openCreateModal')
            ->set('faq_category_id', (string) $faqCat->id)
            ->set('question', 'Test question?')
            ->set('answer', 'Test answer.')
            ->call('autoFillIndonesian')
            ->assertSet('question_id', 'Pertanyaan Uji')
            ->assertSet('answer_id', 'Jawaban Uji')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Pertanyaan Uji', Faq::where('question', 'Test question?')->firstOrFail()->question_id);

        // 5. HomepageSectionManager Promo Strip auto-fill
        Livewire::actingAs($admin)
            ->test(HomepageSectionManager::class)
            ->set('promoTitle', 'Homepage Promo EN')
            ->set('promoSubtitle', '')
            ->call('autoFillPromoIndonesian')
            ->assertSet('promoTitleId', 'Promo Beranda ID')
            ->call('savePromoStrip')
            ->assertHasNoErrors();

        // 6. SiteSettingManager auto-fill
        Livewire::actingAs($admin)
            ->test(SiteSettingManager::class)
            ->set('values.store__tagline', 'English Tagline Updated')
            ->call('autoFillSettingIndonesian', 'store.tagline')
            ->assertSet('valuesId.store__tagline', 'Pengaturan ID')
            ->call('saveSetting', 'store.tagline');

        $this->assertSame('Pengaturan ID', SiteSetting::find('store.tagline')?->value_id);
    }

    public function test_auto_fill_helper_handles_offline_provider_gracefully(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        Http::fake([
            '*' => Http::response([], 503),
        ]);

        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->call('openCreateModal')
            ->set('name', 'Offline Blend')
            ->set('name_id', 'Racikan Awal')
            ->call('autoFillIndonesian')
            ->assertSet('name_id', 'Racikan Awal')
            ->assertSee('unreachable/offline');
    }

    public function test_bilingual_seeders_are_idempotent_and_keep_30_site_settings(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(30, SiteSetting::count());
        $this->assertSame(20, SiteSetting::whereNotNull('value_id')->count());
        $this->assertSame(3, Category::whereNotNull('name_id')->count());
        $this->assertSame(3, Product::whereNotNull('short_description_id')->count());
        $this->assertSame(3, Banner::whereNotNull('title_id')->count());
        $this->assertSame(4, Faq::whereNotNull('question_id')->count());
        $this->assertSame(3, Voucher::whereNotNull('name_id')->count());
        $this->assertSame(3, Review::whereNotNull('comment_id')->whereNotNull('reviewer_role_id')->count());
    }

    public function test_vouchers_and_reviews_localize_cleanly_on_storefront_and_in_admin_auto_fill(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        // 1. Storefront homepage & product detail render seeded Indonesian review copy with zero HTTP calls
        Http::preventStrayRequests();

        $this->withSession(['locale' => 'id'])
            ->get('/')
            ->assertOk()
            ->assertSee('Larut sempurna dalam ~20 detik')
            ->assertSee('Mahasiswa BINUS Anggrek');

        $this->actingAs($customer)
            ->withSession(['locale' => 'id'])
            ->get('/catalogue/seduh-latte-pouch')
            ->assertOk()
            ->assertSee('Larut sempurna dalam ~20 detik')
            ->assertSee('Testimoni Booth');

        // 2. Voucher localized helper + EN fallback when blank
        $seduh10 = Voucher::where('code', 'SEDUH10')->firstOrFail();
        $blankIdVoucher = Voucher::create([
            'code' => 'NOID10',
            'name' => 'Fallback English Promo',
            'name_id' => '   ',
            'discount_type' => VoucherDiscountType::Percentage,
            'discount_value' => 10,
            'min_order_subtotal' => 0,
            'is_active' => true,
        ]);

        App::setLocale('en');
        $this->assertSame('BINUS Welcome 10% Off', $seduh10->localized('name'));

        App::setLocale('id');
        $this->assertSame('Diskon Selamat Datang BINUS 10%', $seduh10->localized('name'));
        $this->assertSame('Fallback English Promo', $blankIdVoucher->localized('name'));

        // 3. Admin VoucherManager & ReviewModerationManager Auto-fill ID (mocked, never silent save)
        Http::fake([
            'api.mymemory.translated.net/*' => Http::sequence()
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Diskon Promo Kampus']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Alumni BINUS']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Kopi susu rumput laut favorit di booth!']], 200)
                ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Terjemahan ulasan pelanggan terverifikasi']], 200),
        ]);

        $voucherComp = Livewire::actingAs($admin)
            ->test(VoucherManager::class)
            ->call('openCreateModal')
            ->set('code', 'KAMPUS15')
            ->set('name', 'Campus Promo Discount')
            ->set('discount_type', VoucherDiscountType::Percentage->value)
            ->set('discount_value', '15')
            ->set('min_order_subtotal', '20000')
            ->call('autoFillIndonesian')
            ->assertSet('name_id', 'Diskon Promo Kampus');

        $this->assertDatabaseMissing('vouchers', ['code' => 'KAMPUS15']);

        $voucherComp->call('save')->assertHasNoErrors();
        $this->assertSame('Diskon Promo Kampus', Voucher::where('code', 'KAMPUS15')->firstOrFail()->name_id);

        $reviewComp = Livewire::actingAs($admin)
            ->test(ReviewModerationManager::class)
            ->call('openCreateModal')
            ->set('reviewer_name', 'Dina Sari')
            ->set('reviewer_role', 'BINUS Alumni')
            ->set('rating', 5)
            ->set('comment', 'Favorite seaweed coffee milk at the booth!')
            ->call('autoFillIndonesian')
            ->assertSet('reviewer_role_id', 'Alumni BINUS')
            ->assertSet('comment_id', 'Kopi susu rumput laut favorit di booth!');

        $this->assertDatabaseMissing('reviews', ['reviewer_name' => 'Dina Sari']);

        $reviewComp->call('save')->assertHasNoErrors();
        $savedTestimonial = Review::where('reviewer_name', 'Dina Sari')->firstOrFail();
        $this->assertSame('Alumni BINUS', $savedTestimonial->reviewer_role_id);
        $this->assertSame('Kopi susu rumput laut favorit di booth!', $savedTestimonial->comment_id);

        // Verified customer review: only comment_id updates via dedicated Translate ID modal
        $variant = \App\Models\ProductVariant::firstOrFail();
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'SDH-20261213-REV1',
            'status' => OrderStatus::Finished,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'subtotal' => $variant->price,
            'discount_total' => 0,
            'grand_total' => $variant->price,
            'placed_at' => now(),
        ]);
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Seduh Latte Pouch',
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => $variant->price,
            'quantity' => 1,
        ]);
        $verifiedReview = Review::create([
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'comment' => 'Original verified customer feedback.',
            'is_published' => true,
            'is_featured' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(ReviewModerationManager::class)
            ->call('openTranslationModal', $verifiedReview->id)
            ->assertSet('translatingSourceComment', 'Original verified customer feedback.')
            ->call('autoFillTranslationModal')
            ->assertSet('translatingCommentId', 'Terjemahan ulasan pelanggan terverifikasi')
            ->call('saveTranslation')
            ->assertHasNoErrors();

        $verifiedReview->refresh();
        $this->assertSame('Original verified customer feedback.', $verifiedReview->comment);
        $this->assertSame(5, $verifiedReview->rating);
        $this->assertSame('Terjemahan ulasan pelanggan terverifikasi', $verifiedReview->comment_id);
    }
}
