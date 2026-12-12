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
                'sort_order' => 1,
                'items' => [
                    [
                        'question' => 'Is the edible seaweed coffee bag 100% safe to consume?',
                        'answer' => 'Yes. Our pouch is formulated from food-grade seaweed hydrocolloid film that is tasteless, odorless, and safe to dissolve and drink alongside your coffee milk.',
                        'sort_order' => 1,
                    ],
                    [
                        'question' => 'Does it leave a fishy taste or chewy residue?',
                        'answer' => 'Not at all. The refined seaweed membrane is neutral-flavored and dissolves fully in hot water (85-90 C) within ~20 seconds of gentle stirring.',
                        'sort_order' => 2,
                    ],
                ],
            ],
            [
                'name' => 'Brewing & Campus Pick-Up',
                'sort_order' => 2,
                'items' => [
                    [
                        'question' => 'Can I prepare Seduh as an iced latte?',
                        'answer' => 'Definitely. Dissolve the sachet in 80 ml warm water first for 15 seconds, then pour straight over ice cubes and cold milk.',
                        'sort_order' => 1,
                    ],
                    [
                        'question' => 'Where can I pick up campus orders?',
                        'answer' => 'Choose BINUS Anggrek Campus - West Lobby Booth during checkout and present your order confirmation at the counter.',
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
                        'answer' => $item['answer'],
                        'sort_order' => $item['sort_order'],
                    ])
                );
            }
        }
    }
}
