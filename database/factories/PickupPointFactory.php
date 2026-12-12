<?php

namespace Database\Factories;

use App\Models\PickupPoint;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PickupPoint>
 */
class PickupPointFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'BINUS '.fake()->streetName().' Booth '.strtoupper(Str::random(3)),
            'location_detail' => fake()->streetAddress(),
            'open_time' => '08:00:00',
            'close_time' => '17:00:00',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
