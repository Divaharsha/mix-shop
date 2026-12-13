<?php

namespace App\Http\Requests\Shop;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Payments\PaymentGatewayManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    /** UPI transaction ID / UTR: 12 digits on most apps, letters on some (e.g. Paytm, bank refs). */
    public const REFERENCE_PATTERN = '/^[A-Za-z0-9]{6,35}$/';

    protected function prepareForValidation(): void
    {
        if ($this->filled('payment_reference')) {
            $this->merge(['payment_reference' => strtoupper(preg_replace('/\s+/', '', (string) $this->input('payment_reference')))]);
        }
    }

    public function rules(): array
    {
        // Screenshot + UTR only for the manual "scan & pay" flow; Razorpay confirms payments itself.
        $isUpi = $this->input('payment_method') === PaymentMethod::Upi->value
            && app(PaymentGatewayManager::class)->active(PaymentMethod::Upi)?->key() === Order::GATEWAY_MANUAL;

        return [
            'address_id' => ['required', 'integer', Rule::exists('addresses', 'id')->where('user_id', $this->user()->id)],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string', 'max:500'],
            // Screenshot of the successful UPI payment — required for manual UPI, not accepted otherwise.
            'payment_proof' => $isUpi
                ? ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']
                : ['prohibited'],
            'payment_reference' => $isUpi
                ? [
                    'nullable', 'string', 'regex:'.self::REFERENCE_PATTERN,
                    // The same transaction can't pay for two orders (a rejected / refunded one may be retried).
                    Rule::unique('orders', 'payment_reference')->where(fn ($q) => $q->whereNotIn('payment_status', [
                        PaymentStatus::Failed->value, PaymentStatus::Refunded->value,
                    ])),
                ]
                : ['prohibited'],
        ];
    }

    public function attributes(): array
    {
        return [
            'payment_proof' => __('messages.attributes.payment_proof'),
            'payment_reference' => __('messages.attributes.payment_reference'),
        ];
    }

    public function messages(): array
    {
        return [
            'payment_proof.required' => __('messages.payment.proof_required'),
            'payment_reference.regex' => __('messages.payment.reference_invalid'),
            'payment_reference.unique' => __('messages.payment.reference_used'),
        ];
    }

    /** Fields handed to the payment gateway. */
    public function paymentInput(): array
    {
        return array_filter([
            'payment_proof' => $this->file('payment_proof'),
            'payment_reference' => $this->input('payment_reference'),
        ]);
    }
}
