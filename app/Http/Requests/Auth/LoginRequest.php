<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\IndianContactRules;
use Illuminate\Foundation\Http\FormRequest;

/** Customers can sign in with either their email or mobile number. */
class LoginRequest extends FormRequest
{
    use IndianContactRules;

    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:100'],
        ];
    }

    /** @return array{0: string, 1: string} column + normalized value */
    public function credentialField(): array
    {
        $login = trim((string) $this->input('login'));

        return filter_var($login, FILTER_VALIDATE_EMAIL)
            ? ['email', strtolower($login)]
            : ['phone', (string) $this->normalizeMobile($login)];
    }
}
