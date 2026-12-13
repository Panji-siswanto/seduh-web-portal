<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    /** @use HasFactory<\Database\Factories\ReviewFactory> */
    use HasFactory;
    use HasLocalizedAttributes;

    protected $fillable = [
        'order_item_id',
        'product_id',
        'reviewer_name',
        'reviewer_role',
        'reviewer_role_id',
        'rating',
        'comment',
        'comment_id',
        'is_published',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function getIsVerifiedPurchaseAttribute(): bool
    {
        return $this->order_item_id !== null;
    }

    public function getDisplayAuthorAttribute(): string
    {
        if ($this->is_verified_purchase) {
            return $this->orderItem?->order?->user?->name ?? 'Verified Customer';
        }

        return $this->reviewer_name ?: 'Booth Customer';
    }

    public function getDisplaySubtitleAttribute(): string
    {
        if ($this->is_verified_purchase) {
            return $this->orderItem?->variant_label ?: __('seduh.home.verified_purchase');
        }

        return $this->localized('reviewer_role') ?: __('seduh.product.booth_testimonial');
    }

    public function getDisplayProductNameAttribute(): string
    {
        return $this->orderItem?->product_name
            ?? $this->product?->localized('name')
            ?? 'Seduh';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->published()->where('is_featured', true);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->whereNotNull('order_item_id');
    }

    public function scopeManual(Builder $query): Builder
    {
        return $query->whereNull('order_item_id');
    }
}