<?php

namespace Database\Factories;

use App\Enums\VoucherDiscountType;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Voucher>
 */
class VoucherFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper('SEDUH'.Str::random(5)),
            'name' => fake()->words(3, true),
            'discount_type' => VoucherDiscountType::Percentage,
            'discount_value' => 10,
            'max_discount_amount' => 10000,
            'min_order_subtotal' => 30000,
            'usage_limit' => 200,
            'usage_limit_per_user' => 1,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }

    public function percentage(int $percent = 10, ?int $maxDiscount = 10000): static
    {
        return $this->state(fn (array $attributes) => [
            'discount_type' => VoucherDiscountType::Percentage,
            'discount_value' => $percent,
            'max_discount_amount' => $maxDiscount,
        ]);
    }

    public function fixedAmount(int $amount = 5000): static
    {
        return $this->state(fn (array $attributes) => [
            'discount_type' => VoucherDiscountType::FixedAmount,
            'discount_value' => $amount,
            'max_discount_amount' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
