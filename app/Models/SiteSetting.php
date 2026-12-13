<?php

namespace App\Models;

use App\Enums\SettingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteSetting extends Model
{
    private const REQUEST_CACHE_ATTRIBUTE = 'seduh.site_settings_map';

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

    protected static function booted(): void
    {
        static::saved(fn () => static::flushRequestCache());
        static::deleted(fn () => static::flushRequestCache());
    }

    public static function flushRequestCache(): void
    {
        if (app()->bound('request')) {
            request()->attributes->remove(self::REQUEST_CACHE_ATTRIBUTE);
        }
    }

    protected static function findCached(string $key): ?self
    {
        if (! app()->bound('request')) {
            return static::find($key);
        }

        $attributes = request()->attributes;
        $map = $attributes->get(self::REQUEST_CACHE_ATTRIBUTE);

        if (! $map instanceof \Illuminate\Support\Collection) {
            $map = static::query()->get()->keyBy('key');
            $attributes->set(self::REQUEST_CACHE_ATTRIBUTE, $map);
        }

        return $map->get($key);
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::findCached($key);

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
        $setting = static::findCached($key);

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
