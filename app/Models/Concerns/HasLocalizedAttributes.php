<?php

namespace App\Models\Concerns;

trait HasLocalizedAttributes
{
    public function localized(string $attribute, ?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();

        if ($locale === 'id') {
            $localizedColumn = $attribute.'_id';
            $translated = $this->getAttribute($localizedColumn);
            if (is_string($translated) && trim($translated) !== '') {
                return $translated;
            }
        }

        $fallback = $this->getAttribute($attribute);

        return $fallback !== null ? (string) $fallback : null;
    }
}
