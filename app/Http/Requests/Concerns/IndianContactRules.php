<?php

namespace App\Http\Requests\Concerns;

/**
 * Shared validation rules for Indian mobile numbers and PIN codes.
 */
trait IndianContactRules
{
    protected function mobileRules(): array
    {
        return ['regex:/^[6-9]\d{9}$/'];
    }

    protected function pincodeRules(): array
    {
        return ['regex:/^[1-9]\d{5}$/'];
    }

    /** Strip spaces, dashes and a leading +91 / 0 before validating. */
    protected function normalizeMobile(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $value);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }
}
