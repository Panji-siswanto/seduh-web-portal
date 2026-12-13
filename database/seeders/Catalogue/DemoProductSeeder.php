<?php

namespace Database\Seeders\Catalogue;

use App\Models\ProductVariant;
use App\Models\Restock;
use App\Models\RestockItem;
use Database\Seeders\Operations\OpeningRestockSeeder;
use Illuminate\Database\Seeder;

class DemoProductSeeder extends Seeder
{
    /**
     * Temporarily lower Seduh catalogue selling prices to Rp 1.000–Rp 2.000 for live
     * Midtrans Production QRIS demos while proportionally scaling opening stock unit costs
     * (RST-OPENING-001) so margins and Break-Even (BEP) reports remain realistic.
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
        if (ProductVariant::count() === 0) {
            $this->call(ProductSeeder::class);
        }

        if (Restock::where('reference_no', 'RST-OPENING-001')->doesntExist()) {
            $this->call(OpeningRestockSeeder::class);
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

        $demoOpeningCosts = [
            'SDH-CUP-ICED' => 800,
            'SDH-POUCH-ORIG' => 600,
            'SDH-POUCH-LESS' => 600,
        ];

        $openingRestock = Restock::where('reference_no', 'RST-OPENING-001')->first();

        if (! $openingRestock) {
            return;
        }

        $variantIdsBySku = ProductVariant::query()
            ->whereIn('sku', array_keys($demoOpeningCosts))
            ->pluck('id', 'sku');

        foreach ($demoOpeningCosts as $sku => $unitCost) {
            $variantId = $variantIdsBySku->get($sku);
            if (! $variantId) {
                continue;
            }

            RestockItem::query()
                ->where('restock_id', $openingRestock->id)
                ->where('product_variant_id', $variantId)
                ->update(['unit_cost' => $unitCost]);
        }
    }
}
