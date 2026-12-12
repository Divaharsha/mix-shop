<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\App;

/**
 * Reusable trait for models storing translatable text as JSON
 * ({"en": "...", "ta": "..."}). Declare the columns in $translatable.
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        foreach ($this->translatable ?? [] as $attribute) {
            $this->mergeCasts([$attribute => 'array']);
        }
    }

    /** Store Tamil characters unescaped so LIKE searches work in both languages. */
    protected function asJson($value, $flags = 0)
    {
        return parent::asJson($value, $flags | JSON_UNESCAPED_UNICODE);
    }

    /** Get a translated value, falling back to English, then any value. */
    public function translate(string $attribute, ?string $locale = null): ?string
    {
        $values = $this->getAttribute($attribute);
        if (! is_array($values)) {
            return $values;
        }
        $locale ??= App::getLocale();

        return $values[$locale] ?? $values[config('app.fallback_locale', 'en')] ?? (reset($values) ?: null);
    }
}
