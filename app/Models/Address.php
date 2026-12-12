<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    /** @use HasFactory<\Database\Factories\AddressFactory> */
    use HasFactory;
    protected $fillable = [
        'user_id',
        'city_id',
        'label',
        'recipient_name',
        'recipient_phone',
        'street_line',
        'district',
        'postal_code',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->street_line,
            $this->district ? "Kec. {$this->district}" : null,
            $this->city?->full_name,
            $this->city?->province?->name,
            $this->postal_code,
        ])->filter()->implode(', ');
    }
}