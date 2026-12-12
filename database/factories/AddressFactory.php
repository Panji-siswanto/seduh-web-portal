<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\City;
use App\Models\Province;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'city_id' => function (): int {
                $existing = City::query()->inRandomOrder()->value('id');

                if ($existing) {
                    return (int) $existing;
                }

                $province = Province::firstOrCreate(
                    ['name' => 'DKI Jakarta'],
                    ['external_id' => '31']
                );

                return (int) City::firstOrCreate(
                    ['province_id' => $province->id, 'name' => 'Jakarta Barat', 'type' => 'kota'],
                    ['external_id' => '31.73']
                )->id;
            },
            'label' => fake()->randomElement(['Home', 'Kos', 'Campus', 'Office']),
            'recipient_name' => fake()->name(),
            'recipient_phone' => fake()->numerify('0812########'),
            'street_line' => fake()->streetAddress(),
            'district' => fake()->citySuffix(),
            'postal_code' => fake()->numerify('1####'),
            'is_default' => false,
        ];
    }

    public function defaultAddress(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_default' => true,
        ]);
    }
}
