<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Store-wide settings with typed defaults, cached and editable from the admin panel.
 */
class SettingService
{
    private const CACHE_KEY = 'store_settings';

    /** Key => [type, default] */
    public const DEFINITIONS = [
        'store_name' => ['string', 'Mathi Health Mix'],
        'store_phone' => ['string', '+91 90000 00000'],
        // Second support number and the WhatsApp chat number (optional).
        'store_phone_2' => ['string', ''],
        'whatsapp_number' => ['string', ''],
        // Social media profile links; an icon is shown on the site only for the ones filled in.
        'social_instagram' => ['string', ''],
        'social_facebook' => ['string', ''],
        'social_youtube' => ['string', ''],
        'social_linkedin' => ['string', ''],
        'social_x' => ['string', ''],
        'store_email' => ['string', 'support@mathi.example'],
        'store_address' => ['string', 'Tamil Nadu, India'],
        // off until delivery charges are decided: checkout says the fee varies by location (fee/threshold kept for later)
        'shipping_fees_enabled' => ['bool', false],
        'shipping_fee' => ['float', 50],
        'free_shipping_threshold' => ['float', 499],
        'cod_enabled' => ['bool', true],
        'cod_max_order_value' => ['float', 5000],
        // Local area where COD is offered (pincodes, prefixes like 625*, or district/city names). Empty = everywhere.
        'cod_areas' => ['string', ''],
        // Merchant UPI ID (VPA) — the checkout QR is generated from it with the order amount filled in.
        'upi_id' => ['string', ''],
        'upi_payee_name' => ['string', ''],
        // Optional QR image downloaded from the merchant's bank / GPay / PhonePe Business app (public disk).
        'upi_qr_image' => ['string', ''],
        // Home banner portrait (e.g. Nammalvar) shown beside the slogan; path on the public disk.
        'hero_image' => ['string', ''],
        // Business details shown on the policy and contact pages (required by payment providers and Indian e-commerce rules).
        'store_hours' => ['string', 'Mon – Sat, 9:30 AM – 6:30 PM'],
        'legal_name' => ['string', ''],
        'fssai_number' => ['string', ''],
        'gstin' => ['string', ''],
        'grievance_officer' => ['string', ''],
    ];

    /** Uploadable images: setting key => folder on the public disk. */
    public const IMAGES = [
        'hero_image' => 'banners',
        'upi_qr_image' => 'payments',
    ];

    public function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::pluck('value', 'key')->all());
        $result = [];
        foreach (self::DEFINITIONS as $key => [$type, $default]) {
            $result[$key] = array_key_exists($key, $stored) ? $this->cast($stored[$key], $type) : $default;
        }

        return $result;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function update(array $values): array
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFINITIONS)) {
                continue;
            }
            $stored = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
            Setting::updateOrCreate(['key' => $key], ['value' => $stored]);
        }
        Cache::forget(self::CACHE_KEY);

        return $this->all();
    }

    /** Subset safe to expose to shoppers. */
    public function publicSettings(): array
    {
        return array_intersect_key($this->all(), array_flip([
            'store_name', 'store_phone', 'store_phone_2', 'whatsapp_number', 'store_email', 'store_address',
            'social_instagram', 'social_facebook', 'social_youtube', 'social_linkedin', 'social_x',
            'shipping_fees_enabled', 'shipping_fee', 'free_shipping_threshold', 'cod_enabled', 'cod_max_order_value', 'cod_areas',
            'store_hours', 'legal_name', 'fssai_number', 'gstin', 'grievance_officer',
        ])) + ['hero_image_url' => $this->heroImageUrl()];
    }

    /** Everything for the admin settings screen, including image URLs. */
    public function forAdmin(): array
    {
        return $this->all() + [
            'hero_image_url' => $this->heroImageUrl(),
            'upi_qr_image_url' => $this->imageUrl('upi_qr_image'),
        ];
    }

    public function heroImageUrl(): ?string
    {
        return $this->imageUrl('hero_image');
    }

    public function imageUrl(string $key): ?string
    {
        $path = $this->get($key);

        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** Replace (or with null, remove) the home banner portrait. */
    public function replaceHeroImage(?UploadedFile $file): array
    {
        return $this->replaceImage('hero_image', $file);
    }

    /** Replace (or with null, remove) one of the uploadable setting images. */
    public function replaceImage(string $key, ?UploadedFile $file): array
    {
        $folder = self::IMAGES[$key] ?? throw new \InvalidArgumentException("[$key] is not an image setting.");
        $old = $this->get($key);
        $this->update([$key => $file ? $file->store($folder, 'public') : '']);
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return $this->forAdmin();
    }

    private function cast(mixed $value, string $type): mixed
    {
        return match ($type) {
            'float' => (float) $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default => (string) $value,
        };
    }
}
