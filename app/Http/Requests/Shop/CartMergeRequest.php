<?php

namespace App\Http\Requests\Shop;

use App\Services\CartService;
use Illuminate\Foundation\Http\FormRequest;

class CartMergeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'items' => ['present', 'array', 'max:50'],
            'items.*.variant_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_QTY_PER_ITEM],
        ];
    }
}
