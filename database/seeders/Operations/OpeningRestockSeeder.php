<?php

namespace Database\Seeders\Operations;

use App\Models\ProductVariant;
use App\Models\Restock;
use App\Models\RestockItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class OpeningRestockSeeder extends Seeder
{
    /**
     * Seed opening stock cost basis (RST-OPENING-001) for the initial catalogue stock pools
     * without duplicating inventory on-hand quantities or StockMovement rows.
     */
    public function run(): void
    {
        $receiverId = User::where('email', 'manager@seduh.test')->value('id')
            ?? User::where('email', 'admin@seduh.test')->value('id');

        $openingRows = [
            'SDH-POUCH-ORIG' => ['quantity' => 60, 'unit_cost' => 12000],
            'SDH-POUCH-LESS' => ['quantity' => 10, 'unit_cost' => 12000],
            'SDH-CUP-ICED' => ['quantity' => 50, 'unit_cost' => 16000],
        ];

        $variants = ProductVariant::query()
            ->whereIn('sku', array_keys($openingRows))
            ->get()
            ->keyBy('sku');

        if ($variants->isEmpty()) {
            return;
        }

        $restock = Restock::firstOrCreate(
            ['reference_no' => 'RST-OPENING-001'],
            [
                'supplier_id' => null,
                'received_by' => $receiverId,
                'received_at' => now()->subDays(7)->startOfDay()->addHours(9),
                'notes' => 'Opening stock',
            ]
        );

        foreach ($openingRows as $sku => $row) {
            $variant = $variants->get($sku);
            if (! $variant) {
                continue;
            }

            RestockItem::updateOrCreate(
                [
                    'restock_id' => $restock->id,
                    'product_variant_id' => $variant->id,
                ],
                [
                    'quantity' => $row['quantity'],
                    'unit_cost' => $row['unit_cost'],
                    'expiry_date' => null,
                ]
            );
        }
    }
}
