<?php

namespace App\Livewire\Admin;

use App\Enums\BannerPlacement;
use App\Enums\SettingType;
use App\Models\Banner;
use App\Models\SiteSetting;
use App\Services\TranslationHelperService;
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

    public string $promoTitleId = '';

    public string $promoSubtitle = '';

    public string $promoSubtitleId = '';

    public string $promoLinkUrl = '';

    public string $promoStartsAt = '';

    public string $promoEndsAt = '';

    public bool $promoActive = true;

    // Section 1: Hero Content Feeder
    public string $heroBadge = '';

    public string $heroBadgeId = '';

    public string $heroInnovationLabel = '';

    public string $heroInnovationLabelId = '';

    public string $heroInnovationTitle = '';

    public string $heroInnovationTitleId = '';

    public string $heroSecondaryImage = '';

    public $heroSecondaryUpload = null;

    /** @var array<int, array{value: string, label: string, value_id?: string, label_id?: string}> */
    public array $heroMetrics = [];

    // Section 2: About & Brand Gallery Feeder
    public string $aboutEyebrow = '';

    public string $aboutEyebrowId = '';

    public string $aboutTitle = '';

    public string $aboutTitleId = '';

    public string $aboutBody1 = '';

    public string $aboutBody1Id = '';

    public string $aboutBody2 = '';

    public string $aboutBody2Id = '';

    public bool $aboutSustainabilityEnabled = true;

    public string $aboutGramsPerSachet = '4.5';

    /** @var array<int, array{path: string, caption: string, caption_id?: string}> */
    public array $aboutGallery = [];

    public $newGalleryUpload = null;

    public string $newGalleryCaption = '';

    public string $newGalleryCaptionId = '';

    // Section 4: How It Works Feeder
    public string $howEyebrow = '';

    public string $howEyebrowId = '';

    public string $howTitle = '';

    public string $howTitleId = '';

    public string $howSubtitle = '';

    public string $howSubtitleId = '';

    public string $howHotImage = '';

    public string $howIcedImage = '';

    public $howHotUpload = null;

    public $howIcedUpload = null;

    /** @var array<int, array<string, string>> */
    public array $howSteps = [];

    // Section 5: Shop Intro Feeder
    public string $shopEyebrow = '';

    public string $shopEyebrowId = '';

    public string $shopTitle = '';

    public string $shopTitleId = '';

    public string $shopSubtitle = '';

    public string $shopSubtitleId = '';

    // Footer & Brand Identity Feeder
    public string $storeName = '';

    public string $storeTagline = '';

    public string $storeTaglineId = '';

    public string $storeFooterDescription = '';

    public string $storeFooterDescriptionId = '';

    public string $storeFooterBadge = '';

    public string $storeFooterBadgeId = '';

    public string $storeLocation = '';

    public string $storeLocationId = '';

    public string $storeContactEmail = '';

    public ?string $statusMessage = null;

    public ?string $translationNotice = null;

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
        $this->promoTitleId = $promo ? (string) ($promo->title_id ?? '') : '';
        $this->promoSubtitle = $promo ? (string) ($promo->subtitle ?? '') : '';
        $this->promoSubtitleId = $promo ? (string) ($promo->subtitle_id ?? '') : '';
        $this->promoLinkUrl = $promo ? (string) ($promo->link_url ?? '') : '';
        $this->promoStartsAt = $promo?->starts_at ? $promo->starts_at->format('Y-m-d\TH:i') : '';
        $this->promoEndsAt = $promo?->ends_at ? $promo->ends_at->format('Y-m-d\TH:i') : '';
        $this->promoActive = $promo ? (bool) $promo->is_active : true;

        $this->heroBadge = (string) SiteSetting::getValue('hero.badge', '');
        $this->heroBadgeId = (string) (SiteSetting::find('hero.badge')?->value_id ?? '');
        $this->heroInnovationLabel = (string) SiteSetting::getValue('hero.innovation_label', '');
        $this->heroInnovationLabelId = (string) (SiteSetting::find('hero.innovation_label')?->value_id ?? '');
        $this->heroInnovationTitle = (string) SiteSetting::getValue('hero.innovation_title', '');
        $this->heroInnovationTitleId = (string) (SiteSetting::find('hero.innovation_title')?->value_id ?? '');
        $this->heroSecondaryImage = (string) SiteSetting::getValue('hero.secondary_image', '');
        $metrics = SiteSetting::getValue('hero.metrics', []);
        $metricsId = $this->decodeSettingJsonId('hero.metrics');
        if (is_array($metrics) && count($metrics) > 0) {
            $this->heroMetrics = [];
            foreach (array_values($metrics) as $idx => $metric) {
                $idMetric = $metricsId[$idx] ?? [];
                $this->heroMetrics[] = [
                    'value' => (string) ($metric['value'] ?? ''),
                    'label' => (string) ($metric['label'] ?? ''),
                    'value_id' => (string) ($idMetric['value'] ?? ''),
                    'label_id' => (string) ($idMetric['label'] ?? ''),
                ];
            }
        } else {
            $this->heroMetrics = [['value' => '', 'label' => '', 'value_id' => '', 'label_id' => '']];
        }

        $this->aboutEyebrow = (string) SiteSetting::getValue('about.eyebrow', '');
        $this->aboutEyebrowId = (string) (SiteSetting::find('about.eyebrow')?->value_id ?? '');
        $this->aboutTitle = (string) SiteSetting::getValue('about.title', '');
        $this->aboutTitleId = (string) (SiteSetting::find('about.title')?->value_id ?? '');
        $this->aboutBody1 = (string) SiteSetting::getValue('about.body_1', '');
        $this->aboutBody1Id = (string) (SiteSetting::find('about.body_1')?->value_id ?? '');
        $this->aboutBody2 = (string) SiteSetting::getValue('about.body_2', '');
        $this->aboutBody2Id = (string) (SiteSetting::find('about.body_2')?->value_id ?? '');
        $this->aboutSustainabilityEnabled = (bool) SiteSetting::getValue('about.sustainability_enabled', false);
        $this->aboutGramsPerSachet = (string) SiteSetting::getValue('about.grams_per_sachet', '4.5');
        $gallery = SiteSetting::getValue('about.gallery', []);
        $galleryId = $this->decodeSettingJsonId('about.gallery');
        $this->aboutGallery = [];
        if (is_array($gallery)) {
            foreach (array_values($gallery) as $idx => $photo) {
                $idPhoto = $galleryId[$idx] ?? [];
                $this->aboutGallery[] = [
                    'path' => (string) ($photo['path'] ?? ''),
                    'caption' => (string) ($photo['caption'] ?? ''),
                    'caption_id' => (string) ($idPhoto['caption'] ?? ''),
                ];
            }
        }

        $this->howEyebrow = (string) SiteSetting::getValue('how_it_works.eyebrow', '');
        $this->howEyebrowId = (string) (SiteSetting::find('how_it_works.eyebrow')?->value_id ?? '');
        $this->howTitle = (string) SiteSetting::getValue('how_it_works.title', '');
        $this->howTitleId = (string) (SiteSetting::find('how_it_works.title')?->value_id ?? '');
        $this->howSubtitle = (string) SiteSetting::getValue('how_it_works.subtitle', '');
        $this->howSubtitleId = (string) (SiteSetting::find('how_it_works.subtitle')?->value_id ?? '');
        $this->howHotImage = (string) SiteSetting::getValue('how_it_works.hot_image', '');
        $this->howIcedImage = (string) SiteSetting::getValue('how_it_works.iced_image', '');
        $steps = SiteSetting::getValue('how_it_works.steps', []);
        $stepsId = $this->decodeSettingJsonId('how_it_works.steps');
        if (is_array($steps) && count($steps) > 0) {
            $this->howSteps = [];
            foreach (array_values($steps) as $idx => $step) {
                $idStep = $stepsId[$idx] ?? [];
                $this->howSteps[] = [
                    'number' => (string) ($step['number'] ?? str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT)),
                    'title_hot' => (string) ($step['title_hot'] ?? ''),
                    'desc_hot' => (string) ($step['desc_hot'] ?? ''),
                    'title_iced' => (string) ($step['title_iced'] ?? ''),
                    'desc_iced' => (string) ($step['desc_iced'] ?? ''),
                    'title_hot_id' => (string) ($idStep['title_hot'] ?? ''),
                    'desc_hot_id' => (string) ($idStep['desc_hot'] ?? ''),
                    'title_iced_id' => (string) ($idStep['title_iced'] ?? ''),
                    'desc_iced_id' => (string) ($idStep['desc_iced'] ?? ''),
                ];
            }
        } else {
            $this->howSteps = [
                [
                    'number' => '01',
                    'title_hot' => '',
                    'desc_hot' => '',
                    'title_iced' => '',
                    'desc_iced' => '',
                    'title_hot_id' => '',
                    'desc_hot_id' => '',
                    'title_iced_id' => '',
                    'desc_iced_id' => '',
                ],
            ];
        }

        $this->shopEyebrow = (string) SiteSetting::getValue('shop.eyebrow', '');
        $this->shopEyebrowId = (string) (SiteSetting::find('shop.eyebrow')?->value_id ?? '');
        $this->shopTitle = (string) SiteSetting::getValue('shop.title', '');
        $this->shopTitleId = (string) (SiteSetting::find('shop.title')?->value_id ?? '');
        $this->shopSubtitle = (string) SiteSetting::getValue('shop.subtitle', '');
        $this->shopSubtitleId = (string) (SiteSetting::find('shop.subtitle')?->value_id ?? '');

        $this->storeName = (string) SiteSetting::getValue('store.name', '');
        $this->storeTagline = (string) SiteSetting::getValue('store.tagline', '');
        $this->storeTaglineId = (string) (SiteSetting::find('store.tagline')?->value_id ?? '');
        $this->storeFooterDescription = (string) SiteSetting::getValue('store.footer_description', '');
        $this->storeFooterDescriptionId = (string) (SiteSetting::find('store.footer_description')?->value_id ?? '');
        $this->storeFooterBadge = (string) SiteSetting::getValue('store.footer_badge', '');
        $this->storeFooterBadgeId = (string) (SiteSetting::find('store.footer_badge')?->value_id ?? '');
        $this->storeLocation = (string) SiteSetting::getValue('store.location', '');
        $this->storeLocationId = (string) (SiteSetting::find('store.location')?->value_id ?? '');
        $this->storeContactEmail = (string) SiteSetting::getValue('store.contact_email', '');
    }

    public function autoFillPromoIndonesian(TranslationHelperService $translator): void
    {
        $this->applyAutoFillMap($translator, [
            'promoTitleId' => $this->promoTitle,
            'promoSubtitleId' => $this->promoSubtitle,
        ], 'Promo Strip');
    }

    public function autoFillHeroIndonesian(TranslationHelperService $translator): void
    {
        $this->applyAutoFillMap($translator, [
            'heroBadgeId' => $this->heroBadge,
            'heroInnovationLabelId' => $this->heroInnovationLabel,
            'heroInnovationTitleId' => $this->heroInnovationTitle,
        ], 'Hero section');

        foreach ($this->heroMetrics as $idx => $metric) {
            if (trim((string) ($metric['label'] ?? '')) !== '') {
                $translatedLabel = $translator->translateToIndonesian((string) $metric['label']);
                if ($translatedLabel !== null) {
                    $this->heroMetrics[$idx]['label_id'] = $translatedLabel;
                }
            }
        }
    }

    public function autoFillAboutIndonesian(TranslationHelperService $translator): void
    {
        $this->applyAutoFillMap($translator, [
            'aboutEyebrowId' => $this->aboutEyebrow,
            'aboutTitleId' => $this->aboutTitle,
            'aboutBody1Id' => $this->aboutBody1,
            'aboutBody2Id' => $this->aboutBody2,
        ], 'About section');
    }

    public function autoFillHowItWorksIndonesian(TranslationHelperService $translator): void
    {
        $this->applyAutoFillMap($translator, [
            'howEyebrowId' => $this->howEyebrow,
            'howTitleId' => $this->howTitle,
            'howSubtitleId' => $this->howSubtitle,
        ], 'How It Works section');

        foreach ($this->howSteps as $idx => $step) {
            foreach (['title_hot' => 'title_hot_id', 'desc_hot' => 'desc_hot_id', 'title_iced' => 'title_iced_id', 'desc_iced' => 'desc_iced_id'] as $enKey => $idKey) {
                $source = trim((string) ($step[$enKey] ?? ''));
                if ($source !== '') {
                    $translated = $translator->translateToIndonesian($source);
                    if ($translated !== null) {
                        $this->howSteps[$idx][$idKey] = $translated;
                    }
                }
            }
        }
    }

    public function autoFillShopIndonesian(TranslationHelperService $translator): void
    {
        $this->applyAutoFillMap($translator, [
            'shopEyebrowId' => $this->shopEyebrow,
            'shopTitleId' => $this->shopTitle,
            'shopSubtitleId' => $this->shopSubtitle,
        ], 'Shop Intro');
    }

    public function autoFillFooterIndonesian(TranslationHelperService $translator): void
    {
        $this->applyAutoFillMap($translator, [
            'storeTaglineId' => $this->storeTagline,
            'storeFooterDescriptionId' => $this->storeFooterDescription,
            'storeFooterBadgeId' => $this->storeFooterBadge,
            'storeLocationId' => $this->storeLocation,
        ], 'Footer & Brand Identity');
    }

    /**
     * @param  array<string, string>  $map
     */
    private function applyAutoFillMap(TranslationHelperService $translator, array $map, string $sectionLabel): void
    {
        $this->translationNotice = null;
        $result = $translator->translateFields($map);

        if ($result['filled'] === 0 && $result['failed'] === 0) {
            $this->translationNotice = "Enter English {$sectionLabel} text first before clicking Auto-fill ID.";

            return;
        }

        foreach ($result['translated'] as $property => $value) {
            $this->{$property} = $value;
        }

        $this->translationNotice = $result['failed'] > 0
            ? ($result['filled'] > 0
                ? "Partially pre-filled Indonesian {$sectionLabel} fields. Review and click Save."
                : "Translation helper is currently unreachable for {$sectionLabel}. Enter Indonesian fields manually.")
            : "Pre-filled Indonesian {$sectionLabel} fields (unsaved). Review and click Save to persist.";
    }

    public function savePromoStrip(): void
    {
        $validated = $this->validate([
            'promoTitle' => ['required', 'string', 'max:150'],
            'promoTitleId' => ['nullable', 'string', 'max:150'],
            'promoSubtitle' => ['nullable', 'string', 'max:255'],
            'promoSubtitleId' => ['nullable', 'string', 'max:255'],
            'promoLinkUrl' => ['nullable', 'string', 'max:255'],
            'promoStartsAt' => ['nullable', 'date'],
            'promoEndsAt' => ['nullable', 'date', 'after_or_equal:promoStartsAt'],
            'promoActive' => ['boolean'],
        ]);

        $payload = [
            'title' => trim($validated['promoTitle']),
            'title_id' => trim((string) ($validated['promoTitleId'] ?? '')) !== '' ? trim((string) $validated['promoTitleId']) : null,
            'subtitle' => trim((string) ($validated['promoSubtitle'] ?? '')) !== '' ? trim((string) $validated['promoSubtitle']) : null,
            'subtitle_id' => trim((string) ($validated['promoSubtitleId'] ?? '')) !== '' ? trim((string) $validated['promoSubtitleId']) : null,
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
        $this->heroMetrics[] = ['value' => '', 'label' => '', 'value_id' => '', 'label_id' => ''];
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
            'heroBadgeId' => ['nullable', 'string', 'max:120'],
            'heroInnovationLabel' => ['nullable', 'string', 'max:80'],
            'heroInnovationLabelId' => ['nullable', 'string', 'max:80'],
            'heroInnovationTitle' => ['nullable', 'string', 'max:120'],
            'heroInnovationTitleId' => ['nullable', 'string', 'max:120'],
            'heroSecondaryImage' => ['nullable', 'string', 'max:255'],
            'heroSecondaryUpload' => ['nullable', 'image', 'max:3072'],
            'heroMetrics' => ['array'],
            'heroMetrics.*.value' => ['nullable', 'string', 'max:40'],
            'heroMetrics.*.label' => ['nullable', 'string', 'max:80'],
            'heroMetrics.*.value_id' => ['nullable', 'string', 'max:40'],
            'heroMetrics.*.label_id' => ['nullable', 'string', 'max:80'],
        ]);

        if ($this->heroSecondaryUpload) {
            $this->deleteStoredFile($this->heroSecondaryImage);
            $this->heroSecondaryImage = $this->storeUpload($this->heroSecondaryUpload, 'cms/hero');
            $this->heroSecondaryUpload = null;
        }

        $filteredMetrics = array_values(array_filter(
            $this->heroMetrics,
            fn (array $m) => trim($m['value'] ?? '') !== '' && trim($m['label'] ?? '') !== ''
        ));

        $cleanMetricsEn = array_map(fn (array $m): array => [
            'value' => trim((string) $m['value']),
            'label' => trim((string) $m['label']),
        ], $filteredMetrics);

        $hasAnyMetricId = collect($filteredMetrics)->contains(
            fn (array $m) => trim((string) ($m['value_id'] ?? '')) !== '' || trim((string) ($m['label_id'] ?? '')) !== ''
        );

        $cleanMetricsIdJson = $hasAnyMetricId
            ? json_encode(array_map(fn (array $m): array => [
                'value' => trim((string) ($m['value_id'] ?? '')) !== '' ? trim((string) $m['value_id']) : trim((string) $m['value']),
                'label' => trim((string) ($m['label_id'] ?? '')) !== '' ? trim((string) $m['label_id']) : trim((string) $m['label']),
            ], $filteredMetrics))
            : null;

        $this->upsertSetting('hero.badge', trim($this->heroBadge), SettingType::String, 'hero', $this->heroBadgeId);
        $this->upsertSetting('hero.innovation_label', trim($this->heroInnovationLabel), SettingType::String, 'hero', $this->heroInnovationLabelId);
        $this->upsertSetting('hero.innovation_title', trim($this->heroInnovationTitle), SettingType::String, 'hero', $this->heroInnovationTitleId);
        $this->upsertSetting('hero.secondary_image', trim($this->heroSecondaryImage), SettingType::Image, 'hero');
        $this->upsertSetting('hero.metrics', (string) json_encode($cleanMetricsEn), SettingType::Json, 'hero', $cleanMetricsIdJson);

        $this->heroMetrics = count($filteredMetrics) > 0
            ? $filteredMetrics
            : [['value' => '', 'label' => '', 'value_id' => '', 'label_id' => '']];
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
            'newGalleryCaptionId' => ['nullable', 'string', 'max:255'],
        ]);

        $path = $this->storeUpload($this->newGalleryUpload, 'cms/about');
        $this->aboutGallery[] = [
            'path' => $path,
            'caption' => trim($this->newGalleryCaption),
            'caption_id' => trim($this->newGalleryCaptionId),
        ];

        $this->persistAboutGallery();

        $this->newGalleryUpload = null;
        $this->newGalleryCaption = '';
        $this->newGalleryCaptionId = '';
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
        $this->persistAboutGallery();
        $this->statusMessage = 'Gallery photo removed.';
    }

    public function saveAboutSection(): void
    {
        $this->validate([
            'aboutEyebrow' => ['nullable', 'string', 'max:80'],
            'aboutEyebrowId' => ['nullable', 'string', 'max:80'],
            'aboutTitle' => ['required', 'string', 'max:200'],
            'aboutTitleId' => ['nullable', 'string', 'max:200'],
            'aboutBody1' => ['required', 'string', 'max:2000'],
            'aboutBody1Id' => ['nullable', 'string', 'max:2000'],
            'aboutBody2' => ['nullable', 'string', 'max:2000'],
            'aboutBody2Id' => ['nullable', 'string', 'max:2000'],
            'aboutSustainabilityEnabled' => ['boolean'],
            'aboutGramsPerSachet' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
        ]);

        $this->upsertSetting('about.eyebrow', trim($this->aboutEyebrow) ?: 'About Seduh', SettingType::String, 'about', $this->aboutEyebrowId);
        $this->upsertSetting('about.title', trim($this->aboutTitle), SettingType::String, 'about', $this->aboutTitleId);
        $this->upsertSetting('about.body_1', trim($this->aboutBody1), SettingType::Text, 'about', $this->aboutBody1Id);
        $this->upsertSetting('about.body_2', trim($this->aboutBody2), SettingType::Text, 'about', $this->aboutBody2Id);
        $this->upsertSetting('about.sustainability_enabled', $this->aboutSustainabilityEnabled ? 'true' : 'false', SettingType::Boolean, 'about');
        $this->upsertSetting('about.grams_per_sachet', trim($this->aboutGramsPerSachet) ?: '4.5', SettingType::String, 'about');
        $this->persistAboutGallery();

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
            'title_hot_id' => '',
            'desc_hot_id' => '',
            'title_iced_id' => '',
            'desc_iced_id' => '',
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
            'howEyebrowId' => ['nullable', 'string', 'max:80'],
            'howTitle' => ['required', 'string', 'max:180'],
            'howTitleId' => ['nullable', 'string', 'max:180'],
            'howSubtitle' => ['nullable', 'string', 'max:500'],
            'howSubtitleId' => ['nullable', 'string', 'max:500'],
            'howHotImage' => ['nullable', 'string', 'max:255'],
            'howIcedImage' => ['nullable', 'string', 'max:255'],
            'howHotUpload' => ['nullable', 'image', 'max:3072'],
            'howIcedUpload' => ['nullable', 'image', 'max:3072'],
            'howSteps' => ['required', 'array', 'min:1'],
            'howSteps.*.title_hot' => ['required', 'string', 'max:120'],
            'howSteps.*.desc_hot' => ['required', 'string', 'max:400'],
            'howSteps.*.title_iced' => ['required', 'string', 'max:120'],
            'howSteps.*.desc_iced' => ['required', 'string', 'max:400'],
            'howSteps.*.title_hot_id' => ['nullable', 'string', 'max:120'],
            'howSteps.*.desc_hot_id' => ['nullable', 'string', 'max:400'],
            'howSteps.*.title_iced_id' => ['nullable', 'string', 'max:120'],
            'howSteps.*.desc_iced_id' => ['nullable', 'string', 'max:400'],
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

        $cleanStepsEn = [];
        $cleanStepsId = [];
        $hasAnyStepId = false;

        foreach (array_values($this->howSteps) as $idx => $step) {
            $num = trim((string) ($step['number'] ?? '')) ?: str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
            $en = [
                'number' => $num,
                'title_hot' => trim((string) $step['title_hot']),
                'desc_hot' => trim((string) $step['desc_hot']),
                'title_iced' => trim((string) $step['title_iced']),
                'desc_iced' => trim((string) $step['desc_iced']),
            ];
            $cleanStepsEn[] = $en;

            $tHotId = trim((string) ($step['title_hot_id'] ?? ''));
            $dHotId = trim((string) ($step['desc_hot_id'] ?? ''));
            $tIcedId = trim((string) ($step['title_iced_id'] ?? ''));
            $dIcedId = trim((string) ($step['desc_iced_id'] ?? ''));
            if ($tHotId !== '' || $dHotId !== '' || $tIcedId !== '' || $dIcedId !== '') {
                $hasAnyStepId = true;
            }

            $cleanStepsId[] = [
                'number' => $num,
                'title_hot' => $tHotId !== '' ? $tHotId : $en['title_hot'],
                'desc_hot' => $dHotId !== '' ? $dHotId : $en['desc_hot'],
                'title_iced' => $tIcedId !== '' ? $tIcedId : $en['title_iced'],
                'desc_iced' => $dIcedId !== '' ? $dIcedId : $en['desc_iced'],
            ];
        }

        $this->upsertSetting('how_it_works.eyebrow', trim($this->howEyebrow) ?: 'How It Works', SettingType::String, 'how_it_works', $this->howEyebrowId);
        $this->upsertSetting('how_it_works.title', trim($this->howTitle), SettingType::String, 'how_it_works', $this->howTitleId);
        $this->upsertSetting('how_it_works.subtitle', trim($this->howSubtitle), SettingType::Text, 'how_it_works', $this->howSubtitleId);
        $this->upsertSetting('how_it_works.hot_image', trim($this->howHotImage), SettingType::Image, 'how_it_works');
        $this->upsertSetting('how_it_works.iced_image', trim($this->howIcedImage), SettingType::Image, 'how_it_works');
        $this->upsertSetting(
            'how_it_works.steps',
            (string) json_encode($cleanStepsEn),
            SettingType::Json,
            'how_it_works',
            $hasAnyStepId ? (string) json_encode($cleanStepsId) : null
        );

        $this->loadFromDatabase();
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
            'shopEyebrowId' => ['nullable', 'string', 'max:80'],
            'shopTitle' => ['nullable', 'string', 'max:200'],
            'shopTitleId' => ['nullable', 'string', 'max:200'],
            'shopSubtitle' => ['nullable', 'string', 'max:600'],
            'shopSubtitleId' => ['nullable', 'string', 'max:600'],
        ]);

        $this->upsertSetting('shop.eyebrow', trim($this->shopEyebrow), SettingType::String, 'shop', $this->shopEyebrowId);
        $this->upsertSetting('shop.title', trim($this->shopTitle), SettingType::String, 'shop', $this->shopTitleId);
        $this->upsertSetting('shop.subtitle', trim($this->shopSubtitle), SettingType::Text, 'shop', $this->shopSubtitleId);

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
            'storeTaglineId' => ['nullable', 'string', 'max:160'],
            'storeFooterDescription' => ['nullable', 'string', 'max:600'],
            'storeFooterDescriptionId' => ['nullable', 'string', 'max:600'],
            'storeFooterBadge' => ['nullable', 'string', 'max:120'],
            'storeFooterBadgeId' => ['nullable', 'string', 'max:120'],
            'storeLocation' => ['nullable', 'string', 'max:160'],
            'storeLocationId' => ['nullable', 'string', 'max:160'],
            'storeContactEmail' => ['nullable', 'email', 'max:160'],
        ]);

        $this->upsertSetting('store.name', trim($this->storeName), SettingType::String, 'general');
        $this->upsertSetting('store.tagline', trim($this->storeTagline), SettingType::String, 'general', $this->storeTaglineId);
        $this->upsertSetting('store.footer_description', trim($this->storeFooterDescription), SettingType::Text, 'general', $this->storeFooterDescriptionId);
        $this->upsertSetting('store.footer_badge', trim($this->storeFooterBadge), SettingType::String, 'general', $this->storeFooterBadgeId);
        $this->upsertSetting('store.location', trim($this->storeLocation), SettingType::String, 'general', $this->storeLocationId);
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

    private function persistAboutGallery(): void
    {
        $cleanEn = [];
        $cleanId = [];
        $hasAnyId = false;

        foreach (array_values($this->aboutGallery) as $item) {
            $path = (string) ($item['path'] ?? '');
            $capEn = trim((string) ($item['caption'] ?? ''));
            $capId = trim((string) ($item['caption_id'] ?? ''));
            if ($capId !== '') {
                $hasAnyId = true;
            }

            $cleanEn[] = ['path' => $path, 'caption' => $capEn];
            $cleanId[] = ['path' => $path, 'caption' => $capId !== '' ? $capId : $capEn];
        }

        $this->upsertSetting(
            'about.gallery',
            (string) json_encode($cleanEn),
            SettingType::Json,
            'about',
            $hasAnyId ? (string) json_encode($cleanId) : null
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function decodeSettingJsonId(string $key): array
    {
        $rawId = SiteSetting::find($key)?->value_id;
        if (! is_string($rawId) || trim($rawId) === '') {
            return [];
        }

        $decoded = json_decode($rawId, true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    private function upsertSetting(string $key, string $value, SettingType $type, string $group, ?string $valueId = null): void
    {
        if ($value === '' && ! in_array($type, [SettingType::Boolean, SettingType::Json], true)) {
            SiteSetting::where('key', $key)->delete();

            return;
        }

        $storedValueId = ($valueId !== null && trim($valueId) !== '') ? trim($valueId) : null;

        SiteSetting::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'value_id' => $storedValueId,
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
