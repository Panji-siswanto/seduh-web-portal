<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'province_id',
        'name',
        'type',
        'external_id',
    ];

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function getFullNameAttribute(): string
    {
        $prefix = $this->type === 'kota' ? 'Kota' : 'Kab.';

        return "{$prefix} {$this->name}";
    }
}