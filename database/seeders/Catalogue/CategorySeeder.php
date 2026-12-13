<?php

namespace Database\Seeders\Catalogue;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed Seduh product categories using CategoryFactory.
     */
    public function run(): void
    {
        $categories = [
            [
                'slug' => 'sachet-pouches',
                'name' => 'Sachet Pouches',
                'name_id' => 'Pouch Sachet',
                'description' => 'Zero-waste edible seaweed coffee milk bags for home, dorm, and travel.',
                'description_id' => 'Kantung kopi susu rumput laut bebas sampah plastik yang dapat larut untuk rumah, kos, dan perjalanan.',
                'sort_order' => 1,
            ],
            [
                'slug' => 'ready-to-drink',
                'name' => 'Ready-to-Drink',
                'name_id' => 'Siap Minum',
                'description' => 'Freshly brewed Seduh cups ready for BINUS campus pick-up.',
                'description_id' => 'Gelas Seduh seduhan segar siap diambil di booth kampus BINUS.',
                'sort_order' => 2,
            ],
            [
                'slug' => 'campus-bundling',
                'name' => 'Campus Bundling',
                'name_id' => 'Paket Bundling Kampus',
                'description' => 'Value share packs built for study sessions and BiFest tastings.',
                'description_id' => 'Paket hemat berbagi untuk sesi belajar bersama dan mencicipi di BiFest.',
                'sort_order' => 3,
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                Category::factory()->raw($category)
            );
        }
    }
}
