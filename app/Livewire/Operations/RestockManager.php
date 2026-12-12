<?php

namespace App\Livewire\Operations;

use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\Restock;
use App\Models\RestockItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class RestockManager extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public string $supplier_id = '';

    public string $reference_no = '';

    public string $received_at = '';

    public string $notes = '';

    /** @var array<int, array{product_variant_id: string, quantity: int|string, unit_cost: int|string, expiry_date: string}> */
    public array $items = [];

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage('restocksPage');
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->supplier_id = '';
        $this->reference_no = 'RST-'.now()->format('Ymd-His');
        $this->received_at = now()->format('Y-m-d\TH:i');
        $this->notes = '';
        $this->items = [
            $this->blankItemRow(),
        ];

        $this->showModal = true;
    }

    public function addItemRow(): void
    {
        $this->items[] = $this->blankItemRow();
    }

    public function removeItemRow(int $index): void
    {
        if (count($this->items) <= 1) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function save(): void
    {
        $this->reference_no = strtoupper(trim($this->reference_no));

        $validated = $this->validate([
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'reference_no' => ['required', 'string', 'max:50', Rule::unique('restocks', 'reference_no')],
            'received_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_variant_id' => ['required', 'integer', Rule::exists('product_variants', 'id')->whereNull('stock_source_variant_id'), 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_cost' => ['required', 'integer', 'min:0'],
            'items.*.expiry_date' => ['nullable', 'date'],
        ], [
            'items.*.product_variant_id.required' => 'Please select a stock pool variant for every row.',
            'items.*.product_variant_id.exists' => 'Shared-stock variants cannot be restocked directly — restock their base stock pool instead.',
            'items.*.product_variant_id.distinct' => 'Each stock pool can only appear once per restock batch.',
        ]);

        $userId = Auth::id();
        $totalUnits = 0;

        DB::transaction(function () use ($validated, $userId, &$totalUnits) {
            $restock = Restock::create([
                'supplier_id' => $validated['supplier_id'] !== null && $validated['supplier_id'] !== '' ? (int) $validated['supplier_id'] : null,
                'received_by' => $userId,
                'reference_no' => $validated['reference_no'],
                'received_at' => $validated['received_at'],
                'notes' => trim($validated['notes'] ?? '') ?: null,
            ]);

            foreach ($validated['items'] as $row) {
                $variantId = (int) $row['product_variant_id'];
                $quantity = (int) $row['quantity'];
                $unitCost = (int) $row['unit_cost'];
                $expiryDate = trim($row['expiry_date'] ?? '') ?: null;

                $restockItem = RestockItem::create([
                    'restock_id' => $restock->id,
                    'product_variant_id' => $variantId,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'expiry_date' => $expiryDate,
                ]);

                $inventory = Inventory::firstOrCreate(
                    ['product_variant_id' => $variantId],
                    [
                        'quantity_on_hand' => 0,
                        'quantity_reserved' => 0,
                        'low_stock_threshold' => 10,
                    ]
                );

                $lockedInventory = Inventory::whereKey($inventory->id)->lockForUpdate()->firstOrFail();
                $lockedInventory->quantity_on_hand += $quantity;
                $lockedInventory->save();

                StockMovement::create([
                    'product_variant_id' => $variantId,
                    'type' => StockMovementType::RestockIn,
                    'quantity_change' => $quantity,
                    'restock_item_id' => $restockItem->id,
                    'performed_by' => $userId,
                    'reason' => 'Restock '.$restock->reference_no,
                ]);

                $totalUnits += $quantity;
            }
        });

        $this->showModal = false;
        $this->errorMessage = null;
        $this->statusMessage = "Restock {$validated['reference_no']} recorded (+{$totalUnits} units added to inventory).";
        $this->items = [];
        $this->resetValidation();
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    /**
     * @return array{product_variant_id: string, quantity: int, unit_cost: int, expiry_date: string}
     */
    private function blankItemRow(): array
    {
        return [
            'product_variant_id' => '',
            'quantity' => 10,
            'unit_cost' => 8000,
            'expiry_date' => '',
        ];
    }

    public function render()
    {
        $restocks = Restock::query()
            ->with([
                'supplier',
                'receiver',
                'items.productVariant.product',
                'items.productVariant.optionValues',
            ])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('reference_no', 'like', $term)
                        ->orWhere('notes', 'like', $term)
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', $term));
                });
            })
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'restocksPage');

        $suppliers = Supplier::active()->orderBy('name')->get();
        $variants = ProductVariant::independentStock()
            ->with(['product', 'optionValues'])
            ->orderBy('sku')
            ->get();

        return view('livewire.operations.restock-manager', [
            'restocks' => $restocks,
            'suppliers' => $suppliers,
            'variants' => $variants,
        ]);
    }
}