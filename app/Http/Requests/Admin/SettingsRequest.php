<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'store_name' => ['sometimes', 'required', 'string', 'max:100'],
            'store_phone' => ['sometimes', 'required', 'string', 'max:30'],
            'store_email' => ['sometimes', 'required', 'email', 'max:150'],
            'store_address' => ['sometimes', 'required', 'string', 'max:300'],
            'shipping_fee' => ['sometimes', 'required', 'numeric', 'min:0', 'max:10000'],
            'free_shipping_threshold' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100000'],
            'cod_enabled' => ['sometimes', 'boolean'],
            'cod_max_order_value' => ['sometimes', 'required', 'numeric', 'min:0', 'max:1000000'],
        ];
    }
}
