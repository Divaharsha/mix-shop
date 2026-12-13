<?php

namespace App\Payments;

use App\Models\Address;

/**
 * Where Cash on Delivery is offered (Admin → Settings → "COD delivery area").
 *
 * The setting is a list separated by commas or new lines; each entry is one of:
 *   625001            an exact 6-digit pincode
 *   625 or 625*       a pincode prefix (2–5 digits), e.g. every pincode starting 625
 *   Madurai           a district or city name (matched against the address, case-insensitive)
 *
 * An empty list means COD is offered everywhere (subject to the other COD settings).
 */
final class CodArea
{
    /**
     * @param  list<string>  $pincodes
     * @param  list<string>  $prefixes
     * @param  list<string>  $places  lower-cased
     */
    private function __construct(
        private readonly array $pincodes,
        private readonly array $prefixes,
        private readonly array $places,
    ) {}

    public static function parse(?string $rules): self
    {
        $pincodes = $prefixes = $places = [];
        foreach (self::entries($rules) as $entry) {
            match (self::kind($entry)) {
                'pincode' => $pincodes[] = rtrim($entry, '*'),
                'prefix' => $prefixes[] = rtrim($entry, '*'),
                'place' => $places[] = mb_strtolower($entry),
                default => null, // invalid entries are rejected when the setting is saved
            };
        }

        return new self(array_values(array_unique($pincodes)), array_values(array_unique($prefixes)), array_values(array_unique($places)));
    }

    /** Trimmed, de-duplicated entries joined as "625001, 626*, Madurai". */
    public static function normalise(?string $rules): string
    {
        $seen = [];
        foreach (self::entries($rules) as $entry) {
            $seen[mb_strtolower($entry)] ??= $entry;
        }

        return implode(', ', $seen);
    }

    /** @return list<string> entries that are neither a pincode, a prefix nor a place name */
    public static function invalidEntries(?string $rules): array
    {
        return array_values(array_filter(self::entries($rules), fn ($e) => self::kind($e) === null));
    }

    public function isRestricted(): bool
    {
        return $this->pincodes || $this->prefixes || $this->places;
    }

    public function covers(Address $address): bool
    {
        if (! $this->isRestricted()) {
            return true;
        }
        $pin = preg_replace('/\D/', '', (string) $address->pincode);
        if (in_array($pin, $this->pincodes, true)) {
            return true;
        }
        foreach ($this->prefixes as $prefix) {
            if (str_starts_with($pin, $prefix)) {
                return true;
            }
        }
        foreach ([$address->district, $address->city] as $place) {
            if ($place && in_array(self::squash(mb_strtolower($place)), $this->places, true)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private static function entries(?string $rules): array
    {
        $parts = preg_split('/[,;\n\r]+/', (string) $rules) ?: [];

        return array_values(array_filter(array_map(fn ($p) => self::squash(trim($p)), $parts), fn ($p) => $p !== ''));
    }

    private static function squash(string $value): string
    {
        return preg_replace('/\s+/u', ' ', trim($value));
    }

    private static function kind(string $entry): ?string
    {
        return match (true) {
            (bool) preg_match('/^\d{6}\*?$/', $entry) => 'pincode',
            (bool) preg_match('/^\d{2,5}\*?$/', $entry) => 'prefix',
            (bool) preg_match('/^\p{L}[\p{L}\p{M} .\'-]{1,59}$/u', $entry) => 'place',
            default => null,
        };
    }
}
