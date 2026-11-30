<?php

namespace App\Modules\Core\Support;

/**
 * Content models keep their Arabic and English text in one JSON column. Arabic
 * is required and English is optional, so a missing English value shows the
 * Arabic one instead of an empty screen.
 */
trait HasTranslations
{
    public function getTranslation(string $attribute, ?string $locale = null): ?string
    {
        $values = $this->getAttribute($attribute);

        if (is_string($values)) {
            $values = json_decode($values, true) ?: [];
        }

        if (! is_array($values)) {
            return null;
        }

        $locale ??= app()->getLocale();

        $value = $values[$locale] ?? null;

        if (blank($value)) {
            $value = $values[config('core.fallback_locale')] ?? null;
        }

        return $value === null ? null : (string) $value;
    }
}
