<?php

namespace Database\Seeders\Content;

use App\Enums\BannerPlacement;
use App\Models\Banner;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    /**
     * Seed storefront CMS banners (Hero, Promo Strip, and Menu Board) using BannerFactory.
     */
    public function run(): void
    {
        Banner::updateOrCreate(
            ['placement' => BannerPlacement::Hero, 'sort_order' => 1],
            Banner::factory()->hero()->raw([
                'title' => 'Easier Way to Drink Coffee Milk.',
                'title_id' => 'Cara Lebih Mudah Menikmati Kopi Susu.',
                'subtitle' => 'Meet Seduh — rich Indonesian Robusta & velvety milk wrapped inside an edible, dissolvable seaweed sachet. Drop in hot water, stir once, and sip with zero plastic wrapper waste.',
                'subtitle_id' => 'Kenali Seduh — paduan Robusta Indonesia yang kaya rasa & susu lembut dalam sachet rumput laut edibel yang larut sempurna. Celupkan ke air panas, aduk sekali, dan nikmati tanpa sampah bungkus plastik.',
                'image_path' => 'seduh-assets/seduh-cup-skyline.jpg',
                'link_url' => '#catalogue',
                'sort_order' => 1,
            ])
        );

        Banner::updateOrCreate(
            ['placement' => BannerPlacement::PromoStrip, 'sort_order' => 2],
            Banner::factory()->promoStrip()->raw([
                'title' => 'Campus BiFest Duo Pack - Rp 34.000',
                'title_id' => 'Paket Duo BiFest Kampus - Rp 34.000',
                'subtitle' => 'Pre-order online and skip the queue at our BINUS Anggrek West Lobby booth.',
                'subtitle_id' => 'Pre-order online dan lewati antrean di booth West Lobby BINUS Anggrek kami.',
                'image_path' => '',
                'link_url' => '/shop',
                'sort_order' => 2,
            ])
        );

        Banner::updateOrCreate(
            ['placement' => BannerPlacement::CatalogueTop, 'sort_order' => 3],
            Banner::factory()->catalogueTop()->raw([
                'title' => 'Official Seduh Menu Board',
                'title_id' => 'Papan Menu Resmi Seduh',
                'subtitle' => 'Freshly brewed campus cups and 20-bag edible seaweed coffee milk pouches.',
                'subtitle_id' => 'Gelas seduhan segar di kampus dan pouch kopi susu rumput laut isi 20 kantung.',
                'image_path' => 'seduh-assets/seduh-menu.jpg',
                'link_url' => '/shop',
                'sort_order' => 3,
            ])
        );
    }
}
