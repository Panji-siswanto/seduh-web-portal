<?php

namespace App\Models;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'user_id',
        'fulfillment_method',
        'pickup_point_id',
        'pickup_scheduled_at',
        'status',
        'subtotal',
        'discount_total',
        'grand_total',
        'customer_note',
        'placed_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'fulfillment_method' => FulfillmentMethod::class,
            'status' => OrderStatus::class,
            'pickup_scheduled_at' => 'datetime',
            'subtotal' => 'integer',
            'discount_total' => 'integer',
            'grand_total' => 'integer',
            'placed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pickupPoint(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function orderVouchers(): HasMany
    {
        return $this->hasMany(OrderVoucher::class);
    }

    public function vouchers(): BelongsToMany
    {
        return $this->belongsToMany(Voucher::class, 'order_vouchers')
            ->withPivot(['voucher_code', 'discount_amount', 'created_at']);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('id');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany('id');
    }

    public function isExpired(): bool
    {
        return $this->status === OrderStatus::PendingPayment
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }
}