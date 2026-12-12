<?php

namespace App\Http\Requests\Account;

use App\Http\Requests\Concerns\IndianContactRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    use IndianContactRules;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->email)),
            'phone' => $this->normalizeMobile($this->phone),
        ]);
    }

    public function rules(): array
    {
        $id = $this->user()->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['required', ...$this->mobileRules(), Rule::unique('users', 'phone')->ignore($id)],
            'preferred_locale' => ['nullable', 'in:en,ta'],
        ];
    }
}
