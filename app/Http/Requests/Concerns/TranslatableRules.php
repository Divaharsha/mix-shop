<?php

namespace App\Http\Requests\Concerns;

/**
 * Builds rules for {"en": ..., "ta": ...} fields. English is the fallback, so it is
 * the one that can be required; Tamil can be required too where it matters.
 */
trait TranslatableRules
{
    protected function translatable(string $field, bool $required = false, int $max = 255, bool $tamilRequired = false): array
    {
        $req = $required ? 'required' : 'nullable';

        return [
            $field => [$required ? 'required' : 'nullable', 'array'],
            "{$field}.en" => [$req, 'string', "max:{$max}"],
            "{$field}.ta" => [$tamilRequired ? 'required' : 'nullable', 'string', "max:{$max}"],
        ];
    }

    protected function translatableAttributes(string $field, string $label): array
    {
        return [
            "{$field}.en" => "{$label} (English)",
            "{$field}.ta" => "{$label} (Tamil)",
        ];
    }
}
