<?php

namespace App\Support;

use App\Services\SettingService;

/**
 * Immutable value object holding the money totals for a cart / order.
 *
 * While delivery charges are not decided yet (setting `shipping_fees_enabled` off), shippingFee is null:
 * the total covers the products only and customers are told the delivery fee varies by location.
 * Switch the setting on and the fee / free-shipping threshold apply as before.
 */
final readonly class CartTotals
{
    public function __construct(
        public float $subtotal,
        public ?float $shippingFee,
        public float $total,
        public int $itemCount,
        public float $freeShippingThreshold,
    ) {}

    public static function calculate(float $subtotal, int $itemCount, SettingService $settings): self
    {
        if (! $settings->get('shipping_fees_enabled')) {
            return new self(round($subtotal, 2), null, round($subtotal, 2), $itemCount, 0.0);
        }

        $threshold = (float) $settings->get('free_shipping_threshold');
        $shipping = ($itemCount === 0 || ($threshold > 0 && $subtotal >= $threshold))
            ? 0.0
            : (float) $settings->get('shipping_fee');

        return new self(round($subtotal, 2), $shipping, round($subtotal + $shipping, 2), $itemCount, $threshold);
    }

    public function toArray(): array
    {
        return [
            'subtotal' => $this->subtotal,
            'shipping_fee' => $this->shippingFee, // null = varies by location, not included in total
            'total' => $this->total,
            'item_count' => $this->itemCount,
            'free_shipping_threshold' => $this->freeShippingThreshold,
            'amount_to_free_shipping' => max(0, round($this->freeShippingThreshold - $this->subtotal, 2)),
        ];
    }
}
