<?php

namespace App\Livewire\Admin;

use App\Enums\BannerPlacement;
use App\Enums\SettingType;
use App\Models\Banner;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class HomepageSectionManager extends Component
{
    use WithFileUploads;

    // Top Promo Strip (Text-Only Announcement Bar)
    public string $promoTitle = '';

    public string $promoSubtitle = '';

    public string $promoLinkUrl = '';

    public string $promoStartsAt = '';

    public string $promoEndsAt = '';

    public bool $promoActive = true;

    // Section 1: Hero Content Feeder
    public string $heroBadge = '';

    public string $heroInnovationLabel = '';

    public string $heroInnovationTitle = '';

    public string $heroSecondaryImage = '';

    public $heroSecondaryUpload = null;

    /** @var array<int, array{value: string, label: string}> */
    public array $heroMetrics = [];

    // Section 2: About & Brand Gallery Feeder
    public string $aboutEyebrow = '';

    public string $aboutTitle = '';

    public string $aboutBody1 = '';

    public string $aboutBody2 = '';

    public bool $aboutSustainabilityEnabled = true;

    public string $aboutGramsPerSachet = '4.5';

    /** @var array<int, array{path: string, caption: string}> */
    public array $aboutGallery = [];

    public $newGalleryUpload = null;

    public string $newGalleryCaption = '';

    // Section 4: How It Works Feeder
    public string $howEyebrow = '';

    public string $howTitle = '';

    public string $howSubtitle = '';

    public string $howHotImage = '';

    public string $howIcedImage = '';

    public $howHotUpload = null;

    public $howIcedUpload = null;

    /** @var array<int, array{number: string, title_hot: string, desc_hot: string, title_iced: string, desc_iced: string}> */
    public array $howSteps = [];

    // Section 5: Shop Intro Feeder
    public string $shopEyebrow = '';

    public string $shopTitle = '';

    public string $shopSubtitle = '';

    // Footer & Brand Identity Feeder
    public string $storeName = '';

    public string $storeTagline = '';

    public string $storeFooterDescription = '';

    public string $storeFooterBadge = '';

    public string $storeLocation = '';

    public string $storeContactEmail = '';

    public ?string $statusMessage = null;

    public function mount(): void
    {
        $this->loadFromDatabase();
    }

    public function loadFromDatabase(): void
    {
        $promo = Banner::where('placement', BannerPlacement::PromoStrip)
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        $this->promoTitle = $promo ? $promo->title : '';
        $this->promoSubtitle = $promo ? (string) ($promo->subtitle ?? '') : '';
        $this->promoLinkUrl = $promo ? (string) ($promo->link_url ?? '') : '';
        $this->promoStartsAt = $promo?->starts_at ? $promo->starts_at->format('Y-m-d\TH:i') : '';
        $this->promoEndsAt = $promo?->ends_at ? $promo->ends_at->format('Y-m-d\TH:i') : '';
        $this->promoActive = $promo ? (bool) $promo->is_active : true;

        $this->heroBadge = (string) SiteSetting::getValue('hero.badge', '');
        $this->heroInnovationLabel = (string) SiteSetting::getValue('hero.innovation_label', '');
        $this->heroInnovationTitle = (string) SiteSetting::getValue('hero.innovation_title', '');
        $this->heroSecondaryImage = (string) SiteSetting::getValue('hero.secondary_image', '');
        $metrics = SiteSetting::getValue('hero.metrics', []);
        $this->heroMetrics = is_array($metrics) && count($metrics) > 0
            ? array_values($metrics)
            : [['value' => '', 'label' => '']];

        $this->aboutEyebrow = (string) SiteSetting::getValue('about.eyebrow', '');
        $this->aboutTitle = (string) SiteSetting::getValue('about.title', '');
        $this->aboutBody1 = (string) SiteSetting::getValue('about.body_1', '');
        $this->aboutBody2 = (string) SiteSetting::getValue('about.body_2', '');
        $this->aboutSustainabilityEnabled = (bool) SiteSetting::getValue('about.sustainability_enabled', false);
        $this->aboutGramsPerSachet = (string) SiteSetting::getValue('about.grams_per_sachet', '4.5');
        $gallery = SiteSetting::getValue('about.gallery', []);
        $this->aboutGallery = is_array($gallery) ? array_values($gallery) : [];

        $this->howEyebrow = (string) SiteSetting::getValue('how_it_works.eyebrow', '');
        $this->howTitle = (string) SiteSetting::getValue('how_it_works.title', '');
        $this->howSubtitle = (string) SiteSetting::getValue('how_it_works.subtitle', '');
        $this->howHotImage = (string) SiteSetting::getValue('how_it_works.hot_image', '');
        $this->howIcedImage = (string) SiteSetting::getValue('how_it_works.iced_image', '');
        $steps = SiteSetting::getValue('how_it_works.steps', []);
        $this->howSteps = is_array($steps) && count($steps) > 0
            ? array_values($steps)
            : [
                ['number' => '01', 'title_hot' => '', 'desc_hot' => '', 'title_iced' => '', 'desc_iced' => ''],
            ];

        $this->shopEyebrow = (string) SiteSetting::getValue('shop.eyebrow', '');
        $this->shopTitle = (string) SiteSetting::getValue('shop.title', '');
        $this->shopSubtitle = (string) SiteSetting::getValue('shop.subtitle', '');

        $this->storeName = (string) SiteSetting::getValue('store.name', '');
        $this->storeTagline = (string) SiteSetting::getValue('store.tagline', '');
        $this->storeFooterDescription = (string) SiteSetting::getValue('store.footer_description', '');
        $this->storeFooterBadge = (string) SiteSetting::getValue('store.footer_badge', '');
        $this->storeLocation = (string) SiteSetting::getValue('store.location', '');
        $this->storeContactEmail = (string) SiteSetting::getValue('store.contact_email', '');
    }

    public function savePromoStrip(): void
    {
        $validated = $this->validate([
            'promoTitle' => ['required', 'string', 'max:150'],
            'promoSubtitle' => ['nullable', 'string', 'max:255'],
            'promoLinkUrl' => ['nullable', 'string', 'max:255'],
            'promoStartsAt' => ['nullable', 'date'],
            'promoEndsAt' => ['nullable', 'date', 'after_or_equal:promoStartsAt'],
            'promoActive' => ['boolean'],
        ]);

        $payload = [
            'title' => trim($validated['promoTitle']),
            'subtitle' => trim((string) ($validated['promoSubtitle'] ?? '')) !== '' ? trim((string) $validated['promoSubtitle']) : null,
            'image_path' => '',
            'link_url' => trim((string) ($validated['promoLinkUrl'] ?? '')) !== '' ? trim((string) $validated['promoLinkUrl']) : null,
            'placement' => BannerPlacement::PromoStrip,
            'sort_order' => 1,
            'starts_at' => $this->promoStartsAt !== '' ? $this->promoStartsAt : null,
            'ends_at' => $this->promoEndsAt !== '' ? $this->promoEndsAt : null,
            'is_active' => (bool) $validated['promoActive'],
        ];

        $existingPromos = Banner::where('placement', BannerPlacement::PromoStrip)
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $primary = $existingPromos->first();

        if ($primary) {
            $this->deleteStoredFile($primary->image_path);
            $primary->update($payload);

            foreach ($existingPromos->slice(1) as $extra) {
                $this->deleteStoredFile($extra->image_path);
                $extra->delete();
            }
        } else {
            Banner::create($payload);
        }

        $this->statusMessage = 'Promo strip saved to database.';
    }

    public function clearPromoStrip(): void
    {
        $promos = Banner::where('placement', BannerPlacement::PromoStrip)->get();

        foreach ($promos as $promo) {
            $this->deleteStoredFile($promo->image_path);
            $promo->delete();
        }

        $this->loadFromDatabase();
        $this->statusMessage = 'Promo strip cleared from database.';
    }

    public function addHeroMetric(): void
    {
        $this->heroMetrics[] = ['value' => '', 'label' => ''];
    }

    public function removeHeroMetric(int $index): void
    {
        unset($this->heroMetrics[$index]);
        $this->heroMetrics = array_values($this->heroMetrics);
    }

    public function saveHeroSection(): void
    {
        $this->validate([
            'heroBadge' => ['nullable', 'string', 'max:120'],
            'heroInnovationLabel' => ['nullable', 'string', 'max:80'],
            'heroInnovationTitle' => ['nullable', 'string', 'max:120'],
            'heroSecondaryImage' => ['nullable', 'string', 'max:255'],
            'heroSecondaryUpload' => ['nullable', 'image', 'max:3072'],
            'heroMetrics' => ['array'],
            'heroMetrics.*.value' => ['nullable', 'string', 'max:40'],
            'heroMetrics.*.label' => ['nullable', 'string', 'max:80'],
        ]);

        if ($this->heroSecondaryUpload) {
            $this->deleteStoredFile($this->heroSecondaryImage);
            $this->heroSecondaryImage = $this->storeUpload($this->heroSecondaryUpload, 'cms/hero');
            $this->heroSecondaryUpload = null;
        }

        $cleanMetrics = array_values(array_filter(
            $this->heroMetrics,
            fn (array $m) => trim($m['value'] ?? '') !== '' && trim($m['label'] ?? '') !== ''
        ));

        $this->upsertSetting('hero.badge', trim($this->heroBadge), SettingType::String, 'hero');
        $this->upsertSetting('hero.innovation_label', trim($this->heroInnovationLabel), SettingType::String, 'hero');
        $this->upsertSetting('hero.innovation_title', trim($this->heroInnovationTitle), SettingType::String, 'hero');
        $this->upsertSetting('hero.secondary_image', trim($this->heroSecondaryImage), SettingType::Image, 'hero');
        $this->upsertSetting('hero.metrics', json_encode($cleanMetrics), SettingType::Json, 'hero');

        $this->heroMetrics = count($cleanMetrics) > 0 ? $cleanMetrics : [['value' => '', 'label' => '']];
        $this->statusMessage = 'Hero section settings saved to database.';
    }

    public function clearHeroSection(): void
    {
        $this->deleteStoredFile($this->heroSecondaryImage);
        SiteSetting::where('group', 'hero')->delete();
        $this->loadFromDatabase();
        $this->statusMessage = 'Hero section settings cleared.';
    }

    public function addGalleryPhoto(): void
    {
        $this->validate([
            'newGalleryUpload' => ['required', 'image', 'max:3072'],
            'newGalleryCaption' => ['required', 'string', 'max:255'],
        ]);

        $path = $this->storeUpload($this->newGalleryUpload, 'cms/about');
        $this->aboutGallery[] = [
            'path' => $path,
            'caption' => trim($this->newGalleryCaption),
        ];

        $this->upsertSetting('about.gallery', json_encode($this->aboutGallery), SettingType::Json, 'about');

        $this->newGalleryUpload = null;
        $this->newGalleryCaption = '';
        $this->statusMessage = 'Gallery photo uploaded and saved.';
    }

    public function removeGalleryPhoto(int $index): void
    {
        if (! isset($this->aboutGallery[$index])) {
            return;
        }

        $this->deleteStoredFile($this->aboutGallery[$index]['path'] ?? '');
        unset($this->aboutGallery[$index]);
        $this->aboutGallery = array_values($this->aboutGallery);
        $this->upsertSetting('about.gallery', json_encode($this->aboutGallery), SettingType::Json, 'about');
        $this->statusMessage = 'Gallery photo removed.';
    }

    public function saveAboutSection(): void
    {
        $this->validate([
            'aboutEyebrow' => ['nullable', 'string', 'max:80'],
            'aboutTitle' => ['required', 'string', 'max:200'],
            'aboutBody1' => ['required', 'string', 'max:2000'],
            'aboutBody2' => ['nullable', 'string', 'max:2000'],
            'aboutSustainabilityEnabled' => ['boolean'],
            'aboutGramsPerSachet' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
        ]);

        $this->upsertSetting('about.eyebrow', trim($this->aboutEyebrow) ?: 'About Seduh', SettingType::String, 'about');
        $this->upsertSetting('about.title', trim($this->aboutTitle), SettingType::String, 'about');
        $this->upsertSetting('about.body_1', trim($this->aboutBody1), SettingType::Text, 'about');
        $this->upsertSetting('about.body_2', trim($this->aboutBody2), SettingType::Text, 'about');
        $this->upsertSetting('about.sustainability_enabled', $this->aboutSustainabilityEnabled ? 'true' : 'false', SettingType::Boolean, 'about');
        $this->upsertSetting('about.grams_per_sachet', trim($this->aboutGramsPerSachet) ?: '4.5', SettingType::String, 'about');
        $this->upsertSetting('about.gallery', json_encode(array_values($this->aboutGallery)), SettingType::Json, 'about');

        $this->statusMessage = 'About section saved to database.';
    }

    public function clearAboutSection(): void
    {
        foreach ($this->aboutGallery as $item) {
            $this->deleteStoredFile($item['path'] ?? '');
        }
        SiteSetting::where('group', 'about')->delete();
        $this->loadFromDatabase();
        $this->statusMessage = 'About section cleared from database.';
    }

    public function addHowStep(): void
    {
        $nextNumber = str_pad((string) (count($this->howSteps) + 1), 2, '0', STR_PAD_LEFT);
        $this->howSteps[] = [
            'number' => $nextNumber,
            'title_hot' => '',
            'desc_hot' => '',
            'title_iced' => '',
            'desc_iced' => '',
        ];
    }

    public function removeHowStep(int $index): void
    {
        unset($this->howSteps[$index]);
        $this->howSteps = array_values($this->howSteps);
    }

    public function saveHowItWorksSection(): void
    {
        $this->validate([
            'howEyebrow' => ['nullable', 'string', 'max:80'],
            'howTitle' => ['required', 'string', 'max:180'],
            'howSubtitle' => ['nullable', 'string', 'max:500'],
            'howHotImage' => ['nullable', 'string', 'max:255'],
            'howIcedImage' => ['nullable', 'string', 'max:255'],
            'howHotUpload' => ['nullable', 'image', 'max:3072'],
            'howIcedUpload' => ['nullable', 'image', 'max:3072'],
            'howSteps' => ['required', 'array', 'min:1'],
            'howSteps.*.title_hot' => ['required', 'string', 'max:120'],
            'howSteps.*.desc_hot' => ['required', 'string', 'max:400'],
            'howSteps.*.title_iced' => ['required', 'string', 'max:120'],
            'howSteps.*.desc_iced' => ['required', 'string', 'max:400'],
        ]);

        if ($this->howHotUpload) {
            $this->deleteStoredFile($this->howHotImage);
            $this->howHotImage = $this->storeUpload($this->howHotUpload, 'cms/how-it-works');
            $this->howHotUpload = null;
        }

        if ($this->howIcedUpload) {
            $this->deleteStoredFile($this->howIcedImage);
            $this->howIcedImage = $this->storeUpload($this->howIcedUpload, 'cms/how-it-works');
            $this->howIcedUpload = null;
        }

        $cleanSteps = [];
        foreach (array_values($this->howSteps) as $idx => $step) {
            $cleanSteps[] = [
                'number' => trim($step['number'] ?? '') ?: str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'title_hot' => trim($step['title_hot']),
                'desc_hot' => trim($step['desc_hot']),
                'title_iced' => trim($step['title_iced']),
                'desc_iced' => trim($step['desc_iced']),
            ];
        }

        $this->upsertSetting('how_it_works.eyebrow', trim($this->howEyebrow) ?: 'How It Works', SettingType::String, 'how_it_works');
        $this->upsertSetting('how_it_works.title', trim($this->howTitle), SettingType::String, 'how_it_works');
        $this->upsertSetting('how_it_works.subtitle', trim($this->howSubtitle), SettingType::Text, 'how_it_works');
        $this->upsertSetting('how_it_works.hot_image', trim($this->howHotImage), SettingType::Image, 'how_it_works');
        $this->upsertSetting('how_it_works.iced_image', trim($this->howIcedImage), SettingType::Image, 'how_it_works');
        $this->upsertSetting('how_it_works.steps', json_encode($cleanSteps), SettingType::Json, 'how_it_works');

        $this->howSteps = $cleanSteps;
        $this->statusMessage = 'How It Works section saved to database.';
    }

    public function clearHowItWorksSection(): void
    {
        $this->deleteStoredFile($this->howHotImage);
        $this->deleteStoredFile($this->howIcedImage);
        SiteSetting::where('group', 'how_it_works')->delete();
        $this->loadFromDatabase();
        $this->statusMessage = 'How It Works section cleared from database.';
    }

    public function saveShopSection(): void
    {
        $this->validate([
            'shopEyebrow' => ['nullable', 'string', 'max:80'],
            'shopTitle' => ['nullable', 'string', 'max:200'],
            'shopSubtitle' => ['nullable', 'string', 'max:600'],
        ]);

        $this->upsertSetting('shop.eyebrow', trim($this->shopEyebrow), SettingType::String, 'shop');
        $this->upsertSetting('shop.title', trim($this->shopTitle), SettingType::String, 'shop');
        $this->upsertSetting('shop.subtitle', trim($this->shopSubtitle), SettingType::Text, 'shop');

        $this->statusMessage = 'Shop section intro saved to database.';
    }

    public function clearShopSection(): void
    {
        SiteSetting::where('group', 'shop')->delete();
        $this->loadFromDatabase();
        $this->statusMessage = 'Shop intro copy cleared from database.';
    }

    public function saveFooterSection(): void
    {
        $this->validate([
            'storeName' => ['nullable', 'string', 'max:80'],
            'storeTagline' => ['nullable', 'string', 'max:160'],
            'storeFooterDescription' => ['nullable', 'string', 'max:600'],
            'storeFooterBadge' => ['nullable', 'string', 'max:120'],
            'storeLocation' => ['nullable', 'string', 'max:160'],
            'storeContactEmail' => ['nullable', 'email', 'max:160'],
        ]);

        $this->upsertSetting('store.name', trim($this->storeName), SettingType::String, 'general');
        $this->upsertSetting('store.tagline', trim($this->storeTagline), SettingType::String, 'general');
        $this->upsertSetting('store.footer_description', trim($this->storeFooterDescription), SettingType::Text, 'general');
        $this->upsertSetting('store.footer_badge', trim($this->storeFooterBadge), SettingType::String, 'general');
        $this->upsertSetting('store.location', trim($this->storeLocation), SettingType::String, 'general');
        $this->upsertSetting('store.contact_email', trim($this->storeContactEmail), SettingType::String, 'contact');

        $this->statusMessage = 'Footer & brand identity saved to database.';
    }

    public function clearFooterSection(): void
    {
        SiteSetting::whereIn('key', [
            'store.name',
            'store.tagline',
            'store.footer_description',
            'store.footer_badge',
            'store.location',
            'store.contact_email',
        ])->delete();

        $this->loadFromDatabase();
        $this->statusMessage = 'Footer & brand identity settings cleared from database.';
    }

    public function resolveImageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        if (Str::startsWith($path, 'seduh-assets/')) {
            return asset($path);
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $storage */
        $storage = Storage::disk($this->uploadDisk());

        return $storage->url($path);
    }

    private function upsertSetting(string $key, string $value, SettingType $type, string $group): void
    {
        if ($value === '' && ! in_array($type, [SettingType::Boolean, SettingType::Json], true)) {
            SiteSetting::where('key', $key)->delete();

            return;
        }

        SiteSetting::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => $type,
                'group' => $group,
                'updated_by' => Auth::id(),
            ]
        );
    }

    private function uploadDisk(): string
    {
        return config('filesystems.default') === 'local' ? 'public' : (string) config('filesystems.default');
    }

    private function storeUpload(mixed $file, string $directory): string
    {
        return (string) $file->store($directory, $this->uploadDisk());
    }

    private function deleteStoredFile(?string $path): void
    {
        if (! $path || Str::startsWith($path, ['seduh-assets/', 'http://', 'https://', '/'])) {
            return;
        }

        Storage::disk($this->uploadDisk())->delete($path);
    }

    public function render()
    {
        return view('livewire.admin.homepage-section-manager');
    }
}
