<?php

namespace Database\Seeders\Operations;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    /**
     * Seed baseline promo vouchers (percentage, fixed-amount & draft) using VoucherFactory.
     */
    public function run(): void
    {
        Voucher::updateOrCreate(
            ['code' => 'SEDUH10'],
            Voucher::factory()->percentage(10, 10000)->raw([
                'code' => 'SEDUH10',
                'name' => 'BINUS Welcome 10% Off',
                'name_id' => 'Diskon Selamat Datang BINUS 10%',
                'min_order_subtotal' => 30000,
                'usage_limit' => 200,
                'usage_limit_per_user' => 1,
            ])
        );

        Voucher::updateOrCreate(
            ['code' => 'BIFEST5K'],
            Voucher::factory()->fixedAmount(5000)->raw([
                'code' => 'BIFEST5K',
                'name' => 'BiFest Booth Rp 5.000 Off',
                'name_id' => 'Potongan Booth BiFest Rp 5.000',
                'min_order_subtotal' => 20000,
                'usage_limit' => 150,
                'usage_limit_per_user' => 2,
            ])
        );

        Voucher::updateOrCreate(
            ['code' => 'EARLYBIRD15'],
            Voucher::factory()->percentage(15, 15000)->inactive()->raw([
                'code' => 'EARLYBIRD15',
                'name' => 'Morning Coffee 15% Off (Draft)',
                'name_id' => 'Diskon Kopi Pagi 15% (Draf)',
                'min_order_subtotal' => 40000,
                'usage_limit' => 50,
                'usage_limit_per_user' => 1,
            ])
        );
    }
}
