<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

/** What Razorpay Checkout hands back to the browser after a successful payment. */
class RazorpayVerifyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'order_number' => ['required', 'string', 'max:30'],
            'razorpay_order_id' => ['required', 'string', 'max:64', 'starts_with:order_'],
            'razorpay_payment_id' => ['required', 'string', 'max:64', 'starts_with:pay_'],
            'razorpay_signature' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'],
        ];
    }
}
