<?php

namespace App\Models;

use App\Enums\SettingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'value_id',
        'type',
        'group',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => SettingType::class,
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::find($key);

        if (! $setting) {
            return $default;
        }

        return match ($setting->type) {
            SettingType::Boolean => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            SettingType::Integer => (int) $setting->value,
            SettingType::Json => json_decode((string) $setting->value, true),
            default => $setting->value,
        };
    }

    public static function getLocalizedValue(string $key, mixed $default = null, ?string $locale = null): mixed
    {
        $setting = static::find($key);

        if (! $setting) {
            return $default;
        }

        $locale = $locale ?? app()->getLocale();

        if ($setting->type === SettingType::Json) {
            if ($locale === 'id' && is_string($setting->value_id) && trim($setting->value_id) !== '') {
                $decodedId = json_decode($setting->value_id, true);
                if (is_array($decodedId) && count($decodedId) > 0) {
                    return $decodedId;
                }
            }

            return json_decode((string) $setting->value, true);
        }

        if (in_array($setting->type, [SettingType::String, SettingType::Text], true)) {
            if ($locale === 'id' && is_string($setting->value_id) && trim($setting->value_id) !== '') {
                return $setting->value_id;
            }

            return $setting->value;
        }

        return match ($setting->type) {
            SettingType::Boolean => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            SettingType::Integer => (int) $setting->value,
            default => $setting->value,
        };
    }
}
