<?php

namespace App\Http\Requests\Account;

use App\Http\Requests\Concerns\IndianContactRules;
use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    use IndianContactRules;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => $this->normalizeMobile($this->phone),
            'pincode' => preg_replace('/\s+/', '', (string) $this->pincode),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', ...$this->mobileRules()],
            'line1' => ['required', 'string', 'min:5', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', ...$this->pincodeRules()],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
