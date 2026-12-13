<?php

namespace Database\Seeders\Catalogue;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\OptionValue;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed Seduh products, images, variants, option links, and 1:1 inventories using factories.
     */
    public function run(): void
    {
        if (Category::count() === 0) {
            $this->call(CategorySeeder::class);
        }

        if (OptionValue::count() === 0) {
            $this->call(OptionSeeder::class);
        }

        $adminId = User::where('email', 'admin@seduh.test')->value('id');

        $categories = Category::pluck('id', 'slug');
        $options = OptionValue::pluck('id', 'value');

        $productsData = [
            [
                'slug' => 'seduh-latte-pouch',
                'category_slug' => 'sachet-pouches',
                'name' => 'Seduh Latte Pouch',
                'name_id' => 'Seduh Latte Pouch',
                'short_description' => '20 edible seaweed coffee milk sachets made with Indonesian Robusta.',
                'short_description_id' => '20 sachet kopi susu rumput laut edibel dari biji Robusta Indonesia.',
                'description' => 'Contains 20 dissolvable coffee milk bags wrapped in a natural food-grade seaweed membrane. Drop straight into hot water and dissolve in ~20 seconds with zero plastic waste.',
                'description_id' => 'Berisi 20 kantung kopi susu larut air yang dibungkus membran rumput laut alami food-grade. Cukup celupkan ke air panas dan larut sempurna dalam ~20 detik tanpa sampah plastik.',
                'is_featured' => true,
                'images' => [
                    ['path' => 'seduh-assets/seduh-pouch.jpg', 'alt' => 'Seduh Latte 20-bag edible seaweed pouch', 'primary' => true],
                    ['path' => 'seduh-assets/seduh-espresso-art.jpg', 'alt' => 'Hot brewed Seduh Latte crema', 'primary' => false],
                ],
                'variants' => [
                    [
                        'sku' => 'SDH-POUCH-ORIG',
                        'price' => 27000,
                        'weight_grams' => 180,
                        'options' => ['20-Bag Box', 'Normal'],
                        'on_hand' => 60,
                        'low_stock' => 15,
                    ],
                    [
                        'sku' => 'SDH-POUCH-LESS',
                        'price' => 27000,
                        'weight_grams' => 180,
                        'options' => ['20-Bag Box', 'Less Sugar'],
                        'on_hand' => 10,
                        'low_stock' => 15,
                    ],
                ],
            ],
            [
                'slug' => 'seduh-signature-cup',
                'category_slug' => 'ready-to-drink',
                'name' => 'Seduh Signature Cup',
                'name_id' => 'Seduh Signature Cup',
                'short_description' => 'Freshly brewed 350 ml Seduh coffee milk cup for campus pick-up.',
                'short_description_id' => 'Gelas kopi susu Seduh 350 ml seduhan segar untuk diambil di kampus.',
                'description' => 'Our signature cafe-grade cup prepared fresh from our dissolvable Robusta-milk matrix. Available steaming hot or shaken over crystal ice at BINUS campus booths.',
                'description_id' => 'Kopi susu khas kualitas kafe yang diseduh segar dari racikan Robusta dan susu larut kami. Tersedia hangat maupun dingin dengan es batu di booth kampus BINUS.',
                'is_featured' => true,
                'images' => [
                    ['path' => 'seduh-assets/seduh-cup-balcony.jpg', 'alt' => 'Seduh Signature Cup ready to drink', 'primary' => true],
                    ['path' => 'seduh-assets/seduh-cup-hand.jpg', 'alt' => 'Iced Seduh Signature Cup in hand', 'primary' => false],
                ],
                'variants' => [
                    [
                        'sku' => 'SDH-CUP-ICED',
                        'price' => 20000,
                        'weight_grams' => 350,
                        'options' => ['Iced', 'Normal'],
                        'on_hand' => 50,
                        'low_stock' => 10,
                    ],
                    [
                        'sku' => 'SDH-CUP-ICED-LESS',
                        'price' => 20000,
                        'weight_grams' => 350,
                        'options' => ['Iced', 'Less Sugar'],
                        'stock_source_sku' => 'SDH-CUP-ICED',
                        'stock_multiplier' => 1,
                        'on_hand' => 0,
                        'low_stock' => 10,
                    ],
                    [
                        'sku' => 'SDH-CUP-HOT',
                        'price' => 20000,
                        'weight_grams' => 350,
                        'options' => ['Hot', 'Normal'],
                        'stock_source_sku' => 'SDH-CUP-ICED',
                        'stock_multiplier' => 1,
                        'on_hand' => 0,
                        'low_stock' => 10,
                    ],
                    [
                        'sku' => 'SDH-CUP-HOT-LESS',
                        'price' => 20000,
                        'weight_grams' => 350,
                        'options' => ['Hot', 'Less Sugar'],
                        'stock_source_sku' => 'SDH-CUP-ICED',
                        'stock_multiplier' => 1,
                        'on_hand' => 0,
                        'low_stock' => 10,
                    ],
                ],
            ],
            [
                'slug' => 'seduh-duo-bundling',
                'category_slug' => 'campus-bundling',
                'name' => 'Seduh Bundling (Duo Pack)',
                'name_id' => 'Seduh Bundling (Paket Duo)',
                'short_description' => 'Two freshly brewed Seduh signature cups made for study sessions.',
                'short_description_id' => 'Dua gelas Seduh Signature seduhan segar untuk menemani sesi belajar.',
                'description' => 'Built for BINUS study partners and group sprints. Two freshly brewed 350 ml Seduh Latte cups bundled at our campus share deal rate.',
                'description_id' => 'Dirancang untuk teman belajar dan kerja kelompok di BINUS. Dua gelas Seduh Latte 350 ml seduhan segar dengan harga hemat paket kampus.',
                'is_featured' => true,
                'images' => [
                    ['path' => 'seduh-assets/seduh-cup-swirl.jpg', 'alt' => 'Seduh Duo Pack campus bundling', 'primary' => true],
                ],
                'variants' => [
                    [
                        'sku' => 'SDH-DUO-PACK',
                        'price' => 34000,
                        'weight_grams' => 700,
                        'options' => ['Iced', 'Normal'],
                        'stock_source_sku' => 'SDH-CUP-ICED',
                        'stock_multiplier' => 2,
                        'on_hand' => 0,
                        'low_stock' => 8,
                    ],
                    [
                        'sku' => 'SDH-DUO-ICED-LESS',
                        'price' => 34000,
                        'weight_grams' => 700,
                        'options' => ['Iced', 'Less Sugar'],
                        'stock_source_sku' => 'SDH-CUP-ICED',
                        'stock_multiplier' => 2,
                        'on_hand' => 0,
                        'low_stock' => 8,
                    ],
                    [
                        'sku' => 'SDH-DUO-HOT',
                        'price' => 34000,
                        'weight_grams' => 700,
                        'options' => ['Hot', 'Normal'],
                        'stock_source_sku' => 'SDH-CUP-ICED',
                        'stock_multiplier' => 2,
                        'on_hand' => 0,
                        'low_stock' => 8,
                    ],
                    [
                        'sku' => 'SDH-DUO-HOT-LESS',
                        'price' => 34000,
                        'weight_grams' => 700,
                        'options' => ['Hot', 'Less Sugar'],
                        'stock_source_sku' => 'SDH-CUP-ICED',
                        'stock_multiplier' => 2,
                        'on_hand' => 0,
                        'low_stock' => 8,
                    ],
                ],
            ],
        ];

        $seededVariantIds = [];

        foreach ($productsData as $item) {
            $factory = $item['is_featured'] ? Product::factory()->featured() : Product::factory();

            $product = Product::updateOrCreate(
                ['slug' => $item['slug']],
                $factory->raw([
                    'category_id' => $categories[$item['category_slug']],
                    'created_by' => $adminId,
                    'name' => $item['name'],
                    'name_id' => $item['name_id'] ?? null,
                    'slug' => $item['slug'],
                    'short_description' => $item['short_description'],
                    'short_description_id' => $item['short_description_id'] ?? null,
                    'description' => $item['description'],
                    'description_id' => $item['description_id'] ?? null,
                ])
            );

            foreach ($item['images'] as $index => $imageData) {
                ProductImage::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'path' => $imageData['path'],
                    ],
                    [
                        'alt_text' => $imageData['alt'],
                        'sort_order' => $index + 1,
                        'is_primary' => $imageData['primary'],
                    ]
                );
            }

            foreach ($item['variants'] as $variantData) {
                $sourceSku = $variantData['stock_source_sku'] ?? null;
                $sourceVariantId = $sourceSku
                    ? ($seededVariantIds[$sourceSku] ?? ProductVariant::where('sku', $sourceSku)->value('id'))
                    : null;

                $variant = ProductVariant::updateOrCreate(
                    ['sku' => $variantData['sku']],
                    ProductVariant::factory()->raw([
                        'product_id' => $product->id,
                        'stock_source_variant_id' => $sourceVariantId,
                        'stock_multiplier' => $sourceVariantId ? (int) ($variantData['stock_multiplier'] ?? 1) : 1,
                        'sku' => $variantData['sku'],
                        'price' => $variantData['price'],
                        'weight_grams' => $variantData['weight_grams'],
                    ])
                );

                $seededVariantIds[$variant->sku] = $variant->id;

                $optionIds = array_values(array_filter(array_map(
                    fn (string $label) => $options[$label] ?? null,
                    $variantData['options']
                )));
                $variant->optionValues()->sync($optionIds);

                Inventory::updateOrCreate(
                    ['product_variant_id' => $variant->id],
                    Inventory::factory()->raw([
                        'product_variant_id' => $variant->id,
                        'quantity_on_hand' => $variantData['on_hand'],
                        'quantity_reserved' => 0,
                        'low_stock_threshold' => $variantData['low_stock'],
                    ])
                );
            }
        }
    }
}
