<?php

namespace Database\Seeders\Catalogue;

use Illuminate\Database\Seeder;

class LiveDemoPricingSeeder extends Seeder
{
    /**
     * Backward-compatible alias delegating to DemoProductSeeder.
     *
     * Activate Demo Mode:
     *   php artisan db:seed --class="Database\\Seeders\\Catalogue\\DemoProductSeeder"
     *
     * Restore Standard BiFest Prices & Opening Costs:
     *   php artisan db:seed --class="Database\\Seeders\\Catalogue\\ProductSeeder"
     *   php artisan db:seed --class="Database\\Seeders\\Operations\\OpeningRestockSeeder"
     */
    public function run(): void
    {
        $this->call(DemoProductSeeder::class);
    }
}
