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
        'store_email' => ['string', 'support@mathi.example'],
        'store_address' => ['string', 'Tamil Nadu, India'],
        'shipping_fee' => ['float', 50],
        'free_shipping_threshold' => ['float', 499],
        'cod_enabled' => ['bool', true],
        'cod_max_order_value' => ['float', 5000],
        'upi_enabled' => ['bool', false],
        // Home banner portrait (e.g. Nammalvar) shown beside the slogan; path on the public disk.
        'hero_image' => ['string', ''],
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
            'store_name', 'store_phone', 'store_email', 'store_address',
            'shipping_fee', 'free_shipping_threshold', 'cod_enabled', 'cod_max_order_value', 'upi_enabled',
        ])) + ['hero_image_url' => $this->heroImageUrl()];
    }

    public function heroImageUrl(): ?string
    {
        $path = $this->get('hero_image');

        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** Replace (or with null, remove) the home banner portrait. */
    public function replaceHeroImage(?UploadedFile $file): array
    {
        $old = $this->get('hero_image');
        $this->update(['hero_image' => $file ? $file->store('banners', 'public') : '']);
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return $this->all() + ['hero_image_url' => $this->heroImageUrl()];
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
