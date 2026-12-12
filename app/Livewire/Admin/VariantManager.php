<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\OptionType;
use App\Models\OptionValue;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class VariantManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $productFilter = '';

    public string $statusFilter = 'active';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public bool $showModal = false;

    public ?int $editingId = null;

    public int $editingPendingOrdersCount = 0;

    public string $product_id = '';

    public string $sku = '';

    public int $price = 0;

    public int $weight_grams = 150;

    public int $initial_stock = 0;

    public int $low_stock_threshold = 10;

    public string $stock_source_variant_id = '';

    public int $stock_multiplier = 1;

    public bool $is_active = true;

    /** @var array<int, string> */
    public array $selectedOptions = [];

    // Bulk Assign Variants modal
    public bool $showAssignModal = false;

    public string $assign_product_id = '';

    public int $assign_price = 20000;

    public int $assign_weight_grams = 350;

    public int $assign_initial_stock = 20;

    public int $assign_low_stock_threshold = 10;

    public string $assign_stock_mode = 'shared_new';

    public string $assign_stock_source_variant_id = '';

    public int $assign_stock_multiplier = 1;

    /** @var array<int, string> */
    public array $assignSelectedOptionIds = [];

    // Archive Confirmation modal
    public bool $showArchiveModal = false;

    public ?int $archivingVariantId = null;

    public string $archivingVariantLabel = '';

    public string $archivingVariantSku = '';

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    #[On('catalogue-updated')]
    public function refreshCatalogue(): void
    {
        // Triggers live re-render when sibling tabs mutate products, categories, or options.
    }

    #[On('open-product-variants')]
    public function filterForProduct(int $productId, bool $openAssignModal = false): void
    {
        $this->productFilter = (string) $productId;
        $this->statusFilter = 'active';
        $this->search = '';
        $this->resetPage('variantsPage');

        if ($openAssignModal) {
            $this->openAssignModal($productId);
        }
    }

    public function sortBy(string $field): void
    {
        $allowed = ['product', 'sku', 'price', 'weight_grams', 'stock', 'is_active'];
        if (! in_array($field, $allowed, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = in_array($field, ['price', 'weight_grams', 'stock', 'is_active'], true) ? 'desc' : 'asc';
        }

        $this->resetPage('variantsPage');
    }

    public function updatedSearch(): void
    {
        $this->resetPage('variantsPage');
    }

    public function updatedProductFilter(): void
    {
        $this->resetPage('variantsPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('variantsPage');
    }

    public function updatedAssignProductId(): void
    {
        if (count($this->assignSelectedOptionIds) === 0) {
            return;
        }

        $product = $this->assign_product_id !== '' ? Product::with('category')->find((int) $this->assign_product_id) : null;
        $allowedIds = $this->filterOptionTypesForCategory(
            OptionType::with(['optionValues' => fn ($q) => $q->orderBy('sort_order')->orderBy('value')])->get(),
            $product?->category
        )->flatMap(fn (OptionType $t) => $t->optionValues->pluck('id'))->all();

        $this->assignSelectedOptionIds = array_values(array_filter(
            $this->assignSelectedOptionIds,
            fn ($id) => in_array((int) $id, $allowedIds, true)
        ));
    }

    public function updatedProductId(): void
    {
        if (count($this->selectedOptions) === 0) {
            return;
        }

        $product = $this->product_id !== '' ? Product::withTrashed()->with('category')->find((int) $this->product_id) : null;
        $allowedIds = $this->filterOptionTypesForCategory(
            OptionType::with(['optionValues' => fn ($q) => $q->orderBy('sort_order')->orderBy('value')])->get(),
            $product?->category
        )->flatMap(fn (OptionType $t) => $t->optionValues->pluck('id'))->all();

        foreach ($this->selectedOptions as $typeId => $valId) {
            if ($valId !== '' && $valId !== null && ! in_array((int) $valId, $allowedIds, true)) {
                $this->selectedOptions[$typeId] = '';
            }
        }
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $firstProduct = Product::orderBy('name')->first();
        $this->product_id = $this->productFilter !== ''
            ? $this->productFilter
            : ($firstProduct ? (string) $firstProduct->id : '');
        $this->showModal = true;
    }

    public function openEditModal(int $variantId): void
    {
        $variant = ProductVariant::withTrashed()
            ->with(['optionValues', 'inventory'])
            ->findOrFail($variantId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->editingId = $variant->id;
        $this->product_id = (string) $variant->product_id;
        $this->sku = $variant->sku;
        $this->price = $variant->price;
        $this->weight_grams = $variant->weight_grams;
        $this->initial_stock = 0;
        $this->low_stock_threshold = $variant->inventory?->low_stock_threshold ?? 10;
        $this->stock_source_variant_id = $variant->stock_source_variant_id ? (string) $variant->stock_source_variant_id : '';
        $this->stock_multiplier = $variant->effectiveMultiplier();
        $this->is_active = $variant->is_active;

        $this->selectedOptions = [];
        foreach ($variant->optionValues as $optionValue) {
            $this->selectedOptions[$optionValue->option_type_id] = (string) $optionValue->id;
        }

        $this->editingPendingOrdersCount = Order::where('status', OrderStatus::PendingPayment)
            ->whereHas('items', fn ($q) => $q->where('product_variant_id', $variant->id))
            ->count();

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function openAssignModal(?int $productId = null): void
    {
        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $targetId = $productId ?? ($this->productFilter !== '' ? (int) $this->productFilter : null);
        if (! $targetId) {
            $targetId = Product::orderBy('name')->value('id');
        }

        $this->assign_product_id = $targetId ? (string) $targetId : '';
        $this->assign_price = 20000;
        $this->assign_weight_grams = 350;
        $this->assign_initial_stock = 20;
        $this->assign_low_stock_threshold = 10;
        $this->assign_stock_mode = 'shared_new';
        $this->assign_stock_source_variant_id = '';
        $this->assign_stock_multiplier = 1;
        $this->assignSelectedOptionIds = [];
        $this->showAssignModal = true;
    }

    public function closeAssignModal(): void
    {
        $this->showAssignModal = false;
        $this->resetValidation();
    }

    public function saveAssignedVariants(): void
    {
        $validated = $this->validate([
            'assign_product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'assign_price' => ['required', 'integer', 'min:0'],
            'assign_weight_grams' => ['required', 'integer', 'min:0'],
            'assign_initial_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'assign_low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'assign_stock_mode' => ['required', Rule::in(['shared_new', 'independent', 'existing_pool'])],
            'assign_stock_source_variant_id' => [
                Rule::requiredIf($this->assign_stock_mode === 'existing_pool'),
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')->whereNull('stock_source_variant_id'),
            ],
            'assign_stock_multiplier' => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'assign_stock_source_variant_id.required' => 'Please select an existing stock pool to share from.',
            'assign_stock_source_variant_id.exists' => 'Selected stock source must be an independent stock pool.',
        ]);

        $product = Product::with('category')->findOrFail((int) $validated['assign_product_id']);

        $allowedIds = $this->filterOptionTypesForCategory(
            OptionType::with(['optionValues' => fn ($q) => $q->orderBy('sort_order')->orderBy('value')])->orderBy('name')->get(),
            $product->category
        )->flatMap(fn (OptionType $t) => $t->optionValues->pluck('id'))->all();

        $selectedIds = collect($this->assignSelectedOptionIds)
            ->filter(fn ($id) => $id !== '' && $id !== null)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => in_array($id, $allowedIds, true))
            ->unique()
            ->values()
            ->all();

        $optionGroups = OptionValue::whereIn('id', $selectedIds)
            ->orderBy('option_type_id')
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get()
            ->groupBy('option_type_id')
            ->map(fn ($group) => $group->all())
            ->values()
            ->all();

        $combinations = [[]];
        foreach ($optionGroups as $group) {
            $next = [];
            foreach ($combinations as $combo) {
                foreach ($group as $optionValue) {
                    $next[] = [...$combo, $optionValue];
                }
            }
            $combinations = $next;
        }

        $existingSignatures = ProductVariant::withTrashed()
            ->where('product_id', $product->id)
            ->with('optionValues')
            ->get()
            ->map(function (ProductVariant $v): string {
                return $v->optionValues->pluck('id')->sort()->values()->implode('-');
            })
            ->all();

        $created = 0;
        $skipped = 0;
        $userId = Auth::id();

        DB::transaction(function () use ($product, $validated, $combinations, $existingSignatures, $userId, &$created, &$skipped): void {
            $poolOwnerId = match ($validated['assign_stock_mode']) {
                'existing_pool' => (int) $validated['assign_stock_source_variant_id'],
                'shared_new' => ProductVariant::independentStock()
                    ->where('product_id', $product->id)
                    ->orderBy('id')
                    ->value('id'),
                default => null,
            };

            foreach ($combinations as $combo) {
                $optionIds = collect($combo)->pluck('id')->sort()->values()->all();
                $signature = implode('-', $optionIds);

                if (in_array($signature, $existingSignatures, true)) {
                    $skipped++;

                    continue;
                }

                $sku = $this->generateUniqueSku($product->slug, $combo);
                $isOwnPool = $validated['assign_stock_mode'] === 'independent'
                    || ($validated['assign_stock_mode'] === 'shared_new' && $poolOwnerId === null);

                $sourceId = match ($validated['assign_stock_mode']) {
                    'existing_pool' => $poolOwnerId,
                    'shared_new' => $poolOwnerId,
                    default => null,
                };

                $multiplier = $validated['assign_stock_mode'] === 'existing_pool'
                    ? max(1, (int) $validated['assign_stock_multiplier'])
                    : 1;

                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'stock_source_variant_id' => $sourceId,
                    'stock_multiplier' => $multiplier,
                    'sku' => $sku,
                    'price' => (int) $validated['assign_price'],
                    'weight_grams' => (int) $validated['assign_weight_grams'],
                    'is_active' => true,
                ]);

                if (count($optionIds) > 0) {
                    $variant->optionValues()->sync($optionIds);
                }

                $onHand = $isOwnPool ? (int) $validated['assign_initial_stock'] : 0;

                Inventory::create([
                    'product_variant_id' => $variant->id,
                    'quantity_on_hand' => $onHand,
                    'quantity_reserved' => 0,
                    'low_stock_threshold' => (int) $validated['assign_low_stock_threshold'],
                ]);

                if ($isOwnPool && $onHand > 0) {
                    StockMovement::create([
                        'product_variant_id' => $variant->id,
                        'type' => StockMovementType::AdjustmentIn,
                        'quantity_change' => $onHand,
                        'performed_by' => $userId,
                        'reason' => "Initial stock on variant assignment ({$product->name})",
                    ]);
                }

                if ($validated['assign_stock_mode'] === 'shared_new' && $poolOwnerId === null) {
                    $poolOwnerId = $variant->id;
                }

                $existingSignatures[] = $signature;
                $created++;
            }
        });

        Cache::forget('seduh.catalogue.cart_membership');
        $this->dispatch('catalogue-updated');
        $this->showAssignModal = false;
        $this->resetPage('variantsPage');

        if ($created === 0) {
            $this->statusMessage = null;
            $this->errorMessage = "All selected variant combinations already exist on \"{$product->name}\" (including archived variants).";

            return;
        }

        $this->errorMessage = null;
        $skippedNote = $skipped > 0 ? " ({$skipped} existing skipped)" : '';
        $this->statusMessage = "Assigned {$created} ".($created === 1 ? 'variant' : 'variants')." to \"{$product->name}\"{$skippedNote} — now ready on Shop & Catalogue.";
    }

    public function save(): void
    {
        $this->sku = strtoupper(trim($this->sku));

        $validated = $this->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'sku' => ['required', 'string', 'max:50', Rule::unique('product_variants', 'sku')->ignore($this->editingId)],
            'price' => ['required', 'integer', 'min:0'],
            'weight_grams' => ['required', 'integer', 'min:0'],
            'initial_stock' => ['integer', 'min:0', 'max:100000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0'],
            'stock_source_variant_id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')->whereNull('stock_source_variant_id')],
            'stock_multiplier' => ['required', 'integer', 'min:1', 'max:20'],
            'is_active' => ['boolean'],
        ], [
            'sku.unique' => 'This SKU is already registered (including archived variants). Historical SKUs cannot be reused.',
            'stock_source_variant_id.exists' => 'Stock source must be an independent stock pool variant.',
        ]);

        $sourceId = ($validated['stock_source_variant_id'] ?? null) !== null && $validated['stock_source_variant_id'] !== ''
            ? (int) $validated['stock_source_variant_id']
            : null;
        $multiplier = $sourceId !== null ? (int) $validated['stock_multiplier'] : 1;

        if ($this->editingId !== null && $sourceId === $this->editingId) {
            $this->addError('stock_source_variant_id', 'A variant cannot share stock from itself.');

            return;
        }

        if (
            $this->editingId !== null
            && $sourceId !== null
            && ProductVariant::withTrashed()->where('stock_source_variant_id', $this->editingId)->exists()
        ) {
            $this->addError('stock_source_variant_id', 'This variant owns a shared stock pool used by other variants. Unlink dependents first.');

            return;
        }

        $requestedOptionIds = collect($this->selectedOptions)
            ->filter(fn ($id) => $id !== '' && $id !== null)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $existingAttachedIds = $this->editingId !== null
            ? ProductVariant::withTrashed()->find($this->editingId)?->optionValues()->pluck('option_values.id')->all() ?? []
            : [];

        $validOptionIds = OptionValue::withTrashed()
            ->whereIn('id', $requestedOptionIds)
            ->where(function ($q) use ($existingAttachedIds) {
                $q->whereNull('deleted_at');
                if (count($existingAttachedIds) > 0) {
                    $q->orWhereIn('id', $existingAttachedIds);
                }
            })
            ->pluck('id')
            ->all();

        $userId = Auth::id();

        $variant = DB::transaction(function () use ($validated, $validOptionIds, $sourceId, $multiplier, $userId): ProductVariant {
            if ($this->editingId) {
                $variant = ProductVariant::withTrashed()->findOrFail($this->editingId);
                $variant->update([
                    'product_id' => $validated['product_id'],
                    'stock_source_variant_id' => $sourceId,
                    'stock_multiplier' => $multiplier,
                    'sku' => $validated['sku'],
                    'price' => $validated['price'],
                    'weight_grams' => $validated['weight_grams'],
                    'is_active' => $validated['is_active'],
                ]);

                $variant->optionValues()->sync($validOptionIds);

                Inventory::updateOrCreate(
                    ['product_variant_id' => $variant->id],
                    ['low_stock_threshold' => $validated['low_stock_threshold']]
                );

                return $variant;
            }

            $variant = ProductVariant::create([
                'product_id' => $validated['product_id'],
                'stock_source_variant_id' => $sourceId,
                'stock_multiplier' => $multiplier,
                'sku' => $validated['sku'],
                'price' => $validated['price'],
                'weight_grams' => $validated['weight_grams'],
                'is_active' => $validated['is_active'],
            ]);

            $variant->optionValues()->sync($validOptionIds);

            $onHand = $sourceId === null ? max(0, (int) ($validated['initial_stock'] ?? 0)) : 0;

            Inventory::create([
                'product_variant_id' => $variant->id,
                'quantity_on_hand' => $onHand,
                'quantity_reserved' => 0,
                'low_stock_threshold' => $validated['low_stock_threshold'],
            ]);

            if ($sourceId === null && $onHand > 0) {
                StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'type' => StockMovementType::AdjustmentIn,
                    'quantity_change' => $onHand,
                    'performed_by' => $userId,
                    'reason' => "Initial stock on variant creation ({$variant->sku})",
                ]);
            }

            return $variant;
        });

        Cache::forget('seduh.catalogue.cart_membership');
        $this->dispatch('catalogue-updated');
        $action = $this->editingId ? 'updated' : 'created with 1:1 inventory record';
        $this->errorMessage = null;
        $this->statusMessage = "Variant \"{$variant->sku}\" {$action}.";
        $this->showModal = false;
        $this->resetForm();
    }

    public function toggleActive(int $variantId): void
    {
        $variant = ProductVariant::findOrFail($variantId);
        $variant->update(['is_active' => ! $variant->is_active]);

        Cache::forget('seduh.catalogue.cart_membership');
        $this->dispatch('catalogue-updated');
        $this->errorMessage = null;
        $this->statusMessage = "Variant \"{$variant->sku}\" is now ".($variant->is_active ? 'active' : 'hidden').'.';
    }

    public function openArchiveModal(int $variantId): void
    {
        $variant = ProductVariant::with(['product', 'optionValues'])->findOrFail($variantId);

        $this->archivingVariantId = $variant->id;
        $this->archivingVariantLabel = ($variant->product?->name ?? 'Product').' — '.$variant->label;
        $this->archivingVariantSku = $variant->sku;
        $this->showArchiveModal = true;
        $this->errorMessage = null;
    }

    public function closeArchiveModal(): void
    {
        $this->showArchiveModal = false;
        $this->archivingVariantId = null;
        $this->archivingVariantLabel = '';
        $this->archivingVariantSku = '';
    }

    public function confirmArchive(): void
    {
        if (! $this->archivingVariantId) {
            return;
        }

        $variantId = $this->archivingVariantId;
        $this->closeArchiveModal();
        $this->archive($variantId);
    }

    /**
     * Archive-only policy: soft-delete variant while handing off any shared stock pool cleanly.
     */
    public function archive(int $variantId): void
    {
        $userId = Auth::id();
        $guardError = null;
        $sku = '';

        DB::transaction(function () use ($variantId, $userId, &$guardError, &$sku): void {
            $variant = ProductVariant::with(['dependentVariants', 'inventory'])->findOrFail($variantId);
            $sku = $variant->sku;

            $survivingDependents = $variant->dependentVariants;
            $isPoolOwner = ! $variant->isSharedStock() && $survivingDependents->isNotEmpty();

            if ($isPoolOwner) {
                $sourceInv = Inventory::where('product_variant_id', $variant->id)
                    ->lockForUpdate()
                    ->first();

                if ($sourceInv && $sourceInv->quantity_reserved > 0) {
                    $guardError = "Cannot archive \"{$variant->sku}\" while {$sourceInv->quantity_reserved} unit(s) are reserved by pending orders.";

                    return;
                }

                $replacement = ProductVariant::query()
                    ->where('product_id', $variant->product_id)
                    ->where('id', '!=', $variant->id)
                    ->where('stock_multiplier', 1)
                    ->orderBy('id')
                    ->first()
                    ?? $survivingDependents->firstWhere('stock_multiplier', 1);

                if ($replacement) {
                    $replacement->update([
                        'stock_source_variant_id' => null,
                        'stock_multiplier' => 1,
                    ]);

                    ProductVariant::withTrashed()
                        ->where('stock_source_variant_id', $variant->id)
                        ->where('id', '!=', $replacement->id)
                        ->update(['stock_source_variant_id' => $replacement->id]);

                    $variant->update([
                        'stock_source_variant_id' => $replacement->id,
                        'stock_multiplier' => 1,
                    ]);

                    $available = $sourceInv?->available ?? 0;

                    if ($sourceInv && $available > 0) {
                        $targetInv = Inventory::firstOrCreate(
                            ['product_variant_id' => $replacement->id],
                            [
                                'quantity_on_hand' => 0,
                                'quantity_reserved' => 0,
                                'low_stock_threshold' => $sourceInv->low_stock_threshold,
                            ]
                        );

                        $lockedTarget = Inventory::whereKey($targetInv->id)->lockForUpdate()->firstOrFail();
                        $lockedTarget->low_stock_threshold = $sourceInv->low_stock_threshold;
                        $lockedTarget->quantity_on_hand += $available;
                        $lockedTarget->save();

                        $sourceInv->quantity_on_hand -= $available;
                        $sourceInv->save();

                        StockMovement::create([
                            'product_variant_id' => $variant->id,
                            'type' => StockMovementType::AdjustmentOut,
                            'quantity_change' => -$available,
                            'performed_by' => $userId,
                            'reason' => "Archived variant {$variant->sku} — shared pool moved to {$replacement->sku}",
                        ]);

                        StockMovement::create([
                            'product_variant_id' => $replacement->id,
                            'type' => StockMovementType::AdjustmentIn,
                            'quantity_change' => $available,
                            'performed_by' => $userId,
                            'reason' => "Archived variant {$variant->sku} — inherited shared pool from {$variant->sku}",
                        ]);
                    }
                }
            }

            $variant->update(['is_active' => false]);
            $variant->delete();
        });

        if ($guardError !== null) {
            $this->statusMessage = null;
            $this->errorMessage = $guardError;

            return;
        }

        Cache::forget('seduh.catalogue.cart_membership');
        $this->dispatch('catalogue-updated');
        $this->errorMessage = null;
        $this->statusMessage = "Variant \"{$sku}\" archived. Historical SKU remains locked.";
    }

    public function restore(int $variantId): void
    {
        $userId = Auth::id();
        $sku = '';

        DB::transaction(function () use ($variantId, $userId, &$sku): void {
            $variant = ProductVariant::onlyTrashed()->findOrFail($variantId);
            $sku = $variant->sku;

            if ($variant->isSharedStock()) {
                $source = ProductVariant::withTrashed()->find($variant->stock_source_variant_id);

                if ($source && $source->stock_source_variant_id !== null) {
                    $variant->stock_source_variant_id = $source->stock_source_variant_id;
                    $source = ProductVariant::withTrashed()->find($variant->stock_source_variant_id);
                }

                if ($source && $source->trashed() && $variant->effectiveMultiplier() === 1) {
                    $sourceInv = Inventory::where('product_variant_id', $source->id)->lockForUpdate()->first();

                    if (! $sourceInv || $sourceInv->quantity_reserved === 0) {
                        $variant->stock_source_variant_id = null;
                        $variant->stock_multiplier = 1;
                        $variant->save();

                        ProductVariant::withTrashed()
                            ->where('stock_source_variant_id', $source->id)
                            ->where('id', '!=', $variant->id)
                            ->update(['stock_source_variant_id' => $variant->id]);

                        $source->update([
                            'stock_source_variant_id' => $variant->id,
                            'stock_multiplier' => 1,
                        ]);

                        $available = $sourceInv?->available ?? 0;

                        if ($sourceInv && $available > 0) {
                            $targetInv = Inventory::firstOrCreate(
                                ['product_variant_id' => $variant->id],
                                [
                                    'quantity_on_hand' => 0,
                                    'quantity_reserved' => 0,
                                    'low_stock_threshold' => $sourceInv->low_stock_threshold,
                                ]
                            );

                            $lockedTarget = Inventory::whereKey($targetInv->id)->lockForUpdate()->firstOrFail();
                            $lockedTarget->low_stock_threshold = $sourceInv->low_stock_threshold;
                            $lockedTarget->quantity_on_hand += $available;
                            $lockedTarget->save();

                            $sourceInv->quantity_on_hand -= $available;
                            $sourceInv->save();

                            StockMovement::create([
                                'product_variant_id' => $source->id,
                                'type' => StockMovementType::AdjustmentOut,
                                'quantity_change' => -$available,
                                'performed_by' => $userId,
                                'reason' => "Restored variant {$variant->sku} — shared pool resumed on {$variant->sku}",
                            ]);

                            StockMovement::create([
                                'product_variant_id' => $variant->id,
                                'type' => StockMovementType::AdjustmentIn,
                                'quantity_change' => $available,
                                'performed_by' => $userId,
                                'reason' => "Restored variant {$variant->sku} — shared pool resumed from {$source->sku}",
                            ]);
                        }
                    }
                }
            }

            $variant->restore();
            $variant->is_active = true;
            $variant->save();
        });

        Cache::forget('seduh.catalogue.cart_membership');
        $this->dispatch('catalogue-updated');
        $this->errorMessage = null;
        $this->statusMessage = "Variant \"{$sku}\" restored and set active.";
    }

    /**
     * @param  array<int, OptionValue>  $combo
     */
    private function generateUniqueSku(string $productSlug, array $combo): string
    {
        $slugPart = strtoupper(Str::limit(Str::slug($productSlug, '-'), 18, ''));
        $optPart = collect($combo)
            ->map(fn (OptionValue $ov) => strtoupper(Str::limit(Str::slug($ov->value, ''), 6, '')))
            ->filter()
            ->implode('-');

        $base = 'SDH-'.trim($slugPart, '-').($optPart !== '' ? '-'.$optPart : '-STD');
        $base = substr($base, 0, 44);
        $candidate = $base;
        $suffix = 2;

        while (ProductVariant::withTrashed()->where('sku', $candidate)->exists()) {
            $candidate = substr($base, 0, 44).'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->editingPendingOrdersCount = 0;
        $this->product_id = '';
        $this->sku = '';
        $this->price = 0;
        $this->weight_grams = 150;
        $this->initial_stock = 0;
        $this->low_stock_threshold = 10;
        $this->stock_source_variant_id = '';
        $this->stock_multiplier = 1;
        $this->is_active = true;
        $this->selectedOptions = [];
    }

    /**
     * Filter Serving option values by category so Ready-to-Drink / Bundling products never show pouch box options and vice versa.
     *
     * @param  \Illuminate\Support\Collection<int, OptionType>  $optionTypes
     * @param  array<int, int>  $preserveIds
     * @return \Illuminate\Support\Collection<int, OptionType>
     */
    private function filterOptionTypesForCategory($optionTypes, ?Category $category, array $preserveIds = [])
    {
        if (! $category) {
            return $optionTypes;
        }

        $catText = strtolower($category->slug.' '.$category->name);
        $isPouchCategory = Str::contains($catText, ['pouch', 'sachet', 'box']);
        $isDrinkCategory = ! $isPouchCategory && Str::contains($catText, ['ready-to-drink', 'drink', 'cup', 'bundling', 'bundle', 'rtd']);

        if (! $isPouchCategory && ! $isDrinkCategory) {
            return $optionTypes;
        }

        return $optionTypes->map(function (OptionType $type) use ($isPouchCategory, $isDrinkCategory, $preserveIds): OptionType {
            $typeName = strtolower($type->name);
            if (! Str::contains($typeName, ['serving', 'ice'])) {
                return $type;
            }

            $filtered = $type->optionValues->filter(function (OptionValue $val) use ($isPouchCategory, $isDrinkCategory, $preserveIds): bool {
                if (in_array($val->id, $preserveIds, true)) {
                    return true;
                }

                $valText = strtolower($val->value);
                $isPackValue = Str::contains($valText, ['bag', 'box', 'pouch', 'sachet', 'pack']);
                $isTempValue = Str::contains($valText, ['iced', 'ice', 'hot', 'cold', 'warm']);

                if ($isDrinkCategory && $isPackValue) {
                    return false;
                }

                if ($isPouchCategory && $isTempValue) {
                    return false;
                }

                return true;
            })->values();

            $type->setRelation('optionValues', $filtered);

            return $type;
        });
    }

    public function render()
    {
        $direction = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        $variantsQuery = ProductVariant::query()
            ->when($this->statusFilter === 'archived', fn ($q) => $q->onlyTrashed())
            ->when($this->statusFilter === 'all', fn ($q) => $q->withTrashed())
            ->with(['product', 'optionValues.optionType', 'inventory', 'stockSource.inventory'])
            ->when($this->productFilter !== '', fn ($q) => $q->where('product_id', (int) $this->productFilter))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($q) use ($term) {
                    $q->where('sku', 'like', $term)
                        ->orWhereHas('product', fn ($pq) => $pq->withTrashed()->where('name', 'like', $term));
                });
            });

        match ($this->sortField) {
            'product' => $variantsQuery->orderBy(
                Product::withTrashed()->select('name')->whereColumn('products.id', 'product_variants.product_id')->limit(1),
                $direction
            ),
            'sku' => $variantsQuery->orderBy('sku', $direction),
            'price' => $variantsQuery->orderBy('price', $direction),
            'weight_grams' => $variantsQuery->orderBy('weight_grams', $direction),
            'stock' => $variantsQuery->orderByRaw(
                'COALESCE((SELECT CAST(i.quantity_on_hand AS SIGNED) - CAST(i.quantity_reserved AS SIGNED) FROM inventories i WHERE i.product_variant_id = COALESCE(product_variants.stock_source_variant_id, product_variants.id) LIMIT 1), 0) / CASE WHEN product_variants.stock_multiplier > 0 THEN product_variants.stock_multiplier ELSE 1 END '.$direction
            ),
            'is_active' => $variantsQuery->orderBy('is_active', $direction),
            default => $variantsQuery->orderBy('id', 'desc'),
        };

        $variants = $variantsQuery
            ->orderBy('id', 'desc')
            ->paginate(10, ['*'], 'variantsPage');

        $stockPoolSources = ProductVariant::independentStock()
            ->whereHas('product')
            ->with(['product', 'optionValues'])
            ->when($this->editingId !== null, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->orderBy('sku')
            ->get();

        $selectedOptionIds = collect($this->selectedOptions)
            ->filter(fn ($id) => $id !== '' && $id !== null)
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $singleProductCategory = $this->product_id !== ''
            ? Product::withTrashed()->with('category')->find((int) $this->product_id)?->category
            : null;

        $optionTypes = $this->filterOptionTypesForCategory(
            OptionType::with([
                'optionValues' => function ($q) use ($selectedOptionIds) {
                    $q->withTrashed()
                        ->where(function ($sub) use ($selectedOptionIds) {
                            $sub->whereNull('deleted_at');
                            if (count($selectedOptionIds) > 0) {
                                $sub->orWhereIn('id', $selectedOptionIds);
                            }
                        })
                        ->orderBy('sort_order')
                        ->orderBy('value');
                },
            ])->orderBy('name')->get(),
            $singleProductCategory,
            $selectedOptionIds
        );

        $assignProductCategory = $this->assign_product_id !== ''
            ? Product::with('category')->find((int) $this->assign_product_id)?->category
            : null;

        $activeOptionTypes = $this->filterOptionTypesForCategory(
            OptionType::with([
                'optionValues' => fn ($q) => $q->orderBy('sort_order')->orderBy('value'),
            ])->orderBy('name')->get(),
            $assignProductCategory
        );

        return view('livewire.admin.variant-manager', [
            'variants' => $variants,
            'products' => Product::withTrashed()->orderByRaw('deleted_at IS NOT NULL')->orderBy('name')->get(),
            'activeProducts' => Product::orderBy('name')->get(),
            'optionTypes' => $optionTypes,
            'activeOptionTypes' => $activeOptionTypes,
            'stockPoolSources' => $stockPoolSources,
            'archivedVariantsCount' => ProductVariant::onlyTrashed()->count(),
        ]);
    }
}
