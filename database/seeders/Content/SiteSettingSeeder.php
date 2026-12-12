<?php

namespace Database\Seeders\Content;

use App\Enums\SettingType;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /**
     * Seed baseline site settings and all dynamic company profile section keys.
     */
    public function run(): void
    {
        $adminId = User::where('email', 'admin@seduh.test')->value('id');

        $settings = [
            ...$this->generalAndOperationalSettings(),
            ...$this->heroSettings(),
            ...$this->aboutSettings(),
            ...$this->howItWorksSettings(),
            ...$this->shopSettings(),
        ];

        foreach ($settings as $setting) {
            SiteSetting::updateOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'type' => $setting['type'],
                    'group' => $setting['group'],
                    'updated_by' => $adminId,
                ]
            );
        }
    }

    /**
     * @return list<array{key: string, value: string, type: SettingType, group: string}>
     */
    private function generalAndOperationalSettings(): array
    {
        return [
            ['key' => 'store.name', 'value' => 'Seduh', 'type' => SettingType::String, 'group' => 'general'],
            ['key' => 'store.tagline', 'value' => 'Dissolvable Seaweed Coffee Milk', 'type' => SettingType::String, 'group' => 'general'],
            ['key' => 'store.footer_description', 'value' => 'Born at BINUS University Venture Creation — handcrafted Indonesian Robusta & creamy milk wrapped inside an edible, zero-waste seaweed sachet that dissolves cleanly in seconds.', 'type' => SettingType::Text, 'group' => 'general'],
            ['key' => 'store.footer_badge', 'value' => '100% Plastic-Free Edible Seaweed Sachet', 'type' => SettingType::String, 'group' => 'general'],
            ['key' => 'store.location', 'value' => 'BINUS University — Kemanggisan, Jakarta', 'type' => SettingType::String, 'group' => 'general'],
            ['key' => 'store.contact_email', 'value' => 'hello@seduh.test', 'type' => SettingType::String, 'group' => 'contact'],
            ['key' => 'store.is_open', 'value' => 'true', 'type' => SettingType::Boolean, 'group' => 'operational'],
            ['key' => 'store.pickup_enabled', 'value' => 'true', 'type' => SettingType::Boolean, 'group' => 'operational'],
            ['key' => 'store.delivery_enabled', 'value' => 'true', 'type' => SettingType::Boolean, 'group' => 'operational'],
        ];
    }

    /**
     * @return list<array{key: string, value: string, type: SettingType, group: string}>
     */
    private function heroSettings(): array
    {
        return [
            ['key' => 'hero.badge', 'value' => 'BINUS Venture Creation • BiFest Startup', 'type' => SettingType::String, 'group' => 'hero'],
            ['key' => 'hero.innovation_label', 'value' => 'Core Innovation', 'type' => SettingType::String, 'group' => 'hero'],
            ['key' => 'hero.innovation_title', 'value' => 'Edible Seaweed Bag', 'type' => SettingType::String, 'group' => 'hero'],
            ['key' => 'hero.secondary_image', 'value' => 'seduh-assets/seduh-pouch.jpg', 'type' => SettingType::Image, 'group' => 'hero'],
            [
                'key' => 'hero.metrics',
                'value' => (string) json_encode([
                    ['value' => '20s', 'label' => 'Clean Dissolve'],
                    ['value' => '0g', 'label' => 'Sachet Plastic'],
                    ['value' => 'Rp 27K', 'label' => '20-Bag Pouch'],
                ]),
                'type' => SettingType::Json,
                'group' => 'hero',
            ],
        ];
    }

    /**
     * @return list<array{key: string, value: string, type: SettingType, group: string}>
     */
    private function aboutSettings(): array
    {
        return [
            ['key' => 'about.eyebrow', 'value' => 'About Seduh', 'type' => SettingType::String, 'group' => 'about'],
            ['key' => 'about.title', 'value' => 'Built by Students for Busy Days & Cleaner Mornings.', 'type' => SettingType::String, 'group' => 'about'],
            ['key' => 'about.body_1', 'value' => 'Coffee lovers between lectures, internships, and late-night project sprints usually face two compromises: overpriced cafe cups or instant coffee wrapped in non-recyclable foil plastic sachets.', 'type' => SettingType::Text, 'group' => 'about'],
            ['key' => 'about.body_2', 'value' => 'Seduh solves both. Developed at BINUS University, each sachet combines selected Indonesian Robusta beans and smooth creamer milk inside an edible seaweed film sourced sustainably. When warm water hits, the pouch itself melts completely into your drink.', 'type' => SettingType::Text, 'group' => 'about'],
            [
                'key' => 'about.gallery',
                'value' => (string) json_encode([
                    ['path' => 'seduh-assets/seduh-cup-balcony.jpg', 'caption' => 'Golden-hour iced Seduh Latte crafted for campus study breaks.'],
                    ['path' => 'seduh-assets/seduh-cup-swirl.jpg', 'caption' => 'Rich Robusta caramel notes swirling naturally with creamy milk.'],
                    ['path' => 'seduh-assets/seduh-cup-hand.jpg', 'caption' => 'Grab-and-go convenience crafted for busy young professionals.'],
                    ['path' => 'seduh-assets/seduh-cup-top.jpg', 'caption' => 'Zero residue, creamy foam crown dissolved from our edible sachet.'],
                    ['path' => 'seduh-assets/seduh-trio.jpg', 'caption' => 'Coffee Milk, Botanical Matcha, and Bold Americano inspirations.'],
                ]),
                'type' => SettingType::Json,
                'group' => 'about',
            ],
            ['key' => 'about.sustainability_enabled', 'value' => 'true', 'type' => SettingType::Boolean, 'group' => 'about'],
            ['key' => 'about.grams_per_sachet', 'value' => '4.5', 'type' => SettingType::String, 'group' => 'about'],
        ];
    }

    /**
     * @return list<array{key: string, value: string, type: SettingType, group: string}>
     */
    private function howItWorksSettings(): array
    {
        return [
            ['key' => 'how_it_works.eyebrow', 'value' => 'Zero Machine Needed', 'type' => SettingType::String, 'group' => 'how_it_works'],
            ['key' => 'how_it_works.title', 'value' => 'How Seduh Works', 'type' => SettingType::String, 'group' => 'how_it_works'],
            ['key' => 'how_it_works.subtitle', 'value' => 'Switch between steaming comfort or chilled cafe-style iced latte in less than 30 seconds.', 'type' => SettingType::Text, 'group' => 'how_it_works'],
            ['key' => 'how_it_works.hot_image', 'value' => 'seduh-assets/seduh-espresso-art.jpg', 'type' => SettingType::Image, 'group' => 'how_it_works'],
            ['key' => 'how_it_works.iced_image', 'value' => 'seduh-assets/seduh-cup-top.jpg', 'type' => SettingType::Image, 'group' => 'how_it_works'],
            [
                'key' => 'how_it_works.steps',
                'value' => (string) json_encode([
                    [
                        'number' => '01',
                        'title_hot' => 'Drop the Pouch',
                        'desc_hot' => 'Place 1 whole Seduh seaweed sachet inside your cup. Nothing to tear, nothing to throw away.',
                        'title_iced' => 'Drop the Pouch',
                        'desc_iced' => 'Place 1 whole Seduh seaweed sachet inside your cup. Nothing to tear, nothing to throw away.',
                    ],
                    [
                        'number' => '02',
                        'title_hot' => 'Pour 180ml Hot',
                        'desc_hot' => 'Pour 180ml hot water (85-90 C). Watch the natural seaweed membrane melt cleanly.',
                        'title_iced' => 'Dissolve in 80ml',
                        'desc_iced' => 'Dissolve in 80ml warm water first for a rich concentrated coffee-milk base.',
                    ],
                    [
                        'number' => '03',
                        'title_hot' => 'Stir & Sip Warm',
                        'desc_hot' => 'Give a quick 5-second stir and enjoy smooth espresso notes with creamy body.',
                        'title_iced' => 'Add Ice & Chill',
                        'desc_iced' => 'Top with cold milk or crystal ice cubes for your crisp iced Seduh Latte.',
                    ],
                ]),
                'type' => SettingType::Json,
                'group' => 'how_it_works',
            ],
        ];
    }

    /**
     * @return list<array{key: string, value: string, type: SettingType, group: string}>
     */
    private function shopSettings(): array
    {
        return [
            ['key' => 'shop.eyebrow', 'value' => 'Shop & Pick-Up', 'type' => SettingType::String, 'group' => 'shop'],
            ['key' => 'shop.title', 'value' => 'Take Seduh Anywhere — Campus Booth or Home Stock.', 'type' => SettingType::String, 'group' => 'shop'],
            ['key' => 'shop.subtitle', 'value' => 'Grab fresh iced or hot cups directly at our BINUS BiFest stand, or stock up on 20-bag Seduh Sachet pouches for your dorm, office desk, and travel bag.', 'type' => SettingType::Text, 'group' => 'shop'],
        ];
    }
}
