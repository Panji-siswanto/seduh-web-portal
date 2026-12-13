<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\StockMovement;

class OrderStockReconciler
{
    /**
     * Commit reserved stock into sold stock (quantity_on_hand) and log sale_out movements.
     * Caller must wrap in DB::transaction() with locked Order.
     */
    public function commitReservedToSold(Order $order, ?int $performedBy = null, ?string $sourceLabel = null): void
    {
        $order->loadMissing('items.productVariant');

        foreach ($order->items as $item) {
            $stockVariantId = $item->productVariant?->effectiveStockVariantId() ?? $item->product_variant_id;
            $multiplier = $item->productVariant?->effectiveMultiplier() ?? 1;
            $baseQty = $item->quantity * $multiplier;

            $inventory = Inventory::where('product_variant_id', $stockVariantId)
                ->lockForUpdate()
                ->first();

            if ($inventory) {
                $release = min($inventory->quantity_reserved, $baseQty);
                $inventory->quantity_reserved -= $release;
                $inventory->quantity_on_hand -= $baseQty;
                $inventory->save();
            }

            $reasonSuffix = $multiplier > 1 ? " ({$item->quantity}× {$item->sku}, {$multiplier} units each)" : '';
            $reason = $sourceLabel
                ? "Order {$order->order_number} paid via {$sourceLabel}{$reasonSuffix}"
                : "Order {$order->order_number} confirmed paid{$reasonSuffix}";

            StockMovement::create([
                'product_variant_id' => $stockVariantId,
                'type' => StockMovementType::SaleOut,
                'quantity_change' => -$baseQty,
                'order_item_id' => $item->id,
                'performed_by' => $performedBy,
                'reason' => $reason,
            ]);
        }
    }

    /**
     * Release reserved stock back to available inventory (for unpaid cancel/expiry).
     * Caller must wrap in DB::transaction() with locked Order.
     */
    public function releaseReserved(Order $order): void
    {
        $order->loadMissing('items.productVariant');

        foreach ($order->items as $item) {
            $stockVariantId = $item->productVariant?->effectiveStockVariantId() ?? $item->product_variant_id;
            $baseQty = $item->quantity * ($item->productVariant?->effectiveMultiplier() ?? 1);

            $inventory = Inventory::where('product_variant_id', $stockVariantId)
                ->lockForUpdate()
                ->first();

            if ($inventory && $inventory->quantity_reserved > 0) {
                $inventory->quantity_reserved -= min($inventory->quantity_reserved, $baseQty);
                $inventory->save();
            }
        }
    }

    /**
     * Restore on-hand stock when a paid order is later cancelled, logging return_in movements.
     * Caller must wrap in DB::transaction() with locked Order.
     */
    public function restockCancelledPaidOrder(Order $order, ?int $performedBy = null): void
    {
        $order->loadMissing('items.productVariant');

        foreach ($order->items as $item) {
            $stockVariantId = $item->productVariant?->effectiveStockVariantId() ?? $item->product_variant_id;
            $multiplier = $item->productVariant?->effectiveMultiplier() ?? 1;
            $baseQty = $item->quantity * $multiplier;

            $inventory = Inventory::where('product_variant_id', $stockVariantId)
                ->lockForUpdate()
                ->first();

            if ($inventory) {
                $inventory->quantity_on_hand += $baseQty;
                $inventory->save();
            }

            $reasonSuffix = $multiplier > 1 ? " ({$item->quantity}× {$item->sku}, {$multiplier} units each)" : '';

            StockMovement::create([
                'product_variant_id' => $stockVariantId,
                'type' => StockMovementType::ReturnIn,
                'quantity_change' => $baseQty,
                'order_item_id' => $item->id,
                'performed_by' => $performedBy,
                'reason' => "Order {$order->order_number} cancelled after payment{$reasonSuffix}",
            ]);
        }
    }
}
