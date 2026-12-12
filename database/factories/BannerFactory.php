<?php

namespace Database\Factories;

use App\Enums\BannerPlacement;
use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(5),
            'subtitle' => fake()->sentence(10),
            'image_path' => 'seduh-assets/seduh-cup-skyline.jpg',
            'link_url' => '/catalogue',
            'placement' => BannerPlacement::PromoStrip,
            'sort_order' => fake()->numberBetween(1, 10),
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }

    public function hero(): static
    {
        return $this->state(fn (array $attributes) => [
            'placement' => BannerPlacement::Hero,
        ]);
    }

    public function promoStrip(): static
    {
        return $this->state(fn (array $attributes) => [
            'placement' => BannerPlacement::PromoStrip,
            'image_path' => '',
        ]);
    }

    public function catalogueTop(): static
    {
        return $this->state(fn (array $attributes) => [
            'placement' => BannerPlacement::CatalogueTop,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
