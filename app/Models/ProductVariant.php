<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    /** @use HasFactory<\Database\Factories\ProductVariantFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_id',
        'stock_source_variant_id',
        'stock_multiplier',
        'sku',
        'price',
        'weight_grams',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'stock_multiplier' => 'integer',
            'price' => 'integer',
            'weight_grams' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function stockSource(): BelongsTo
    {
        return $this->belongsTo(self::class, 'stock_source_variant_id')->withTrashed();
    }

    public function dependentVariants(): HasMany
    {
        return $this->hasMany(self::class, 'stock_source_variant_id');
    }

    public function optionValues(): BelongsToMany
    {
        return $this->belongsToMany(OptionValue::class, 'variant_option_values')
            ->using(VariantOptionValue::class)
            ->withTrashed();
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(Inventory::class);
    }

    public function restockItems(): HasMany
    {
        return $this->hasMany(RestockItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Customer-facing sellable guard: both variant and parent product must be active and not archived.
     */
    public function scopeSellable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereHas('product', fn (Builder $q) => $q->where('is_active', true));
    }

    /**
     * Scope to stock-pool owner variants that hold their own independent inventory.
     */
    public function scopeIndependentStock(Builder $query): Builder
    {
        return $query->whereNull('stock_source_variant_id');
    }

    public function isSharedStock(): bool
    {
        return $this->stock_source_variant_id !== null;
    }

    public function effectiveStockVariantId(): int
    {
        return (int) ($this->stock_source_variant_id ?? $this->id);
    }

    public function effectiveMultiplier(): int
    {
        return max(1, (int) ($this->stock_multiplier ?? 1));
    }

    public function effectiveInventory(): ?Inventory
    {
        if ($this->isSharedStock()) {
            $source = $this->relationLoaded('stockSource')
                ? $this->stockSource
                : $this->stockSource()->with('inventory')->first();

            return $source?->inventory;
        }

        return $this->inventory;
    }

    public function getAvailableStockAttribute(): int
    {
        $poolAvailable = $this->effectiveInventory()?->available ?? 0;

        return intdiv(max(0, $poolAvailable), $this->effectiveMultiplier());
    }

    public function getLabelAttribute(): string
    {
        return $this->optionValues->pluck('value')->implode(' / ') ?: $this->sku;
    }
}