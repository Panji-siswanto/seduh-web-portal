<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class VariantOptionValue extends Pivot
{
    protected $table = 'variant_option_values';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'product_variant_id',
        'option_value_id',
    ];

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class)->withTrashed();
    }

    public function optionValue(): BelongsTo
    {
        return $this->belongsTo(OptionValue::class)->withTrashed();
    }
}