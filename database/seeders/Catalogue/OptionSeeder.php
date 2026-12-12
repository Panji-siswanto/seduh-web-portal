<?php

namespace Database\Seeders\Catalogue;

use App\Models\OptionType;
use App\Models\OptionValue;
use Illuminate\Database\Seeder;

class OptionSeeder extends Seeder
{
    /**
     * Seed product option types (Serving, Sweetness) and option values.
     */
    public function run(): void
    {
        $options = [
            'Serving' => [
                ['value' => 'Iced', 'sort_order' => 1],
                ['value' => 'Hot', 'sort_order' => 2],
                ['value' => '20-Bag Box', 'sort_order' => 3],
            ],
            'Sweetness' => [
                ['value' => 'Normal', 'sort_order' => 1],
                ['value' => 'Less Sugar', 'sort_order' => 2],
            ],
        ];

        foreach ($options as $typeName => $values) {
            $type = OptionType::firstOrCreate(['name' => $typeName]);

            foreach ($values as $option) {
                $existing = OptionValue::withTrashed()
                    ->where('option_type_id', $type->id)
                    ->where('value', $option['value'])
                    ->first();

                if ($existing) {
                    $existing->restore();
                    $existing->update(['sort_order' => $option['sort_order']]);
                } else {
                    OptionValue::create([
                        'option_type_id' => $type->id,
                        'value' => $option['value'],
                        'sort_order' => $option['sort_order'],
                    ]);
                }
            }
        }
    }
}
