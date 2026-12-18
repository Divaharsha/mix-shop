<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\IndianContactRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use IndianContactRules;

    protected function prepareForValidation(): void
    {
        $this->merge([
            // optional: a blank field is stored as NULL (the unique index allows many NULLs)
            'email' => ($email = strtolower(trim((string) $this->email))) === '' ? null : $email,
            'phone' => $this->normalizeMobile($this->phone),
            'name' => trim((string) $this->name),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['nullable', 'email:rfc,filter', 'max:150', 'unique:users,email'],
            'phone' => ['required', ...$this->mobileRules(), 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'preferred_locale' => ['nullable', 'in:en,ta'],
        ];
    }
}
