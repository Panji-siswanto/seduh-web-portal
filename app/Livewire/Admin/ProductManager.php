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
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\TranslationHelperService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ProductManager extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public string $statusFilter = 'active';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public bool $showFormModal = false;

    public ?int $editingId = null;

    public string $category_id = '';

    public string $name = '';

    public string $name_id = '';

    public string $slug = '';

    public string $short_description = '';

    public string $short_description_id = '';

    public string $description = '';

    public string $description_id = '';

    public bool $is_featured = false;

    public bool $is_active = true;

    // Optional quick-assign variants right when creating a product
    public bool $createInitialVariants = false;

    public int $initial_price = 20000;

    public int $initial_weight_grams = 350;

    public int $initial_stock = 20;

    public int $initial_low_stock_threshold = 10;

    public string $initial_stock_mode = 'shared_new';

    public string $initial_stock_source_variant_id = '';

    public int $initial_stock_multiplier = 1;

    /** @var array<int, string> */
    public array $initialSelectedOptionIds = [];

    // Per-variant price editing inside Edit Product modal
    public ?int $bulkEditPrice = null;

    /** @var array<int, int|string> */
    public array $editingVariantPrices = [];

    /** @var array<int, array{id: int, sku: string, label: string}> */
    public array $editingVariantMeta = [];

    public int $editingPendingOrdersCount = 0;

    // In-place Product Variants & Assign modal (no unexpected tab redirect)
    public bool $showVariantsModal = false;

    public ?int $managingVariantsProductId = null;

    public int $modal_assign_price = 20000;

    public int $modal_assign_weight_grams = 350;

    public int $modal_assign_initial_stock = 20;

    public int $modal_assign_low_stock_threshold = 10;

    public string $modal_assign_stock_mode = 'shared_new';

    public string $modal_assign_stock_source_variant_id = '';

    public int $modal_assign_stock_multiplier = 1;

    /** @var array<int, string> */
    public array $modalSelectedOptionIds = [];

    public ?string $variantsModalError = null;

    // Archive confirmation modal
    public bool $showArchiveModal = false;

    public ?int $archivingProductId = null;

    public string $archivingProductName = '';

    public int $archivingVariantCount = 0;

    public bool $showImagesModal = false;

    public ?int $managingImagesProductId = null;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $newImage = null;

    public string $newImageAlt = '';

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public ?string $translationNotice = null;

    #[On('catalogue-updated')]
    public function refreshCatalogue(): void
    {
        // Triggers live re-render when sibling tabs mutate categories, variants, or options.
    }

    public function sortBy(string $field): void
    {
        $allowed = ['name', 'category', 'price', 'variants_count', 'is_active', 'is_featured'];
        if (! in_array($field, $allowed, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = in_array($field, ['price', 'variants_count', 'is_active', 'is_featured'], true) ? 'desc' : 'asc';
        }

        $this->resetPage('productsPage');
    }

    public function updatedSearch(): void
    {
        $this->resetPage('productsPage');
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage('productsPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('productsPage');
    }

    public function updatedName(string $value): void
    {
        if (! $this->editingId) {
            $this->slug = Str::slug($value);
        }
    }

    public function updatedCategoryId(): void
    {
        if (count($this->initialSelectedOptionIds) === 0) {
            return;
        }

        $category = $this->category_id !== '' ? Category::find((int) $this->category_id) : null;
        $allowedIds = $this->filterOptionTypesForCategory(
            OptionType::with(['optionValues' => fn ($q) => $q->orderBy('sort_order')->orderBy('value')])->get(),
            $category
        )->flatMap(fn (OptionType $t) => $t->optionValues->pluck('id'))->all();

        $this->initialSelectedOptionIds = array_values(array_filter(
            $this->initialSelectedOptionIds,
            fn ($id) => in_array((int) $id, $allowedIds, true)
        ));
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $firstCategory = Category::orderBy('sort_order')->first();
        $this->category_id = $firstCategory ? (string) $firstCategory->id : '';
        $this->showFormModal = true;
    }

    public function openEditModal(int $productId): void
    {
        $product = Product::withTrashed()
            ->with(['variants' => fn ($q) => $q->with('optionValues')->orderBy('id')])
            ->findOrFail($productId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->editingId = $product->id;
        $this->category_id = (string) $product->category_id;
        $this->name = $product->name;
        $this->name_id = (string) ($product->name_id ?? '');
        $this->slug = $product->slug;
        $this->short_description = (string) ($product->short_description ?? '');
        $this->short_description_id = (string) ($product->short_description_id ?? '');
        $this->description = (string) ($product->description ?? '');
        $this->description_id = (string) ($product->description_id ?? '');
        $this->is_featured = $product->is_featured;
        $this->is_active = $product->is_active;
        $this->translationNotice = null;
        $this->createInitialVariants = false;

        $this->editingVariantPrices = [];
        $this->editingVariantMeta = [];
        foreach ($product->variants as $variant) {
            $this->editingVariantPrices[$variant->id] = $variant->price;
            $this->editingVariantMeta[] = [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'label' => $variant->label,
            ];
        }

        $this->bulkEditPrice = $product->variants->isNotEmpty()
            ? (int) $product->variants->first()->price
            : null;

        $variantIds = $product->variants->pluck('id')->all();
        $this->editingPendingOrdersCount = count($variantIds) > 0
            ? Order::where('status', OrderStatus::PendingPayment)
                ->whereHas('items', fn ($q) => $q->whereIn('product_variant_id', $variantIds))
                ->count()
            : 0;

        $this->showFormModal = true;
    }

    public function applyBulkVariantPrice(): void
    {
        if ($this->bulkEditPrice === null || $this->bulkEditPrice < 0) {
            $this->addError('bulkEditPrice', 'Please enter a valid price (0 or higher).');

            return;
        }

        $this->resetErrorBag('bulkEditPrice');
        foreach (array_keys($this->editingVariantPrices) as $variantId) {
            $this->editingVariantPrices[$variantId] = (int) $this->bulkEditPrice;
        }
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->resetValidation();
    }

    public function manageVariants(int $productId): void
    {
        $this->openVariantsModal($productId);
    }

    public function openVariantsModal(int $productId): void
    {
        $product = Product::withTrashed()->with(['variants'])->findOrFail($productId);

        $this->resetValidation();
        $this->variantsModalError = null;
        $this->managingVariantsProductId = $product->id;
        $this->modal_assign_price = $product->variants->isNotEmpty()
            ? (int) $product->variants->first()->price
            : 20000;
        $this->modal_assign_weight_grams = $product->variants->isNotEmpty()
            ? (int) $product->variants->first()->weight_grams
            : 350;
        $this->modal_assign_initial_stock = 20;
        $this->modal_assign_low_stock_threshold = 10;
        $this->modal_assign_stock_mode = 'shared_new';
        $this->modal_assign_stock_source_variant_id = '';
        $this->modal_assign_stock_multiplier = 1;
        $this->modalSelectedOptionIds = [];
        $this->showVariantsModal = true;
    }

    public function closeVariantsModal(): void
    {
        $this->showVariantsModal = false;
        $this->managingVariantsProductId = null;
        $this->modalSelectedOptionIds = [];
        $this->variantsModalError = null;
        $this->resetValidation();
    }

    public function assignVariantsFromModal(): void
    {
        if (! $this->managingVariantsProductId) {
            return;
        }

        $validated = $this->validate([
            'modal_assign_price' => ['required', 'integer', 'min:0'],
            'modal_assign_weight_grams' => ['required', 'integer', 'min:0'],
            'modal_assign_initial_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'modal_assign_low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'modal_assign_stock_mode' => ['required', Rule::in(['shared_new', 'independent', 'existing_pool'])],
            'modal_assign_stock_source_variant_id' => [
                Rule::requiredIf($this->modal_assign_stock_mode === 'existing_pool'),
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')->whereNull('stock_source_variant_id'),
            ],
            'modal_assign_stock_multiplier' => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'modal_assign_stock_source_variant_id.required' => 'Please select an existing stock pool to share from.',
            'modal_assign_stock_source_variant_id.exists' => 'Selected stock source must be an independent stock pool.',
        ]);

        $product = Product::with('category')->findOrFail($this->managingVariantsProductId);

        $allowedIds = $this->filterOptionTypesForCategory(
            OptionType::with(['optionValues' => fn ($q) => $q->orderBy('sort_order')->orderBy('value')])->orderBy('name')->get(),
            $product->category
        )->flatMap(fn (OptionType $t) => $t->optionValues->pluck('id'))->all();

        $selectedIds = collect($this->modalSelectedOptionIds)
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
            ->map(fn (ProductVariant $v): string => $v->optionValues->pluck('id')->sort()->values()->implode('-'))
            ->all();

        $created = 0;
        $skipped = 0;
        $userId = Auth::id();

        DB::transaction(function () use ($product, $validated, $combinations, $existingSignatures, $userId, &$created, &$skipped): void {
            $poolOwnerId = match ($validated['modal_assign_stock_mode']) {
                'existing_pool' => (int) $validated['modal_assign_stock_source_variant_id'],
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
                $isOwnPool = $validated['modal_assign_stock_mode'] === 'independent'
                    || ($validated['modal_assign_stock_mode'] === 'shared_new' && $poolOwnerId === null);

                $sourceId = match ($validated['modal_assign_stock_mode']) {
                    'existing_pool' => $poolOwnerId,
                    'shared_new' => $poolOwnerId,
                    default => null,
                };

                $multiplier = $validated['modal_assign_stock_mode'] === 'existing_pool'
                    ? max(1, (int) $validated['modal_assign_stock_multiplier'])
                    : 1;

                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'stock_source_variant_id' => $sourceId,
                    'stock_multiplier' => $multiplier,
                    'sku' => $sku,
                    'price' => (int) $validated['modal_assign_price'],
                    'weight_grams' => (int) $validated['modal_assign_weight_grams'],
                    'is_active' => true,
                ]);

                if (count($optionIds) > 0) {
                    $variant->optionValues()->sync($optionIds);
                }

                $onHand = $isOwnPool ? (int) $validated['modal_assign_initial_stock'] : 0;

                Inventory::create([
                    'product_variant_id' => $variant->id,
                    'quantity_on_hand' => $onHand,
                    'quantity_reserved' => 0,
                    'low_stock_threshold' => (int) $validated['modal_assign_low_stock_threshold'],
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

                if ($validated['modal_assign_stock_mode'] === 'shared_new' && $poolOwnerId === null) {
                    $poolOwnerId = $variant->id;
                }

                $existingSignatures[] = $signature;
                $created++;
            }
        });

        Cache::forget('seduh.catalogue.cart_membership');
        $this->dispatch('catalogue-updated');

        if ($created === 0) {
            $this->variantsModalError = "All selected variant combinations already exist on \"{$product->name}\" (including archived variants).";

            return;
        }

        $skippedNote = $skipped > 0 ? " ({$skipped} existing skipped)" : '';
        $this->closeVariantsModal();
        $this->errorMessage = null;
        $this->statusMessage = "Assigned {$created} ".($created === 1 ? 'variant' : 'variants')." to \"{$product->name}\"{$skippedNote} — now ready on Shop & Catalogue.";
    }

    public function autoFillIndonesian(TranslationHelperService $translator): void
    {
        $this->translationNotice = null;

        $result = $translator->translateFields([
            'name_id' => $this->name,
            'short_description_id' => $this->short_description,
            'description_id' => $this->description,
        ]);

        if ($result['filled'] === 0 && $result['failed'] === 0) {
            $this->translationNotice = 'Enter English Product Name or Description first before clicking Auto-fill ID.';

            return;
        }

        foreach ($result['translated'] as $field => $value) {
            $this->{$field} = $value;
        }

        $this->translationNotice = $result['failed'] > 0
            ? ($result['filled'] > 0
                ? 'Partially filled Indonesian fields. Review brand nouns and click Save.'
                : 'Translation helper is unreachable/offline. Enter Indonesian fields manually and click Save.')
            : 'Pre-filled Indonesian product fields (unsaved). Review brand names (e.g., Seduh, Robusta) and click Save.';
    }

    public function save(): void
    {
        $this->slug = Str::slug($this->slug !== '' ? $this->slug : $this->name);

        $rules = [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'name_id' => ['nullable', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', Rule::unique('products', 'slug')->ignore($this->editingId)],
            'short_description' => ['nullable', 'string', 'max:255'],
            'short_description_id' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'description_id' => ['nullable', 'string', 'max:5000'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
        ];

        if (! $this->editingId && $this->createInitialVariants) {
            $rules['initial_price'] = ['required', 'integer', 'min:0'];
            $rules['initial_weight_grams'] = ['required', 'integer', 'min:0'];
            $rules['initial_stock'] = ['required', 'integer', 'min:0', 'max:100000'];
            $rules['initial_low_stock_threshold'] = ['required', 'integer', 'min:0', 'max:100000'];
            $rules['initial_stock_mode'] = ['required', Rule::in(['shared_new', 'independent', 'existing_pool'])];
            $rules['initial_stock_source_variant_id'] = [
                Rule::requiredIf($this->initial_stock_mode === 'existing_pool'),
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')->whereNull('stock_source_variant_id'),
            ];
            $rules['initial_stock_multiplier'] = ['required', 'integer', 'min:1', 'max:20'];
        }

        if ($this->editingId && count($this->editingVariantPrices) > 0) {
            $rules['editingVariantPrices.*'] = ['required', 'integer', 'min:0'];
        }

        $validated = $this->validate($rules, [
            'initial_stock_source_variant_id.required' => 'Please select an existing stock pool to share from.',
            'initial_stock_source_variant_id.exists' => 'Selected stock source must be an independent stock pool.',
            'editingVariantPrices.*.required' => 'Variant price is required.',
            'editingVariantPrices.*.integer' => 'Variant price must be a whole number (IDR).',
            'editingVariantPrices.*.min' => 'Variant price cannot be negative.',
        ]);

        $productData = [
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'name_id' => trim((string) ($validated['name_id'] ?? '')) !== '' ? trim((string) $validated['name_id']) : null,
            'slug' => $validated['slug'],
            'short_description' => $validated['short_description'],
            'short_description_id' => trim((string) ($validated['short_description_id'] ?? '')) !== '' ? trim((string) $validated['short_description_id']) : null,
            'description' => $validated['description'],
            'description_id' => trim((string) ($validated['description_id'] ?? '')) !== '' ? trim((string) $validated['description_id']) : null,
            'is_featured' => $validated['is_featured'],
            'is_active' => $validated['is_active'],
        ];

        if ($this->editingId) {
            $priceUpdates = 0;

            $product = DB::transaction(function () use ($productData, &$priceUpdates): Product {
                $product = Product::withTrashed()->findOrFail($this->editingId);
                $product->update($productData);

                if (count($this->editingVariantPrices) > 0) {
                    $variants = ProductVariant::where('product_id', $product->id)
                        ->whereIn('id', array_keys($this->editingVariantPrices))
                        ->get();

                    foreach ($variants as $variant) {
                        $newPrice = (int) $this->editingVariantPrices[$variant->id];
                        if ($variant->price !== $newPrice) {
                            $variant->update(['price' => $newPrice]);
                            $priceUpdates++;
                        }
                    }
                }

                return $product;
            });

            $this->statusMessage = $priceUpdates > 0
                ? "Product \"{$product->name}\" updated ({$priceUpdates} variant ".($priceUpdates === 1 ? 'price' : 'prices').' updated for new orders; existing & pending orders keep their locked checkout total).'
                : "Product \"{$product->name}\" updated.";
        } else {
            $createdVariantsCount = 0;

            $product = DB::transaction(function () use ($productData, &$createdVariantsCount): Product {
                $productData['created_by'] = Auth::id();
                $product = Product::create($productData);

                if ($this->createInitialVariants) {
                    $createdVariantsCount = $this->generateInitialVariants($product);
                }

                return $product;
            });

            $this->statusMessage = $createdVariantsCount > 0
                ? "Product \"{$product->name}\" created with {$createdVariantsCount} ".($createdVariantsCount === 1 ? 'variant' : 'variants').' — now live on Shop & Catalogue.'
                : "Product \"{$product->name}\" created. Click \"0 · Assign\" to set a price & options so it appears on Shop.";
        }

        Cache::forget('seduh.catalogue.cart_membership');
        $this->dispatch('catalogue-updated');
        $this->errorMessage = null;
        $this->showFormModal = false;
        $this->resetForm();
    }

    public function toggleActive(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $product->update(['is_active' => ! $product->is_active]);

        Cache::forget('seduh.catalogue.cart_membership');
        $this->dispatch('catalogue-updated');
        $this->errorMessage = null;
        $this->statusMessage = "Product \"{$product->name}\" is now ".($product->is_active ? 'active' : 'hidden').'.';
    }

    public function toggleFeatured(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $product->update(['is_featured' => ! $product->is_featured]);

        $this->dispatch('catalogue-updated');
        $this->errorMessage = null;
        $this->statusMessage = "Product \"{$product->name}\" featured status updated.";
    }

    public function openArchiveModal(int $productId): void
    {
        $product = Product::withCount('variants')->findOrFail($productId);

        $this->archivingProductId = $product->id;
        $this->archivingProductName = $product->name;
        $this->archivingVariantCount = (int) $product->variants_count;
        $this->showArchiveModal = true;
        $this->errorMessage = null;
    }

    public function closeArchiveModal(): void
    {
        $this->showArchiveModal = false;
        $this->archivingProductId = null;
        $this->archivingProductName = '';
        $this->archivingVariantCount = 0;
    }

    public function confirmArchive(): void
    {
        if (! $this->archivingProductId) {
            return;
        }

        $productId = $this->archivingProductId;
        $this->closeArchiveModal();
        $this->archive($productId);
    }

    /**
     * Archive-only policy: soft-delete product and its active variants so historical orders and stock logs stay intact.
     */
    public function archive(int $productId): void
    {
        $product = Product::with(['variants.inventory'])->findOrFail($productId);

        $reservedUnits = (int) $product->variants->sum(fn (ProductVariant $v) => (int) ($v->inventory?->quantity_reserved ?? 0));
        if ($reservedUnits > 0) {
            $this->statusMessage = null;
            $this->errorMessage = "Cannot archive \"{$product->name}\" while {$reservedUnits} unit(s) are reserved by pending orders.";

            return;
        }

        $archivedVariantCount = 0;

        DB::transaction(function () use ($product, &$archivedVariantCount): void {
            foreach ($product->variants as $variant) {
                $variant->update(['is_active' => false]);
                $variant->delete();
                $archivedVariantCount++;
            }

            $product->update(['is_active' => false]);
            $product->delete();
        });

        Cache::forget('seduh.catalogue.cart_membership');
        $this->dispatch('catalogue-updated');
        $this->errorMessage = null;
        $this->statusMessage = $archivedVariantCount > 0
            ? "Product \"{$product->name}\" and {$archivedVariantCount} ".($archivedVariantCount === 1 ? 'variant' : 'variants').' archived. Switch filter to Archived Only to restore.'
            : "Product \"{$product->name}\" archived. Past order history remains preserved.";
    }

    public function restore(int $productId): void
    {
        $product = Product::onlyTrashed()->findOrFail($productId);
        $restoredVariants = 0;

        DB::transaction(function () use ($product, &$restoredVariants): void {
            $product->restore();
            $product->update(['is_active' => true]);

            $archivedVariants = ProductVariant::onlyTrashed()
                ->where('product_id', $product->id)
                ->with(['optionValues'])
                ->orderBy('id')
                ->get();

            foreach ($archivedVariants as $variant) {
                $hasArchivedOption = $variant->optionValues->contains(fn (OptionValue $ov) => $ov->trashed());
                if ($hasArchivedOption) {
                    continue;
                }

                if ($variant->isSharedStock()) {
                    $source = ProductVariant::withTrashed()->find($variant->stock_source_variant_id);
                    if ($source && $source->stock_source_variant_id !== null) {
                        $variant->stock_source_variant_id = $source->stock_source_variant_id;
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
            ? "Product \"{$product->name}\" and {$restoredVariants} ".($restoredVariants === 1 ? 'variant' : 'variants').' restored and set active.'
            : "Product \"{$product->name}\" restored and set active.";
    }

    public function openImagesModal(int $productId): void
    {
        Product::withTrashed()->findOrFail($productId);

        $this->resetValidation();
        $this->managingImagesProductId = $productId;
        $this->newImage = null;
        $this->newImageAlt = '';
        $this->showImagesModal = true;
    }

    public function closeImagesModal(): void
    {
        $this->showImagesModal = false;
        $this->managingImagesProductId = null;
        $this->newImage = null;
        $this->newImageAlt = '';
        $this->resetValidation();
    }

    public function uploadImage(): void
    {
        if (! $this->managingImagesProductId) {
            return;
        }

        $product = Product::withTrashed()->findOrFail($this->managingImagesProductId);

        $this->validate([
            'newImage' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'newImageAlt' => ['nullable', 'string', 'max:150'],
        ]);

        $disk = $this->uploadDisk();
        $storedPath = $this->newImage->store('products', $disk);
        $hasPrimary = $product->images()->where('is_primary', true)->exists();
        $nextOrder = ((int) $product->images()->max('sort_order')) + 1;

        ProductImage::create([
            'product_id' => $product->id,
            'path' => $storedPath,
            'alt_text' => $this->newImageAlt !== '' ? $this->newImageAlt : $product->name,
            'sort_order' => $nextOrder,
            'is_primary' => ! $hasPrimary,
        ]);

        $this->newImage = null;
        $this->newImageAlt = '';
        $this->errorMessage = null;
        $this->statusMessage = "Uploaded new image for \"{$product->name}\".";
    }

    public function setPrimaryImage(int $imageId): void
    {
        $image = ProductImage::findOrFail($imageId);

        DB::transaction(function () use ($image) {
            ProductImage::where('product_id', $image->product_id)->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        $this->errorMessage = null;
        $this->statusMessage = 'Primary product image updated.';
    }

    public function deleteImage(int $imageId): void
    {
        $image = ProductImage::findOrFail($imageId);
        $productId = $image->product_id;
        $wasPrimary = $image->is_primary;

        if (! Str::startsWith($image->path, ['http://', 'https://', '/', 'seduh-assets/'])) {
            Storage::disk($this->uploadDisk())->delete($image->path);
        }

        $image->delete();

        if ($wasPrimary) {
            $nextImage = ProductImage::where('product_id', $productId)->orderBy('sort_order')->first();
            if ($nextImage) {
                $nextImage->update(['is_primary' => true]);
            }
        }

        $this->errorMessage = null;
        $this->statusMessage = 'Product image removed.';
    }

    private function generateInitialVariants(Product $product): int
    {
        $category = $product->category ?? Category::find($product->category_id);
        $allowedIds = $this->filterOptionTypesForCategory(
            OptionType::with(['optionValues' => fn ($q) => $q->orderBy('sort_order')->orderBy('value')])->orderBy('name')->get(),
            $category
        )->flatMap(fn (OptionType $t) => $t->optionValues->pluck('id'))->all();

        $selectedIds = collect($this->initialSelectedOptionIds)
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

        $poolOwnerId = $this->initial_stock_mode === 'existing_pool'
            ? (int) $this->initial_stock_source_variant_id
            : null;
        $userId = Auth::id();
        $created = 0;

        foreach ($combinations as $index => $combo) {
            $sku = $this->generateUniqueSku($product->slug, $combo);
            $isOwnPool = $this->initial_stock_mode === 'independent'
                || ($this->initial_stock_mode === 'shared_new' && $index === 0);

            $sourceId = match ($this->initial_stock_mode) {
                'existing_pool' => $poolOwnerId,
                'shared_new' => $index === 0 ? null : $poolOwnerId,
                default => null,
            };

            $multiplier = $this->initial_stock_mode === 'existing_pool'
                ? max(1, $this->initial_stock_multiplier)
                : 1;

            $variant = ProductVariant::create([
                'product_id' => $product->id,
                'stock_source_variant_id' => $sourceId,
                'stock_multiplier' => $multiplier,
                'sku' => $sku,
                'price' => $this->initial_price,
                'weight_grams' => $this->initial_weight_grams,
                'is_active' => $product->is_active,
            ]);

            if (count($combo) > 0) {
                $variant->optionValues()->sync(collect($combo)->pluck('id')->all());
            }

            $onHand = $isOwnPool ? $this->initial_stock : 0;

            Inventory::create([
                'product_variant_id' => $variant->id,
                'quantity_on_hand' => $onHand,
                'quantity_reserved' => 0,
                'low_stock_threshold' => $this->initial_low_stock_threshold,
            ]);

            if ($isOwnPool && $onHand > 0) {
                StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'type' => StockMovementType::AdjustmentIn,
                    'quantity_change' => $onHand,
                    'performed_by' => $userId,
                    'reason' => "Initial stock on product creation ({$product->name})",
                ]);
            }

            if ($this->initial_stock_mode === 'shared_new' && $index === 0) {
                $poolOwnerId = $variant->id;
            }

            $created++;
        }

        return $created;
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

    private function uploadDisk(): string
    {
        return config('filesystems.default') === 'local' ? 'public' : (string) config('filesystems.default');
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->category_id = '';
        $this->name = '';
        $this->name_id = '';
        $this->slug = '';
        $this->short_description = '';
        $this->short_description_id = '';
        $this->description = '';
        $this->description_id = '';
        $this->is_featured = false;
        $this->is_active = true;
        $this->translationNotice = null;
        $this->createInitialVariants = false;
        $this->initial_price = 20000;
        $this->initial_weight_grams = 350;
        $this->initial_stock = 20;
        $this->initial_low_stock_threshold = 10;
        $this->initial_stock_mode = 'shared_new';
        $this->initial_stock_source_variant_id = '';
        $this->initial_stock_multiplier = 1;
        $this->initialSelectedOptionIds = [];
        $this->bulkEditPrice = null;
        $this->editingVariantPrices = [];
        $this->editingVariantMeta = [];
        $this->editingPendingOrdersCount = 0;
    }

    /**
     * Filter Serving option values by category so Ready-to-Drink / Bundling products never show pouch box options and vice versa.
     *
     * @param  \Illuminate\Support\Collection<int, OptionType>  $optionTypes
     * @return \Illuminate\Support\Collection<int, OptionType>
     */
    private function filterOptionTypesForCategory($optionTypes, ?Category $category)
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

        return $optionTypes->map(function (OptionType $type) use ($isPouchCategory, $isDrinkCategory): OptionType {
            $typeName = strtolower($type->name);
            if (! Str::contains($typeName, ['serving', 'ice'])) {
                return $type;
            }

            $filtered = $type->optionValues->filter(function (OptionValue $val) use ($isPouchCategory, $isDrinkCategory): bool {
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

        $productsQuery = Product::query()
            ->when($this->statusFilter === 'archived', fn ($q) => $q->onlyTrashed())
            ->when($this->statusFilter === 'all', fn ($q) => $q->withTrashed())
            ->with(['category', 'primaryImage'])
            ->withMin('variants', 'price')
            ->withMax('variants', 'price')
            ->withCount([
                'images',
                'variants',
                'variants as active_variants_count' => fn ($q) => $q->where('is_active', true),
            ])
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category_id', (int) $this->categoryFilter))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('slug', 'like', $term));
            });

        match ($this->sortField) {
            'name' => $productsQuery->orderBy('name', $direction),
            'category' => $productsQuery->orderBy(
                Category::select('name')->whereColumn('categories.id', 'products.category_id')->limit(1),
                $direction
            ),
            'price' => $productsQuery->orderBy('variants_min_price', $direction),
            'variants_count' => $productsQuery->orderBy('variants_count', $direction),
            'is_active' => $productsQuery->orderBy('is_active', $direction),
            'is_featured' => $productsQuery->orderBy('is_featured', $direction),
            default => $productsQuery->orderBy('id', 'desc'),
        };

        $products = $productsQuery
            ->orderBy('id', 'desc')
            ->paginate(10, ['*'], 'productsPage');

        $managedProduct = $this->managingImagesProductId
            ? Product::withTrashed()->with('images')->find($this->managingImagesProductId)
            : null;

        $managedVariantsProduct = $this->managingVariantsProductId
            ? Product::withTrashed()
                ->with([
                    'category',
                    'variants' => fn ($q) => $q->with(['optionValues', 'inventory', 'stockSource.inventory'])->orderBy('id'),
                ])
                ->find($this->managingVariantsProductId)
            : null;

        $selectedCategory = $this->category_id !== '' ? Category::find((int) $this->category_id) : null;

        $allOptionTypes = OptionType::with([
            'optionValues' => fn ($q) => $q->orderBy('sort_order')->orderBy('value'),
        ])->orderBy('name')->get();

        $optionTypes = $this->filterOptionTypesForCategory($allOptionTypes->map(fn ($t) => clone $t), $selectedCategory);

        $modalOptionTypes = $managedVariantsProduct
            ? $this->filterOptionTypesForCategory($allOptionTypes->map(fn ($t) => clone $t), $managedVariantsProduct->category)
            : collect();

        $stockPoolSources = ProductVariant::independentStock()
            ->whereHas('product')
            ->with(['product', 'optionValues'])
            ->orderBy('sku')
            ->get();

        return view('livewire.admin.product-manager', [
            'products' => $products,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'managedProduct' => $managedProduct,
            'managedVariantsProduct' => $managedVariantsProduct,
            'optionTypes' => $optionTypes,
            'modalOptionTypes' => $modalOptionTypes,
            'stockPoolSources' => $stockPoolSources,
            'archivedProductsCount' => Product::onlyTrashed()->count(),
        ]);
    }
}

