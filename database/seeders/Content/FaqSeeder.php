<?php

namespace Database\Seeders\Content;

use App\Models\Faq;
use App\Models\FaqCategory;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * Seed FAQ categories and published FAQs using FaqCategoryFactory and FaqFactory.
     */
    public function run(): void
    {
        $groups = [
            [
                'name' => 'Product & Ingredients',
                'name_id' => 'Produk & Bahan',
                'sort_order' => 1,
                'items' => [
                    [
                        'question' => 'Is the edible seaweed coffee bag 100% safe to consume?',
                        'question_id' => 'Apakah kantung kopi rumput laut edibel 100% aman dikonsumsi?',
                        'answer' => 'Yes. Our pouch is formulated from food-grade seaweed hydrocolloid film that is tasteless, odorless, and safe to dissolve and drink alongside your coffee milk.',
                        'answer_id' => 'Ya. Pouch kami terbuat dari film hidrokoloid rumput laut food-grade yang tawar, tidak berbau, dan aman larut serta diminum bersama kopi susu Anda.',
                        'sort_order' => 1,
                    ],
                    [
                        'question' => 'Does it leave a fishy taste or chewy residue?',
                        'question_id' => 'Apakah meninggalkan rasa amis atau sisa kenyal?',
                        'answer' => 'Not at all. The refined seaweed membrane is neutral-flavored and dissolves fully in hot water (85-90 C) within ~20 seconds of gentle stirring.',
                        'answer_id' => 'Sama sekali tidak. Membran rumput laut murni ini berasa netral dan larut sempurna dalam air panas (85-90 C) dalam ~20 detik dengan adukan lembut.',
                        'sort_order' => 2,
                    ],
                ],
            ],
            [
                'name' => 'Brewing & Campus Pick-Up',
                'name_id' => 'Penyeduhan & Ambil di Kampus',
                'sort_order' => 2,
                'items' => [
                    [
                        'question' => 'Can I prepare Seduh as an iced latte?',
                        'question_id' => 'Bisakah Seduh disajikan sebagai es kopi susu (iced latte)?',
                        'answer' => 'Definitely. Dissolve the sachet in 80 ml warm water first for 15 seconds, then pour straight over ice cubes and cold milk.',
                        'answer_id' => 'Tentu saja. Larutkan sachet dalam 80 ml air hangat terlebih dahulu selama 15 detik, lalu tuangkan langsung di atas es batu dan susu dingin.',
                        'sort_order' => 1,
                    ],
                    [
                        'question' => 'Where can I pick up campus orders?',
                        'question_id' => 'Di mana saya bisa mengambil pesanan kampus?',
                        'answer' => 'Choose BINUS Anggrek Campus - West Lobby Booth during checkout and present your order confirmation at the counter.',
                        'answer_id' => 'Pilih BINUS Anggrek Campus - West Lobby Booth saat checkout dan tunjukkan konfirmasi pesanan atau QR pickup Anda di loket.',
                        'sort_order' => 2,
                    ],
                ],
            ],
        ];

        foreach ($groups as $group) {
            $category = FaqCategory::updateOrCreate(
                ['name' => $group['name']],
                FaqCategory::factory()->raw([
                    'name' => $group['name'],
                    'name_id' => $group['name_id'],
                    'sort_order' => $group['sort_order'],
                ])
            );

            foreach ($group['items'] as $item) {
                Faq::updateOrCreate(
                    [
                        'faq_category_id' => $category->id,
                        'question' => $item['question'],
                    ],
                    Faq::factory()->raw([
                        'faq_category_id' => $category->id,
                        'question' => $item['question'],
                        'question_id' => $item['question_id'],
                        'answer' => $item['answer'],
                        'answer_id' => $item['answer_id'],
                        'sort_order' => $item['sort_order'],
                    ])
                );
            }
        }
    }
}
