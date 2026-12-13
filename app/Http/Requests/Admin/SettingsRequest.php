<?php

namespace App\Http\Requests\Admin;

use App\Payments\CodArea;
use App\Services\SettingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SettingsRequest extends FormRequest
{
    /** name@bank — the handle every UPI app shows (e.g. mathi@okaxis, 9876543210@ybl). */
    public const UPI_ID_PATTERN = '/^[A-Za-z0-9.\-_]{2,256}@[A-Za-z][A-Za-z0-9]{1,63}$/';

    /** 22AAAAA0000A1Z5 */
    public const GSTIN_PATTERN = '/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/';

    protected function prepareForValidation(): void
    {
        $trimmed = [];
        foreach (['upi_id', 'upi_payee_name', 'legal_name', 'fssai_number', 'gstin', 'grievance_officer', 'store_hours'] as $key) {
            if ($this->has($key)) {
                $trimmed[$key] = trim((string) $this->input($key));
            }
        }
        if (isset($trimmed['gstin'])) {
            $trimmed['gstin'] = strtoupper($trimmed['gstin']);
        }
        if ($this->has('cod_areas')) {
            $trimmed['cod_areas'] = CodArea::normalise($this->input('cod_areas'));
        }
        if (isset($trimmed['upi_id'])) {
            $trimmed['upi_id'] = strtolower($trimmed['upi_id']);
        }
        $this->merge($trimmed);
    }

    public function rules(): array
    {
        return [
            'store_name' => ['sometimes', 'required', 'string', 'max:100'],
            'store_phone' => ['sometimes', 'required', 'string', 'max:30'],
            'store_email' => ['sometimes', 'required', 'email', 'max:150'],
            'store_address' => ['sometimes', 'required', 'string', 'max:300'],
            'store_hours' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shipping_fee' => ['sometimes', 'required', 'numeric', 'min:0', 'max:10000'],
            'free_shipping_threshold' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100000'],
            'cod_enabled' => ['sometimes', 'boolean'],
            'cod_max_order_value' => ['sometimes', 'required', 'numeric', 'min:0', 'max:1000000'],
            'cod_areas' => ['sometimes', 'nullable', 'string', 'max:2000', function (string $attribute, mixed $value, \Closure $fail) {
                if ($bad = CodArea::invalidEntries($value)) {
                    $fail(__('messages.payment.cod_areas_invalid', ['entries' => implode(', ', array_slice($bad, 0, 5))]));
                }
            }],
            'upi_id' => ['sometimes', 'nullable', 'string', 'max:100', 'regex:'.self::UPI_ID_PATTERN],
            'upi_payee_name' => ['sometimes', 'nullable', 'string', 'max:60'],
            'legal_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'fssai_number' => ['sometimes', 'nullable', 'digits:14'],
            'gstin' => ['sometimes', 'nullable', 'regex:'.self::GSTIN_PATTERN],
            'grievance_officer' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'upi_id' => __('messages.attributes.upi_id'),
            'fssai_number' => __('messages.attributes.fssai_number'),
            'gstin' => 'GSTIN',
        ];
    }

    public function messages(): array
    {
        return [
            'upi_id.regex' => __('messages.payment.upi_id_invalid'),
            'gstin.regex' => __('messages.payment.gstin_invalid'),
        ];
    }

    /** In manual UPI mode (UPI_DRIVER=manual) shoppers need a UPI ID or QR to pay to. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if (config('payments.upi_driver') !== 'manual' || ! $this->has('upi_id')) {
                return;
            }
            if (! $this->input('upi_id') && ! app(SettingService::class)->get('upi_qr_image')) {
                $validator->errors()->add('upi_id', __('messages.payment.upi_needs_id'));
            }
        }];
    }
}
