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
                'description' => 'Zero-waste edible seaweed coffee milk bags for home, dorm, and travel.',
                'sort_order' => 1,
            ],
            [
                'slug' => 'ready-to-drink',
                'name' => 'Ready-to-Drink',
                'description' => 'Freshly brewed Seduh cups ready for BINUS campus pick-up.',
                'sort_order' => 2,
            ],
            [
                'slug' => 'campus-bundling',
                'name' => 'Campus Bundling',
                'description' => 'Value share packs built for study sessions and BiFest tastings.',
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
