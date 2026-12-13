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
            ...$this->seoSettings(),
        ];

        foreach ($settings as $setting) {
            SiteSetting::updateOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'value_id' => $setting['value_id'] ?? null,
                    'type' => $setting['type'],
                    'group' => $setting['group'],
                    'updated_by' => $adminId,
                ]
            );
        }
    }

    /**
     * @return list<array{key: string, value: string, value_id?: ?string, type: SettingType, group: string}>
     */
    private function generalAndOperationalSettings(): array
    {
        return [
            ['key' => 'store.name', 'value' => 'Seduh', 'type' => SettingType::String, 'group' => 'general'],
            [
                'key' => 'store.tagline',
                'value' => 'Dissolvable Seaweed Coffee Milk',
                'value_id' => 'Kopi Susu Rumput Laut Larut Seketika',
                'type' => SettingType::String,
                'group' => 'general',
            ],
            [
                'key' => 'store.footer_description',
                'value' => 'Born at BINUS University Venture Creation — handcrafted Indonesian Robusta & creamy milk wrapped inside an edible, zero-waste seaweed sachet that dissolves cleanly in seconds.',
                'value_id' => 'Lahir di BINUS University Venture Creation — racikan Robusta Indonesia pilihan & susu lembut dalam sachet rumput laut edibel bebas limbah plastik yang larut bersih dalam hitungan detik.',
                'type' => SettingType::Text,
                'group' => 'general',
            ],
            [
                'key' => 'store.footer_badge',
                'value' => '100% Plastic-Free Edible Seaweed Sachet',
                'value_id' => '100% Sachet Rumput Laut Edibel Bebas Plastik',
                'type' => SettingType::String,
                'group' => 'general',
            ],
            [
                'key' => 'store.location',
                'value' => 'BINUS University — Kemanggisan, Jakarta',
                'value_id' => 'Universitas BINUS — Kemanggisan, Jakarta',
                'type' => SettingType::String,
                'group' => 'general',
            ],
            ['key' => 'store.contact_email', 'value' => 'hello@seduh.test', 'type' => SettingType::String, 'group' => 'contact'],
            ['key' => 'store.is_open', 'value' => 'true', 'type' => SettingType::Boolean, 'group' => 'operational'],
            ['key' => 'store.pickup_enabled', 'value' => 'true', 'type' => SettingType::Boolean, 'group' => 'operational'],
            ['key' => 'store.delivery_enabled', 'value' => 'true', 'type' => SettingType::Boolean, 'group' => 'operational'],
        ];
    }

    /**
     * @return list<array{key: string, value: string, value_id?: ?string, type: SettingType, group: string}>
     */
    private function heroSettings(): array
    {
        return [
            [
                'key' => 'hero.badge',
                'value' => 'BINUS Venture Creation • BiFest Startup',
                'value_id' => 'BINUS Venture Creation • Startup BiFest',
                'type' => SettingType::String,
                'group' => 'hero',
            ],
            [
                'key' => 'hero.innovation_label',
                'value' => 'Core Innovation',
                'value_id' => 'Inovasi Utama',
                'type' => SettingType::String,
                'group' => 'hero',
            ],
            [
                'key' => 'hero.innovation_title',
                'value' => 'Edible Seaweed Bag',
                'value_id' => 'Kantung Rumput Laut Edibel',
                'type' => SettingType::String,
                'group' => 'hero',
            ],
            ['key' => 'hero.secondary_image', 'value' => 'seduh-assets/seduh-pouch.jpg', 'type' => SettingType::Image, 'group' => 'hero'],
            [
                'key' => 'hero.metrics',
                'value' => (string) json_encode([
                    ['value' => '20s', 'label' => 'Clean Dissolve'],
                    ['value' => '0g', 'label' => 'Sachet Plastic'],
                    ['value' => 'Rp 27K', 'label' => '20-Bag Pouch'],
                ]),
                'value_id' => (string) json_encode([
                    ['value' => '20 dtk', 'label' => 'Larut Bersih'],
                    ['value' => '0g', 'label' => 'Plastik Sachet'],
                    ['value' => 'Rp 27K', 'label' => 'Pouch Isi 20'],
                ]),
                'type' => SettingType::Json,
                'group' => 'hero',
            ],
        ];
    }

    /**
     * @return list<array{key: string, value: string, value_id?: ?string, type: SettingType, group: string}>
     */
    private function aboutSettings(): array
    {
        return [
            [
                'key' => 'about.eyebrow',
                'value' => 'About Seduh',
                'value_id' => 'Tentang Seduh',
                'type' => SettingType::String,
                'group' => 'about',
            ],
            [
                'key' => 'about.title',
                'value' => 'Built by Students for Busy Days & Cleaner Mornings.',
                'value_id' => 'Dirancang Mahasiswa untuk Hari Sibuk & Pagi Lebih Bersih.',
                'type' => SettingType::String,
                'group' => 'about',
            ],
            [
                'key' => 'about.body_1',
                'value' => 'Coffee lovers between lectures, internships, and late-night project sprints usually face two compromises: overpriced cafe cups or instant coffee wrapped in non-recyclable foil plastic sachets.',
                'value_id' => 'Pecinta kopi di sela kuliah, magang, dan lembur tugas sering dihadapkan pada dua pilihan: kopi kafe yang mahal atau kopi instan dalam sachet plastik-foil yang sulit didaur ulang.',
                'type' => SettingType::Text,
                'group' => 'about',
            ],
            [
                'key' => 'about.body_2',
                'value' => 'Seduh solves both. Developed at BINUS University, each sachet combines selected Indonesian Robusta beans and smooth creamer milk inside an edible seaweed film sourced sustainably. When warm water hits, the pouch itself melts completely into your drink.',
                'value_id' => 'Seduh menjawab keduanya. Dikembangkan di Universitas BINUS, tiap sachet memadukan biji Robusta Indonesia pilihan dan susu krim lembut dalam film rumput laut edibel berkelanjutan. Saat terkena air hangat, kantungnya larut sempurna ke dalam minuman Anda.',
                'type' => SettingType::Text,
                'group' => 'about',
            ],
            [
                'key' => 'about.gallery',
                'value' => (string) json_encode([
                    ['path' => 'seduh-assets/seduh-cup-balcony.jpg', 'caption' => 'Golden-hour iced Seduh Latte crafted for campus study breaks.'],
                    ['path' => 'seduh-assets/seduh-cup-swirl.jpg', 'caption' => 'Rich Robusta caramel notes swirling naturally with creamy milk.'],
                    ['path' => 'seduh-assets/seduh-cup-hand.jpg', 'caption' => 'Grab-and-go convenience crafted for busy young professionals.'],
                    ['path' => 'seduh-assets/seduh-cup-top.jpg', 'caption' => 'Zero residue, creamy foam crown dissolved from our edible sachet.'],
                    ['path' => 'seduh-assets/seduh-trio.jpg', 'caption' => 'Coffee Milk, Botanical Matcha, and Bold Americano inspirations.'],
                ]),
                'value_id' => (string) json_encode([
                    ['path' => 'seduh-assets/seduh-cup-balcony.jpg', 'caption' => 'Es Seduh Latte sore hari yang diracik untuk jeda belajar di kampus.'],
                    ['path' => 'seduh-assets/seduh-cup-swirl.jpg', 'caption' => 'Karakter karamel Robusta berpadu alami dengan susu yang lembut.'],
                    ['path' => 'seduh-assets/seduh-cup-hand.jpg', 'caption' => 'Praktis dibawa ke mana saja untuk aktivitas mahasiswa dan pekerja muda.'],
                    ['path' => 'seduh-assets/seduh-cup-top.jpg', 'caption' => 'Tanpa ampas, buih lembut larut sempurna dari sachet rumput laut edibel kami.'],
                    ['path' => 'seduh-assets/seduh-trio.jpg', 'caption' => 'Inspirasi varian Coffee Milk, Botanical Matcha, dan Bold Americano.'],
                ]),
                'type' => SettingType::Json,
                'group' => 'about',
            ],
            ['key' => 'about.sustainability_enabled', 'value' => 'true', 'type' => SettingType::Boolean, 'group' => 'about'],
            ['key' => 'about.grams_per_sachet', 'value' => '4.5', 'type' => SettingType::String, 'group' => 'about'],
        ];
    }

    /**
     * @return list<array{key: string, value: string, value_id?: ?string, type: SettingType, group: string}>
     */
    private function howItWorksSettings(): array
    {
        return [
            [
                'key' => 'how_it_works.eyebrow',
                'value' => 'Zero Machine Needed',
                'value_id' => 'Tanpa Mesin Kopi',
                'type' => SettingType::String,
                'group' => 'how_it_works',
            ],
            [
                'key' => 'how_it_works.title',
                'value' => 'How Seduh Works',
                'value_id' => 'Cara Kerja Seduh',
                'type' => SettingType::String,
                'group' => 'how_it_works',
            ],
            [
                'key' => 'how_it_works.subtitle',
                'value' => 'Switch between steaming comfort or chilled cafe-style iced latte in less than 30 seconds.',
                'value_id' => 'Pilih sajian hangat yang menenangkan atau es latte dingin ala kafe dalam kurang dari 30 detik.',
                'type' => SettingType::Text,
                'group' => 'how_it_works',
            ],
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
                'value_id' => (string) json_encode([
                    [
                        'number' => '01',
                        'title_hot' => 'Masukkan Pouch',
                        'desc_hot' => 'Letakkan 1 sachet rumput laut Seduh utuh ke dalam cangkir. Tanpa sobek, tanpa bungkus untuk dibuang.',
                        'title_iced' => 'Masukkan Pouch',
                        'desc_iced' => 'Letakkan 1 sachet rumput laut Seduh utuh ke dalam gelas. Tanpa sobek, tanpa sampah plastik.',
                    ],
                    [
                        'number' => '02',
                        'title_hot' => 'Tuang 180ml Air Panas',
                        'desc_hot' => 'Tuang 180ml air panas (85-90 C). Saksikan membran rumput laut alami larut bersih seketika.',
                        'title_iced' => 'Larutkan di 80ml',
                        'desc_iced' => 'Larutkan dulu dalam 80ml air hangat agar menjadi konsentrat kopi susu yang pekat.',
                    ],
                    [
                        'number' => '03',
                        'title_hot' => 'Aduk & Nikmati Hangat',
                        'desc_hot' => 'Aduk singkat 5 detik dan nikmati aroma espresso yang halus dengan tekstur susu lembut.',
                        'title_iced' => 'Tambah Es & Dinginkan',
                        'desc_iced' => 'Tambahkan susu dingin atau es batu kristal untuk Es Seduh Latte yang segar.',
                    ],
                ]),
                'type' => SettingType::Json,
                'group' => 'how_it_works',
            ],
        ];
    }

    /**
     * @return list<array{key: string, value: string, value_id?: ?string, type: SettingType, group: string}>
     */
    private function shopSettings(): array
    {
        return [
            [
                'key' => 'shop.eyebrow',
                'value' => 'Shop & Pick-Up',
                'value_id' => 'Belanja & Ambil di Tempat',
                'type' => SettingType::String,
                'group' => 'shop',
            ],
            [
                'key' => 'shop.title',
                'value' => 'Take Seduh Anywhere — Campus Booth or Home Stock.',
                'value_id' => 'Nikmati Seduh di Mana Saja — Booth Kampus atau Stok Rumah.',
                'type' => SettingType::String,
                'group' => 'shop',
            ],
            [
                'key' => 'shop.subtitle',
                'value' => 'Grab fresh iced or hot cups directly at our BINUS BiFest stand, or stock up on 20-bag Seduh Sachet pouches for your dorm, office desk, and travel bag.',
                'value_id' => 'Ambil gelas panas atau dingin segar langsung di booth BINUS BiFest kami, atau stok pouch Sachet Seduh isi 20 kantung untuk kos, meja kerja, dan perjalanan.',
                'type' => SettingType::Text,
                'group' => 'shop',
            ],
        ];
    }

    /**
     * @return list<array{key: string, value: string, value_id?: ?string, type: SettingType, group: string}>
     */
    private function seoSettings(): array
    {
        return [
            [
                'key' => 'seo.meta_description',
                'value' => 'Handcrafted Indonesian Robusta & creamy milk inside a 100% edible, plastic-free seaweed sachet that dissolves cleanly in seconds at BINUS University.',
                'value_id' => 'Racikan kopi Robusta Indonesia & susu lembut dalam sachet rumput laut edibel 100% bebas plastik yang larut bersih dalam hitungan detik di Universitas BINUS.',
                'type' => SettingType::Text,
                'group' => 'seo',
            ],
            [
                'key' => 'seo.og_image',
                'value' => 'seduh-assets/seduh-cup-balcony.jpg',
                'type' => SettingType::Image,
                'group' => 'seo',
            ],
        ];
    }
}
