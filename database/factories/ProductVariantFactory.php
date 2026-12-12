<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'stock_source_variant_id' => null,
            'stock_multiplier' => 1,
            'sku' => strtoupper('SDH-'.Str::random(4).'-'.random_int(100, 999)),
            'price' => fake()->randomElement([20000, 27000, 34000, 55000]),
            'weight_grams' => fake()->randomElement([180, 350, 700, 1050]),
            'is_active' => true,
        ];
    }

    public function sharedFrom(ProductVariant $source, int $multiplier = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_source_variant_id' => $source->id,
            'stock_multiplier' => max(1, $multiplier),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
