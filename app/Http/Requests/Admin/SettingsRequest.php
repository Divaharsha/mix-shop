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

    /** Phone as people write it: +91 98765 43210, 0452-2345678 … */
    public const PHONE_PATTERN = '/^\+?[0-9][0-9 ()\-]{5,20}$/';

    /** Social profile URL host must belong to the network. */
    public const SOCIAL_HOSTS = [
        'social_instagram' => ['instagram.com'],
        'social_facebook' => ['facebook.com', 'fb.com', 'fb.me'],
        'social_youtube' => ['youtube.com', 'youtu.be'],
        'social_linkedin' => ['linkedin.com'],
        'social_x' => ['x.com', 'twitter.com'],
    ];

    /** 22AAAAA0000A1Z5 */
    public const GSTIN_PATTERN = '/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/';

    protected function prepareForValidation(): void
    {
        $trimmed = [];
        foreach (['store_phone_2', 'whatsapp_number', ...array_keys(self::SOCIAL_HOSTS)] as $key) {
            if ($this->has($key)) {
                $trimmed[$key] = trim((string) $this->input($key));
            }
        }
        // "instagram.com/mathi" → "https://instagram.com/mathi"
        foreach (array_keys(self::SOCIAL_HOSTS) as $key) {
            if (! empty($trimmed[$key]) && ! preg_match('#^https?://#i', $trimmed[$key])) {
                $trimmed[$key] = 'https://'.$trimmed[$key];
            }
        }
        // WhatsApp: keep digits; a 10-digit Indian mobile gets the 91 country code.
        if (! empty($trimmed['whatsapp_number'])) {
            $digits = preg_replace('/\D/', '', $trimmed['whatsapp_number']);
            $trimmed['whatsapp_number'] = strlen($digits) === 10 ? '91'.$digits : $digits;
        }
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
            'store_phone' => ['sometimes', 'required', 'string', 'max:30', 'regex:'.self::PHONE_PATTERN],
            'store_phone_2' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:'.self::PHONE_PATTERN],
            'whatsapp_number' => ['sometimes', 'nullable', 'regex:/^[1-9][0-9]{9,14}$/'],
            ...collect(self::SOCIAL_HOSTS)->map(fn (array $hosts) => ['sometimes', 'nullable', 'string', 'max:255', 'url:https',
                function (string $attribute, mixed $value, \Closure $fail) use ($hosts) {
                    $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));
                    $host = preg_replace('/^(www\.|m\.)/', '', $host);
                    if ($value && ! in_array($host, $hosts, true)) {
                        $fail(__('messages.social.invalid', ['site' => $hosts[0]]));
                    }
                }])->all(),
            'store_email' => ['sometimes', 'required', 'email', 'max:150'],
            'store_address' => ['sometimes', 'required', 'string', 'max:300'],
            'store_hours' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shipping_fees_enabled' => ['sometimes', 'boolean'],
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
            'store_phone.regex' => __('messages.social.phone_invalid'),
            'store_phone_2.regex' => __('messages.social.phone_invalid'),
            'whatsapp_number.regex' => __('messages.social.whatsapp_invalid'),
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
