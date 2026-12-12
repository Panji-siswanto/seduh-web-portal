<?php

namespace App\Livewire\Admin;

use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\OptionType;
use App\Models\OptionValue;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\VariantOptionValue;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class OptionManager extends Component
{
    public string $newTypeName = '';

    public ?int $editingTypeId = null;

    public string $editingTypeName = '';

    /** @var array<int, string> */
    public array $newValueNames = [];

    public ?int $editingValueId = null;

    public string $editingValueName = '';

    public int $editingValueSortOrder = 0;

    public bool $showArchived = false;

    public bool $showArchiveModal = false;

    public ?int $archivingValueId = null;

    public string $archivingValueLabel = '';

    public string $archivingTypeName = '';

    /** @var array<int, array<string, mixed>> */
    public array $archiveImpacts = [];

    public ?string $archiveModalError = null;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    #[On('catalogue-updated')]
    public function refreshCatalogue(): void
    {
        // Triggers live re-render when sibling tabs mutate products or variants.
    }

    public function createType(): void
    {
        $this->newTypeName = trim($this->newTypeName);

        $validated = $this->validate([
            'newTypeName' => ['required', 'string', 'max:50', Rule::unique('option_types', 'name')],
        ]);

        $type = OptionType::create(['name' => $validated['newTypeName']]);

        $this->newTypeName = '';
        $this->errorMessage = null;
        $this->statusMessage = "Option type \"{$type->name}\" created.";
        $this->dispatch('catalogue-updated');
    }

    public function startEditType(int $typeId): void
    {
        $type = OptionType::findOrFail($typeId);

        $this->resetValidation();
        $this->editingTypeId = $type->id;
        $this->editingTypeName = $type->name;
    }

    public function cancelEditType(): void
    {
        $this->editingTypeId = null;
        $this->editingTypeName = '';
        $this->resetValidation();
    }

    public function saveType(): void
    {
        if (! $this->editingTypeId) {
            return;
        }

        $this->editingTypeName = trim($this->editingTypeName);

        $validated = $this->validate([
            'editingTypeName' => ['required', 'string', 'max:50', Rule::unique('option_types', 'name')->ignore($this->editingTypeId)],
        ]);

        $type = OptionType::findOrFail($this->editingTypeId);
        $type->update(['name' => $validated['editingTypeName']]);

        $this->editingTypeId = null;
        $this->editingTypeName = '';
        $this->errorMessage = null;
        $this->statusMessage = "Option type renamed to \"{$type->name}\".";
        $this->dispatch('catalogue-updated');
    }

    public function deleteType(int $typeId): void
    {
        $type = OptionType::findOrFail($typeId);
        $allValues = $type->optionValues()->withTrashed()->get();
        $valueIds = $allValues->pluck('id');

        if ($valueIds->isNotEmpty() && VariantOptionValue::whereIn('option_value_id', $valueIds)->exists()) {
            $this->statusMessage = null;
            $this->errorMessage = "Cannot delete option type \"{$type->name}\" because one or more of its values are linked to existing or archived variants.";

            return;
        }

        $name = $type->name;

        DB::transaction(function () use ($type, $allValues): void {
            foreach ($allValues as $val) {
                $val->forceDelete();
            }
            $type->delete();
        });

        $this->errorMessage = null;
        $this->statusMessage = "Option type \"{$name}\" deleted.";
        $this->dispatch('catalogue-updated');
    }

    public function addValue(int $typeId): void
    {
        $type = OptionType::findOrFail($typeId);
        $rawValue = trim((string) ($this->newValueNames[$typeId] ?? ''));
        $this->newValueNames[$typeId] = $rawValue;

        $archivedDuplicate = OptionValue::onlyTrashed()
            ->where('option_type_id', $typeId)
            ->where('value', $rawValue)
            ->first();

        if ($archivedDuplicate) {
            $this->addError(
                "newValueNames.{$typeId}",
                "Value \"{$rawValue}\" is currently archived under {$type->name}. Toggle \"Show Archived\" to restore it."
            );

            return;
        }

        $this->validate([
            "newValueNames.{$typeId}" => [
                'required',
                'string',
                'max:50',
                Rule::unique('option_values', 'value')->where('option_type_id', $typeId),
            ],
        ], [
            "newValueNames.{$typeId}.required" => 'Please enter an option value name.',
            "newValueNames.{$typeId}.unique" => "Value \"{$rawValue}\" already exists under {$type->name}.",
        ]);

        $nextOrder = ((int) OptionValue::withTrashed()->where('option_type_id', $typeId)->max('sort_order')) + 1;

        OptionValue::create([
            'option_type_id' => $typeId,
            'value' => $rawValue,
            'sort_order' => $nextOrder,
        ]);

        $this->newValueNames[$typeId] = '';
        $this->errorMessage = null;
        $this->statusMessage = "Added \"{$rawValue}\" to {$type->name}.";
        $this->dispatch('catalogue-updated');
    }

    public function startEditValue(int $valueId): void
    {
        $value = OptionValue::findOrFail($valueId);

        $this->resetValidation();
        $this->editingValueId = $value->id;
        $this->editingValueName = $value->value;
        $this->editingValueSortOrder = $value->sort_order;
    }

    public function cancelEditValue(): void
    {
        $this->editingValueId = null;
        $this->editingValueName = '';
        $this->editingValueSortOrder = 0;
        $this->resetValidation();
    }

    public function saveValue(): void
    {
        if (! $this->editingValueId) {
            return;
        }

        $value = OptionValue::findOrFail($this->editingValueId);
        $this->editingValueName = trim($this->editingValueName);

        $validated = $this->validate([
            'editingValueName' => [
                'required',
                'string',
                'max:50',
                Rule::unique('option_values', 'value')
                    ->where('option_type_id', $value->option_type_id)
                    ->ignore($value->id),
            ],
            'editingValueSortOrder' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);

        $value->update([
            'value' => $validated['editingValueName'],
            'sort_order' => $validated['editingValueSortOrder'],
        ]);

        $this->editingValueId = null;
        $this->editingValueName = '';
        $this->editingValueSortOrder = 0;
        $this->errorMessage = null;
        $this->statusMessage = "Option value updated to \"{$value->value}\" (Display Order #{$value->sort_order}).";
        $this->dispatch('catalogue-updated');
    }

    /**
     * Permanently deletes an unused option value; linked values must be archived via the confirmation modal.
     */
    public function deleteValue(int $valueId): void
    {
        $value = OptionValue::findOrFail($valueId);

        if (VariantOptionValue::where('option_value_id', $value->id)->exists()) {
            $this->statusMessage = null;
            $this->errorMessage = "Cannot delete option value \"{$value->value}\" because it is linked to existing variants. Use Archive instead.";

            return;
        }

        $label = $value->value;
        $value->forceDelete();

        $this->errorMessage = null;
        $this->statusMessage = "Unused option value \"{$label}\" permanently deleted.";
        $this->dispatch('catalogue-updated');
    }

    public function openArchiveValueModal(int $valueId): void
    {
        $value = OptionValue::with('optionType')->findOrFail($valueId);

        $affectedVariants = ProductVariant::query()
            ->whereHas('optionValues', fn ($q) => $q->withTrashed()->where('option_values.id', $value->id))
            ->with([
                'product',
                'optionValues',
                'inventory',
                'stockSource.product',
                'stockSource.optionValues',
                'stockSource.inventory',
                'dependentVariants.product',
                'dependentVariants.optionValues',
            ])
            ->orderBy('id')
            ->get();

        $affectedIds = $affectedVariants->pluck('id')->all();

        $impacts = [];

        foreach ($affectedVariants as $variant) {
            $survivingDependents = $variant->dependentVariants
                ->reject(fn (ProductVariant $dep) => in_array($dep->id, $affectedIds, true))
                ->values();

            $isPoolOwner = ! $variant->isSharedStock() && $survivingDependents->isNotEmpty();

            if ($variant->isSharedStock()) {
                $note = 'Uses shared stock pool — remaining options keep the full pool intact.';
            } elseif ($isPoolOwner) {
                $replacement = $this->findAutomaticPoolReplacement($variant, $affectedIds, $survivingDependents);
                $note = $replacement
                    ? 'Shared stock pool will stay synced automatically via '.$replacement->product?->name.' ('.$replacement->label.').'
                    : 'Shared stock pool owner — no surviving sibling found.';
            } else {
                $avail = $variant->inventory?->available ?? 0;
                $note = "Independent stock ({$avail} available) stays preserved on this variant until restored.";
            }

            $impacts[] = [
                'variant_id' => $variant->id,
                'product_name' => $variant->product?->name ?? 'Archived Product',
                'variant_label' => $variant->label,
                'sku' => $variant->sku,
                'note' => $note,
            ];
        }

        $this->archivingValueId = $value->id;
        $this->archivingValueLabel = $value->value;
        $this->archivingTypeName = $value->optionType?->name ?? 'Option';
        $this->archiveImpacts = $impacts;
        $this->archiveModalError = null;
        $this->errorMessage = null;
        $this->statusMessage = null;
        $this->showArchiveModal = true;
    }

    public function closeArchiveModal(): void
    {
        $this->showArchiveModal = false;
        $this->archivingValueId = null;
        $this->archivingValueLabel = '';
        $this->archivingTypeName = '';
        $this->archiveImpacts = [];
        $this->archiveModalError = null;
    }

    public function confirmArchiveValue(): void
    {
        if (! $this->archivingValueId) {
            return;
        }

        $userId = Auth::id();
        $guardError = null;
        $archivedVariantCount = 0;
        $valueLabel = '';

        DB::transaction(function () use ($userId, &$guardError, &$archivedVariantCount, &$valueLabel): void {
            $value = OptionValue::with('optionType')->findOrFail($this->archivingValueId);
            $valueLabel = $value->value;

            $affectedVariants = ProductVariant::query()
                ->whereHas('optionValues', fn ($q) => $q->withTrashed()->where('option_values.id', $value->id))
                ->with(['product', 'optionValues', 'inventory', 'dependentVariants'])
                ->orderBy('id')
                ->get();

            $affectedIds = $affectedVariants->pluck('id')->all();

            foreach ($affectedVariants as $variant) {
                $survivingDependents = $variant->dependentVariants
                    ->reject(fn (ProductVariant $dep) => in_array($dep->id, $affectedIds, true))
                    ->values();

                $isPoolOwner = ! $variant->isSharedStock() && $survivingDependents->isNotEmpty();

                if ($isPoolOwner) {
                    $sourceInv = Inventory::where('product_variant_id', $variant->id)
                        ->lockForUpdate()
                        ->first();

                    if ($sourceInv && $sourceInv->quantity_reserved > 0) {
                        $guardError = "Cannot archive \"{$value->value}\" while {$sourceInv->quantity_reserved} unit(s) are reserved by pending orders.";

                        return;
                    }

                    $replacement = $this->findAutomaticPoolReplacement($variant, $affectedIds, $survivingDependents);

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
                                'reason' => "Archived option \"{$value->value}\" — shared pool moved to {$replacement->sku}",
                            ]);

                            StockMovement::create([
                                'product_variant_id' => $replacement->id,
                                'type' => StockMovementType::AdjustmentIn,
                                'quantity_change' => $available,
                                'performed_by' => $userId,
                                'reason' => "Archived option \"{$value->value}\" — inherited shared pool from {$variant->sku}",
                            ]);
                        }
                    }
                }

                $variant->update(['is_active' => false]);
                $variant->delete();
                $archivedVariantCount++;
            }

            $value->delete();
        });

        if ($guardError !== null) {
            $this->archiveModalError = $guardError;

            return;
        }

        Cache::forget('seduh.catalogue.cart_membership');
        $this->dispatch('catalogue-updated');
        $this->closeArchiveModal();

        $this->errorMessage = null;
        $this->statusMessage = $archivedVariantCount > 0
            ? "Archived \"{$valueLabel}\" and {$archivedVariantCount} linked ".($archivedVariantCount === 1 ? 'variant' : 'variants').'. Toggle Show Archived anytime to restore.'
            : "Archived \"{$valueLabel}\".";
    }

    public function restoreValue(int $valueId): void
    {
        $userId = Auth::id();
        $valueLabel = '';
        $restoredVariants = 0;

        DB::transaction(function () use ($valueId, $userId, &$valueLabel, &$restoredVariants): void {
            $value = OptionValue::onlyTrashed()->findOrFail($valueId);
            $valueLabel = $value->value;
            $value->restore();

            $archivedVariants = ProductVariant::onlyTrashed()
                ->whereHas('optionValues', fn ($q) => $q->withTrashed()->where('option_values.id', $value->id))
                ->with(['product', 'optionValues', 'inventory'])
                ->orderBy('id')
                ->get();

            foreach ($archivedVariants as $variant) {
                if (! $variant->product || $variant->product->trashed()) {
                    continue;
                }

                $hasArchivedOption = $variant->optionValues->contains(fn (OptionValue $ov) => $ov->trashed());
                if ($hasArchivedOption) {
                    continue;
                }

                // Keep shared-stock references pointing to an active root pool with zero 2-level chains.
                if ($variant->isSharedStock()) {
                    $source = ProductVariant::withTrashed()->find($variant->stock_source_variant_id);

                    if ($source && $source->stock_source_variant_id !== null) {
                        $variant->stock_source_variant_id = $source->stock_source_variant_id;
                        $source = ProductVariant::withTrashed()->find($variant->stock_source_variant_id);
                    }

                    // If the root pool owner is still archived and this restored variant is a 1x base SKU,
                    // promote this variant to active pool owner so Inventory Monitor always shows the live pool.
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
                                    'reason' => "Restored option \"{$value->value}\" — shared pool resumed on {$variant->sku}",
                                ]);

                                StockMovement::create([
                                    'product_variant_id' => $variant->id,
                                    'type' => StockMovementType::AdjustmentIn,
                                    'quantity_change' => $available,
                                    'performed_by' => $userId,
                                    'reason' => "Restored option \"{$value->value}\" — shared pool resumed from {$source->sku}",
                                ]);
                            }
                        }
                    }
                }

                $variant->restore();
                $variant->is_active = true;
                $variant->save();
                $restoredVariants++;
            }
        });

        Cache::forget('seduh.catalogue.cart_membership');
        $this->dispatch('catalogue-updated');
        $this->errorMessage = null;
        $this->statusMessage = $restoredVariants > 0
            ? "Restored \"{$valueLabel}\" and {$restoredVariants} linked ".($restoredVariants === 1 ? 'variant' : 'variants').' back to the storefront.'
            : "Restored option value \"{$valueLabel}\".";
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ProductVariant>  $survivingDependents
     */
    private function findAutomaticPoolReplacement(ProductVariant $poolOwner, array $affectedIds, $survivingDependents): ?ProductVariant
    {
        $sameProductSibling = ProductVariant::query()
            ->where('product_id', $poolOwner->product_id)
            ->whereNotIn('id', $affectedIds)
            ->where('stock_multiplier', 1)
            ->with(['product', 'optionValues'])
            ->orderBy('id')
            ->first();

        if ($sameProductSibling) {
            return $sameProductSibling;
        }

        return $survivingDependents->loadMissing(['product', 'optionValues'])->firstWhere('stock_multiplier', 1);
    }

    public function render()
    {
        $optionTypes = OptionType::query()
            ->with([
                'optionValues' => function ($query) {
                    $query->when($this->showArchived, fn ($q) => $q->withTrashed())
                        ->with(['productVariants.product', 'productVariants.optionValues'])
                        ->withCount('productVariants')
                        ->withCount(['productVariants as all_variants_count' => fn ($q) => $q->withTrashed()])
                        ->orderBy('sort_order')
                        ->orderBy('value');
                },
            ])
            ->orderBy('name')
            ->get();

        $archivedValuesCount = OptionValue::onlyTrashed()->count();

        return view('livewire.admin.option-manager', [
            'optionTypes' => $optionTypes,
            'archivedValuesCount' => $archivedValuesCount,
        ]);
    }
}