<?php

namespace App\Livewire\Operations;

use App\Enums\StockMovementType;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\StockMovement;
use App\Services\ExpiredOrderReleaser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class InventoryMonitor extends Component
{
    use WithPagination;

    public string $search = '';

    public string $stockFilter = 'all';

    public bool $showAdjustModal = false;

    public ?int $adjustingInventoryId = null;

    public string $adjustingLabel = '';

    public int $adjustingOnHand = 0;

    public int $adjustingReserved = 0;

    public string $adjustmentType = StockMovementType::AdjustmentIn->value;

    public int $adjustmentQty = 1;

    public string $adjustmentReason = '';

    public bool $showThresholdModal = false;

    public ?int $thresholdInventoryId = null;

    public string $thresholdLabel = '';

    public int $low_stock_threshold = 10;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage('inventoryPage');
    }

    public function updatedStockFilter(): void
    {
        $this->resetPage('inventoryPage');
    }

    public function openAdjustModal(int $inventoryId): void
    {
        $inventory = Inventory::with(['productVariant.product', 'productVariant.optionValues'])->findOrFail($inventoryId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->adjustingInventoryId = $inventory->id;
        $this->adjustingLabel = ($inventory->productVariant?->product?->name ?? 'Archived Product').' ('.($inventory->productVariant?->sku ?? 'N/A').')';
        $this->adjustingOnHand = $inventory->quantity_on_hand;
        $this->adjustingReserved = $inventory->quantity_reserved;
        $this->adjustmentType = StockMovementType::AdjustmentIn->value;
        $this->adjustmentQty = 1;
        $this->adjustmentReason = '';

        $this->showThresholdModal = false;
        $this->showAdjustModal = true;
    }

    public function saveAdjustment(): void
    {
        $allowedTypes = [
            StockMovementType::AdjustmentIn->value,
            StockMovementType::ReturnIn->value,
            StockMovementType::AdjustmentOut->value,
            StockMovementType::Waste->value,
        ];

        $validated = $this->validate([
            'adjustmentType' => ['required', 'string', Rule::in($allowedTypes)],
            'adjustmentQty' => ['required', 'integer', 'min:1', 'max:100000'],
            'adjustmentReason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $type = StockMovementType::from($validated['adjustmentType']);
        $isOutbound = in_array($type, [StockMovementType::AdjustmentOut, StockMovementType::Waste], true);
        $qty = (int) $validated['adjustmentQty'];
        $delta = $isOutbound ? -$qty : $qty;
        $reason = trim($validated['adjustmentReason']);
        $userId = Auth::id();

        $guardError = null;
        $skuLabel = $this->adjustingLabel;

        DB::transaction(function () use ($type, $isOutbound, $qty, $delta, $reason, $userId, &$guardError) {
            $locked = Inventory::whereKey($this->adjustingInventoryId)->lockForUpdate()->firstOrFail();

            if ($isOutbound && ($locked->quantity_on_hand + $delta) < $locked->quantity_reserved) {
                $guardError = "Cannot deduct {$qty} units; only {$locked->available} available after {$locked->quantity_reserved} reserved.";

                return;
            }

            $locked->quantity_on_hand += $delta;
            $locked->save();

            StockMovement::create([
                'product_variant_id' => $locked->product_variant_id,
                'type' => $type,
                'quantity_change' => $delta,
                'performed_by' => $userId,
                'reason' => $reason,
            ]);
        });

        if ($guardError !== null) {
            $this->addError('adjustmentQty', $guardError);

            return;
        }

        $signed = $delta > 0 ? "+{$delta}" : (string) $delta;
        $this->showAdjustModal = false;
        $this->errorMessage = null;
        $this->statusMessage = "Recorded {$type->value} ({$signed}) for {$skuLabel}.";
        $this->dispatch('stock-adjusted');
    }

    public function openThresholdModal(int $inventoryId): void
    {
        $inventory = Inventory::with('productVariant.product')->findOrFail($inventoryId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->thresholdInventoryId = $inventory->id;
        $this->thresholdLabel = ($inventory->productVariant?->product?->name ?? 'Archived Product').' ('.($inventory->productVariant?->sku ?? 'N/A').')';
        $this->low_stock_threshold = $inventory->low_stock_threshold;

        $this->showAdjustModal = false;
        $this->showThresholdModal = true;
    }

    public function saveThreshold(): void
    {
        $validated = $this->validate([
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        Inventory::findOrFail($this->thresholdInventoryId)->update([
            'low_stock_threshold' => (int) $validated['low_stock_threshold'],
        ]);

        $this->showThresholdModal = false;
        $this->errorMessage = null;
        $this->statusMessage = "Low-stock threshold updated to {$validated['low_stock_threshold']} for {$this->thresholdLabel}.";
    }

    public function closeModals(): void
    {
        $this->showAdjustModal = false;
        $this->showThresholdModal = false;
        $this->resetValidation();
    }

    public function render()
    {
        app(ExpiredOrderReleaser::class)->release();

        $poolBaseQuery = Inventory::query()
            ->where(function ($query) {
                $query->whereHas('productVariant', fn ($q) => $q->whereNull('stock_source_variant_id'))
                    ->orWhere(function ($archivedWithStock) {
                        $archivedWithStock
                            ->whereHas('productVariant', fn ($q) => $q->onlyTrashed()->whereNull('stock_source_variant_id'))
                            ->where(fn ($s) => $s->where('quantity_on_hand', '>', 0)->orWhere('quantity_reserved', '>', 0));
                    });
            });

        $activePoolsQuery = Inventory::query()
            ->whereHas('productVariant', fn ($q) => $q->whereNull('stock_source_variant_id')->whereHas('product'));

        $inventories = (clone $poolBaseQuery)
            ->with([
                'productVariant.product',
                'productVariant.optionValues',
                'productVariant.dependentVariants.product',
                'productVariant.dependentVariants.optionValues',
            ])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->whereHas('productVariant', function ($variantQuery) use ($term) {
                    $variantQuery->withTrashed()->where(function ($inner) use ($term) {
                        $inner->where('sku', 'like', $term)
                            ->orWhereHas('product', fn ($pq) => $pq->withTrashed()->where('name', 'like', $term))
                            ->orWhereHas('dependentVariants', function ($depQuery) use ($term) {
                                $depQuery->where('sku', 'like', $term)
                                    ->orWhereHas('product', fn ($dpq) => $dpq->withTrashed()->where('name', 'like', $term));
                            });
                    });
                });
            })
            ->when($this->stockFilter === 'low', function ($query) {
                $query->whereHas('productVariant', fn ($q) => $q->whereNull('stock_source_variant_id'))
                    ->whereRaw('quantity_on_hand <= quantity_reserved + low_stock_threshold');
            })
            ->orderByRaw('(quantity_on_hand - quantity_reserved) ASC')
            ->orderBy('id')
            ->paginate(12, ['*'], 'inventoryPage');

        $activeCartCounts = [];
        $cartItems = CartItem::with('productVariant')->get();
        foreach ($cartItems as $cartItem) {
            $poolId = $cartItem->productVariant?->effectiveStockVariantId() ?? $cartItem->product_variant_id;
            $baseUnits = $cartItem->quantity * ($cartItem->productVariant?->effectiveMultiplier() ?? 1);
            $activeCartCounts[$poolId] = ($activeCartCounts[$poolId] ?? 0) + $baseUnits;
        }

        $totalOnHand = (int) (clone $poolBaseQuery)->sum('quantity_on_hand');
        $totalReserved = (int) (clone $poolBaseQuery)->sum('quantity_reserved');

        $summary = [
            'available' => max(0, $totalOnHand - $totalReserved),
            'on_hand' => $totalOnHand,
            'reserved' => $totalReserved,
            'low_stock' => (clone $activePoolsQuery)->whereRaw('quantity_on_hand <= quantity_reserved + low_stock_threshold')->count(),
            'in_carts' => (int) array_sum($activeCartCounts),
        ];

        return view('livewire.operations.inventory-monitor', [
            'inventories' => $inventories,
            'activeCartCounts' => $activeCartCounts,
            'summary' => $summary,
        ]);
    }
}
