<?php

namespace Database\Seeders\Content;

use App\Models\Product;
use App\Models\Review;
use Database\Seeders\Catalogue\ProductSeeder;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * Seed featured BINUS Anggrek West Lobby booth testimonials using ReviewFactory (zero phantom orders).
     */
    public function run(): void
    {
        if (Product::count() === 0) {
            $this->call(ProductSeeder::class);
        }

        $products = Product::pluck('id', 'slug');

        $testimonials = [
            [
                'product_slug' => 'seduh-latte-pouch',
                'reviewer_name' => 'Nelly',
                'reviewer_role' => 'BINUS Anggrek Student',
                'reviewer_role_id' => 'Mahasiswa BINUS Anggrek',
                'rating' => 5,
                'comment' => 'Dissolves cleanly in ~20 seconds with rich Indonesian Robusta crema and zero foil plastic wrapper waste. Lifesaver between Anggrek classes!',
                'comment_id' => 'Larut sempurna dalam ~20 detik dengan krema Robusta Nusantara yang kaya dan nol sampah plastik foil. Penyelamat di sela kelas Anggrek!',
                'featured' => true,
            ],
            [
                'product_slug' => 'seduh-signature-cup',
                'reviewer_name' => 'Student 1',
                'reviewer_role' => 'BiFest West Lobby Visitor',
                'reviewer_role_id' => 'Pengunjung Booth BiFest Lobi Barat',
                'rating' => 5,
                'comment' => 'Super quick pickup at BINUS Anggrek West Lobby booth. Smooth coffee milk balance without feeling overly sweet.',
                'comment_id' => 'Ambil pesanannya cepat sekali di booth Lobi Barat BINUS Anggrek. Perpaduan kopi susunya lembut dan tidak kemanisan.',
                'featured' => true,
            ],
            [
                'product_slug' => 'seduh-duo-bundling',
                'reviewer_name' => 'Student 2',
                'reviewer_role' => 'BINUS Design Student',
                'reviewer_role_id' => 'Mahasiswa Desain BINUS',
                'rating' => 4,
                'comment' => 'Great campus share deal for thesis sprints with my teammate. Iced latte stayed creamy until the last sip.',
                'comment_id' => 'Paket hemat yang pas buat kejar skripsi bareng teman setim. Es lattenya tetap creamy sampai tegukan terakhir.',
                'featured' => true,
            ],
        ];

        foreach ($testimonials as $row) {
            $productId = $products[$row['product_slug']] ?? null;
            $factory = $row['featured'] ? Review::factory()->featured() : Review::factory();

            Review::updateOrCreate(
                [
                    'order_item_id' => null,
                    'reviewer_name' => $row['reviewer_name'],
                    'product_id' => $productId,
                ],
                $factory->raw([
                    'order_item_id' => null,
                    'product_id' => $productId,
                    'reviewer_name' => $row['reviewer_name'],
                    'reviewer_role' => $row['reviewer_role'],
                    'reviewer_role_id' => $row['reviewer_role_id'],
                    'rating' => $row['rating'],
                    'comment' => $row['comment'],
                    'comment_id' => $row['comment_id'],
                ])
            );
        }
    }
}
