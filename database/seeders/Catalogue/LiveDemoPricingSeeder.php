<?php

namespace Database\Seeders\Catalogue;

use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class LiveDemoPricingSeeder extends Seeder
{
    /**
     * Temporarily lower Seduh catalogue prices to Rp 1.000–Rp 2.000 for live
     * Midtrans Production QRIS smoke-testing without burning large real balances.
     *
     * Restore full standard prices anytime with:
     *   php artisan db:seed --class="Database\\Seeders\\Catalogue\\ProductSeeder"
     */
    public function run(): void
    {
        if (ProductVariant::count() === 0) {
            $this->call(ProductSeeder::class);
        }

        $demoPricePrefixes = [
            'SDH-CUP-' => 1000,   // Rp 1.000
            'SDH-POUCH-' => 1500, // Rp 1.500
            'SDH-DUO-' => 2000,   // Rp 2.000
        ];

        foreach ($demoPricePrefixes as $skuPrefix => $demoPrice) {
            ProductVariant::where('sku', 'like', $skuPrefix.'%')
                ->update(['price' => $demoPrice]);
        }
    }
}
