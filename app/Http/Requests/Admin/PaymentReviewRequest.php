<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PaymentReviewRequest extends FormRequest
{
    public const ACTIONS = ['approve', 'reject', 'refund'];

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:'.implode(',', self::ACTIONS)],
            // The customer sees why their payment was rejected, so a reason is mandatory.
            'note' => ['nullable', 'required_if:action,reject', 'string', 'min:3', 'max:500'],
        ];
    }
}
