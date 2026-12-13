<?php

namespace Database\Seeders;

use Database\Seeders\Catalogue\CategorySeeder;
use Database\Seeders\Catalogue\LiveDemoPricingSeeder;
use Database\Seeders\Catalogue\OptionSeeder;
use Database\Seeders\Catalogue\ProductSeeder;
use Database\Seeders\Content\BannerSeeder;
use Database\Seeders\Content\FaqSeeder;
use Database\Seeders\Content\PickupPointSeeder;
use Database\Seeders\Content\ReviewSeeder;
use Database\Seeders\Content\SiteSettingSeeder;
use Database\Seeders\Operations\OpeningRestockSeeder;
use Database\Seeders\Operations\SupplierSeeder;
use Database\Seeders\Operations\VoucherSeeder;
use Database\Seeders\Users\DemoUserSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database in strict dependency order.
     */
    public function run(): void
    {
        $this->call([
            // Core RBAC & Indonesian Regions
            RoleAndPermissionSeeder::class,
            RegionSeeder::class,

            // Users & Default Customer Address
            DemoUserSeeder::class,

            // Catalogue (Categories -> Options -> Products, Variants & Inventories)
            CategorySeeder::class,
            OptionSeeder::class,
            ProductSeeder::class,
            // Uncomment temporarily (or run `php artisan db:seed --class="Database\\Seeders\\Catalogue\\LiveDemoPricingSeeder"`)
            // to set Rp 1.000–Rp 2.000 prices for live Midtrans Production QRIS smoke tests.
            // Re-run ProductSeeder::class anytime to restore normal prices.
            // LiveDemoPricingSeeder::class,

            // Operations (Suppliers, Opening Cost Basis & Promo Vouchers)
            SupplierSeeder::class,
            OpeningRestockSeeder::class,
            VoucherSeeder::class,

            // Company Profile & Website CMS Content
            BannerSeeder::class,
            PickupPointSeeder::class,
            FaqSeeder::class,
            SiteSettingSeeder::class,
            ReviewSeeder::class,
        ]);
    }
}
