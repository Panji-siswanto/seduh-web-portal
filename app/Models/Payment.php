<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'midtrans_order_id',
        'snap_token',
        'snap_redirect_url',
        'transaction_id',
        'payment_type',
        'gross_amount',
        'transaction_status',
        'fraud_status',
        'paid_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'integer',
            'transaction_status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(PaymentNotification::class)->orderByDesc('received_at');
    }

    public function isUsableSnapToken(): bool
    {
        return $this->transaction_status === PaymentStatus::Pending
            && filled($this->snap_token)
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function isOngoing(): bool
    {
        return $this->isUsableSnapToken()
            && (filled($this->payment_type) || filled($this->transaction_id));
    }

    public function paymentTypeLabel(): string
    {
        return match ($this->payment_type) {
            'qris' => 'QRIS',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'bank_transfer' => 'Bank Transfer (VA)',
            'echannel' => 'Mandiri Bill',
            'cstore' => 'Convenience Store',
            'credit_card' => 'Credit / Debit Card',
            null, '' => 'Midtrans Snap',
            default => str_replace('_', ' ', ucwords($this->payment_type, '_')),
        };
    }
}
