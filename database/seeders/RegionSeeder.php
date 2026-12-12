<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Province;
use Illuminate\Database\Seeder;
use RuntimeException;

class RegionSeeder extends Seeder
{
    /**
     * Seed all 38 Indonesian provinces and 514 regencies/cities idempotently.
     */
    public function run(): void
    {
        $path = database_path('data/indonesia_regions.json');

        if (! file_exists($path)) {
            throw new RuntimeException("Indonesian region dataset not found at {$path}");
        }

        /** @var array<int, array{code: string, name: string, cities: array<int, array{0: string, 1: string, 2: string}>}> $dataset */
        $dataset = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        $provinceRows = array_map(
            fn (array $province): array => [
                'name' => $province['name'],
                'external_id' => $province['code'],
            ],
            $dataset
        );

        Province::upsert($provinceRows, ['name'], ['external_id']);

        $provinceIdsByName = Province::pluck('id', 'name');

        $cityRows = [];

        foreach ($dataset as $province) {
            $provinceId = $provinceIdsByName[$province['name']] ?? null;

            if (! $provinceId) {
                continue;
            }

            foreach ($province['cities'] as [$code, $type, $name]) {
                $cityRows[] = [
                    'province_id' => $provinceId,
                    'name' => $name,
                    'type' => $type,
                    'external_id' => $code,
                ];
            }
        }

        foreach (array_chunk($cityRows, 100) as $chunk) {
            City::upsert($chunk, ['province_id', 'name', 'type'], ['external_id']);
        }
    }
}
