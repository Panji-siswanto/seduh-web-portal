<?php

namespace App\Http\Controllers;

use App\Enums\BannerPlacement;
use App\Models\Banner;
use App\Models\Faq;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Review;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $hasSettings = Schema::hasTable('site_settings');
        $hasBanners = Schema::hasTable('banners');
        $hasProducts = Schema::hasTable('products') && Schema::hasTable('product_variants');
        $hasPickupPoints = Schema::hasTable('pickup_points');
        $hasReviews = Schema::hasTable('reviews');
        $hasFaqs = Schema::hasTable('faqs');

        $storeName = $hasSettings ? (string) SiteSetting::getValue('store.name', 'Seduh') : 'Seduh';
        $storeTagline = $hasSettings ? (string) SiteSetting::getLocalizedValue('store.tagline', '') : '';

        $promoBanner = $hasBanners
            ? Banner::visible()->where('placement', BannerPlacement::PromoStrip)->first()
            : null;

        $heroBanner = $hasBanners
            ? Banner::visible()->where('placement', BannerPlacement::Hero)->first()
            : null;

        $shopBanner = $hasBanners
            ? Banner::visible()->where('placement', BannerPlacement::CatalogueTop)->first()
            : null;

        // Section 1: Hero (only renders when a visible Hero banner exists in DB)
        $heroSection = null;
        if ($heroBanner) {
            $metrics = $hasSettings ? SiteSetting::getLocalizedValue('hero.metrics', []) : [];
            $heroSection = [
                'banner' => $heroBanner,
                'badge' => $hasSettings ? (string) SiteSetting::getLocalizedValue('hero.badge', '') : '',
                'innovation_label' => $hasSettings ? (string) SiteSetting::getLocalizedValue('hero.innovation_label', '') : '',
                'innovation_title' => $hasSettings ? (string) SiteSetting::getLocalizedValue('hero.innovation_title', '') : '',
                'secondary_image_url' => $hasSettings
                    ? self::resolveAssetUrl((string) SiteSetting::getValue('hero.secondary_image', ''))
                    : null,
                'metrics' => is_array($metrics) ? array_values($metrics) : [],
            ];
        }

        // Section 2: About & Brand Gallery (only renders when about.title is set in DB)
        $aboutSection = null;
        $aboutTitle = $hasSettings ? trim((string) SiteSetting::getLocalizedValue('about.title', '')) : '';
        if ($aboutTitle !== '') {
            $rawGallery = SiteSetting::getLocalizedValue('about.gallery', []);
            $gallery = [];
            if (is_array($rawGallery)) {
                foreach ($rawGallery as $item) {
                    $url = self::resolveAssetUrl($item['path'] ?? null);
                    if ($url) {
                        $gallery[] = [
                            'src' => $url,
                            'caption' => (string) ($item['caption'] ?? ''),
                        ];
                    }
                }
            }

            $aboutSection = [
                'eyebrow' => (string) SiteSetting::getLocalizedValue('about.eyebrow', 'About Seduh'),
                'title' => $aboutTitle,
                'body_1' => (string) SiteSetting::getLocalizedValue('about.body_1', ''),
                'body_2' => (string) SiteSetting::getLocalizedValue('about.body_2', ''),
                'gallery' => $gallery,
                'sustainability_enabled' => (bool) SiteSetting::getValue('about.sustainability_enabled', false),
                'grams_per_sachet' => (float) SiteSetting::getValue('about.grams_per_sachet', 4.5),
            ];
        }

        // Section 3: Catalogue (only renders when sellable products with active variants exist)
        $hasCatalogueProducts = $hasProducts
            && Product::sellable()->whereHas('variants', fn ($q) => $q->where('is_active', true))->exists();

        // Section 4: How It Works (only renders when how_it_works.title is set in DB)
        $howItWorksSection = null;
        $howTitle = $hasSettings ? trim((string) SiteSetting::getLocalizedValue('how_it_works.title', '')) : '';
        if ($howTitle !== '') {
            $rawSteps = SiteSetting::getLocalizedValue('how_it_works.steps', []);
            $howItWorksSection = [
                'eyebrow' => (string) SiteSetting::getLocalizedValue('how_it_works.eyebrow', 'How It Works'),
                'title' => $howTitle,
                'subtitle' => (string) SiteSetting::getLocalizedValue('how_it_works.subtitle', ''),
                'hot_image_url' => self::resolveAssetUrl((string) SiteSetting::getValue('how_it_works.hot_image', '')),
                'iced_image_url' => self::resolveAssetUrl((string) SiteSetting::getValue('how_it_works.iced_image', '')),
                'steps' => is_array($rawSteps) ? array_values($rawSteps) : [],
            ];
        }

        // Section 5: Shop & Official Menu (only renders when shop copy, menu banner, featured products, or booths exist)
        $featuredProducts = $hasProducts
            ? Product::featured()
                ->with([
                    'category',
                    'variants' => fn ($q) => $q->where('is_active', true)->orderBy('price'),
                ])
                ->whereHas('variants', fn ($q) => $q->where('is_active', true))
                ->orderBy('name')
                ->limit(24)
                ->get()
            : collect();

        $pickupPoints = $hasPickupPoints
            ? PickupPoint::active()->orderBy('name')->get()
            : collect();

        $shopTitle = $hasSettings ? trim((string) SiteSetting::getLocalizedValue('shop.title', '')) : '';
        $shopSection = ($shopTitle !== '' || $shopBanner !== null || $featuredProducts->isNotEmpty() || $pickupPoints->isNotEmpty())
            ? [
                'eyebrow' => $hasSettings ? (string) SiteSetting::getLocalizedValue('shop.eyebrow', 'Shop & Pick-Up') : 'Shop & Pick-Up',
                'title' => $shopTitle,
                'subtitle' => $hasSettings ? (string) SiteSetting::getLocalizedValue('shop.subtitle', '') : '',
                'banner' => $shopBanner,
                'featured_products' => $featuredProducts,
                'pickup_points' => $pickupPoints,
            ]
            : null;

        // Section 6: Customers Review (only renders when published/featured DB reviews exist)
        $reviewsSection = null;
        if ($hasReviews) {
            $featuredReviews = Review::featured()
                ->with(['orderItem.order.user', 'orderItem.productVariant', 'product'])
                ->latest()
                ->limit(20)
                ->get();

            $displayReviews = $featuredReviews->isNotEmpty()
                ? $featuredReviews
                : Review::published()
                    ->with(['orderItem.order.user', 'orderItem.productVariant', 'product'])
                    ->latest()
                    ->limit(20)
                    ->get();

            if ($displayReviews->isNotEmpty()) {
                $totalPublished = Review::published()->count();
                $avgRating = round((float) Review::published()->avg('rating'), 1);

                $reviewsSection = [
                    'items' => $displayReviews,
                    'average_rating' => $avgRating,
                    'total_count' => $totalPublished,
                ];
            }
        }

        // Section 7: Published FAQs (zero hardcoded fallback!)
        $cmsFaqs = $hasFaqs ? Faq::published()->get() : collect();

        $hasAnyContent = $promoBanner !== null
            || $heroSection !== null
            || $aboutSection !== null
            || $hasCatalogueProducts
            || $howItWorksSection !== null
            || $shopSection !== null
            || $reviewsSection !== null
            || $cmsFaqs->isNotEmpty();

        return view('welcome', [
            'storeName' => $storeName,
            'storeTagline' => $storeTagline,
            'promoBanner' => $promoBanner,
            'heroSection' => $heroSection,
            'aboutSection' => $aboutSection,
            'hasCatalogueProducts' => $hasCatalogueProducts,
            'howItWorksSection' => $howItWorksSection,
            'shopSection' => $shopSection,
            'reviewsSection' => $reviewsSection,
            'cmsFaqs' => $cmsFaqs,
            'hasAnyContent' => $hasAnyContent,
        ]);
    }

    public static function resolveAssetUrl(?string $path): ?string
    {
        if (! $path || trim($path) === '') {
            return null;
        }

        $clean = trim($path);

        if (Str::startsWith($clean, ['http://', 'https://', '/'])) {
            return $clean;
        }

        if (Str::startsWith($clean, 'seduh-assets/')) {
            return asset($clean);
        }

        $disk = config('filesystems.default') === 'local' ? 'public' : (string) config('filesystems.default');

        /** @var \Illuminate\Filesystem\FilesystemAdapter $storage */
        $storage = Storage::disk($disk);

        return $storage->url($clean);
    }
}