<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\RestockItem;

class InventoryCostService
{
    /**
     * Compute the Weighted Average Cost (IDR per base unit) for an independent stock pool.
     */
    public function poolWeightedAverageCost(int $poolVariantId): ?int
    {
        $row = RestockItem::query()
            ->where('product_variant_id', $poolVariantId)
            ->selectRaw('COALESCE(SUM(quantity), 0) as total_qty, COALESCE(SUM(quantity * unit_cost), 0) as total_value')
            ->first();

        $totalQty = (int) ($row?->total_qty ?? 0);
        if ($totalQty <= 0) {
            return null;
        }

        $totalValue = (int) ($row?->total_value ?? 0);

        return (int) round($totalValue / $totalQty);
    }

    /**
     * Return Weighted Average Cost keyed by independent stock pool variant ID.
     *
     * @return array<int, int>
     */
    public function poolWeightedAverageCostMap(): array
    {
        $rows = RestockItem::query()
            ->selectRaw('product_variant_id, COALESCE(SUM(quantity), 0) as total_qty, COALESCE(SUM(quantity * unit_cost), 0) as total_value')
            ->groupBy('product_variant_id')
            ->havingRaw('COALESCE(SUM(quantity), 0) > 0')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $qty = (int) $row->total_qty;
            if ($qty > 0) {
                $map[(int) $row->product_variant_id] = (int) round(((int) $row->total_value) / $qty);
            }
        }

        return $map;
    }

    /**
     * Resolve effective unit cost (IDR) for a variant, accounting for shared stock pool & multiplier.
     *
     * @param  array<int, int>|null  $poolWacMap
     */
    public function variantUnitCost(ProductVariant $variant, ?array $poolWacMap = null): ?int
    {
        $poolId = $variant->effectiveStockVariantId();
        $multiplier = $variant->effectiveMultiplier();

        $poolCost = $poolWacMap !== null
            ? ($poolWacMap[$poolId] ?? null)
            : $this->poolWeightedAverageCost($poolId);

        return $poolCost !== null ? ($poolCost * $multiplier) : null;
    }

    /**
     * Resolve unit cost for an OrderItem, preserving frozen historical cost when present.
     *
     * @param  array<int, int>  $poolWacMap
     */
    public function resolveOrderItemUnitCost(OrderItem $item, array $poolWacMap): int
    {
        if ($item->unit_cost !== null) {
            return (int) $item->unit_cost;
        }

        if ($item->productVariant !== null) {
            return $this->variantUnitCost($item->productVariant, $poolWacMap) ?? 0;
        }

        return 0;
    }

    /**
     * Value current physical on-hand inventory across independent stock pools using pool WAC.
     *
     * @param  array<int, int>|null  $poolWacMap
     * @return array{
     *     total_units: int,
     *     total_value: int,
     *     pools: array<int, array{
     *         variant_id: int,
     *         sku: string,
     *         product_name: string,
     *         variant_label: string,
     *         price: int,
     *         on_hand: int,
     *         wac: int|null,
     *         unit_margin: int|null,
     *         margin_percent: float|null,
     *         asset_value: int
     *     }>
     * }
     */
    public function inventoryAssetValuation(?array $poolWacMap = null): array
    {
        $wacMap = $poolWacMap ?? $this->poolWeightedAverageCostMap();

        $poolVariants = ProductVariant::independentStock()
            ->with(['product', 'optionValues', 'inventory'])
            ->orderBy('sku')
            ->get();

        $pools = [];
        $totalUnits = 0;
        $totalValue = 0;

        foreach ($poolVariants as $variant) {
            $onHand = max(0, (int) ($variant->inventory?->quantity_on_hand ?? 0));
            $price = (int) $variant->price;
            $wac = $wacMap[$variant->id] ?? null;
            $unitMargin = $wac !== null ? ($price - $wac) : null;
            $marginPercent = ($wac !== null && $price > 0)
                ? round((($price - $wac) / $price) * 100, 1)
                : null;
            $assetValue = $wac !== null ? ($onHand * $wac) : 0;

            $totalUnits += $onHand;
            $totalValue += $assetValue;

            $pools[] = [
                'variant_id' => (int) $variant->id,
                'sku' => $variant->sku,
                'product_name' => $variant->product?->name ?? 'Archived Product',
                'variant_label' => $variant->label,
                'price' => $price,
                'on_hand' => $onHand,
                'wac' => $wac,
                'unit_margin' => $unitMargin,
                'margin_percent' => $marginPercent,
                'asset_value' => $assetValue,
            ];
        }

        return [
            'total_units' => $totalUnits,
            'total_value' => $totalValue,
            'pools' => $pools,
        ];
    }
}
