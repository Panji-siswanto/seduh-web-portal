<?php

namespace Database\Seeders\Content;

use App\Models\PickupPoint;
use Illuminate\Database\Seeder;

class PickupPointSeeder extends Seeder
{
    /**
     * Seed the BINUS Anggrek Campus West Lobby pickup booth using PickupPointFactory.
     */
    public function run(): void
    {
        $booths = [
            [
                'name' => 'BINUS Anggrek Campus - West Lobby Booth',
                'location_detail' => 'Jl. Kebon Jeruk Raya No. 27, West Lobby',
                'open_time' => '08:00:00',
                'close_time' => '17:00:00',
            ],
        ];

        foreach ($booths as $booth) {
            PickupPoint::updateOrCreate(
                ['name' => $booth['name']],
                PickupPoint::factory()->raw($booth)
            );
        }
    }
}
