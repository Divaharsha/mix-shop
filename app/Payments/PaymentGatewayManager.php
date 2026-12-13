<?php

namespace App\Payments;

use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Payments\Contracts\PaymentGateway;
use InvalidArgumentException;

/**
 * Registry of payment gateways, bound as a singleton in AppServiceProvider.
 *
 * Several gateways may implement the same method (UPI: manual or Razorpay); which one
 * checkout uses is decided by config('payments.upi_driver'). Existing orders are always
 * handled by the gateway that took them (orders.payment_gateway).
 */
class PaymentGatewayManager
{
    /** @var array<string, PaymentGateway> keyed by gateway key */
    private array $gateways = [];

    /**
     * @param  iterable<PaymentGateway>  $gateways
     * @param  array<string, string|null>  $active  method value => gateway key (null = method switched off)
     */
    public function __construct(iterable $gateways, private readonly array $active = [])
    {
        foreach ($gateways as $gateway) {
            $this->gateways[$gateway->key()] = $gateway;
        }
    }

    /** The gateway checkout uses for a method, or null when the method is switched off. */
    public function active(PaymentMethod $method): ?PaymentGateway
    {
        if (array_key_exists($method->value, $this->active)) {
            $key = $this->active[$method->value];

            return $key ? $this->byKey($key) : null;
        }
        foreach ($this->gateways as $gateway) {
            if ($gateway->method() === $method) {
                return $gateway;
            }
        }

        return null;
    }

    /** Like active(), but fails when the method has no gateway. */
    public function for(PaymentMethod $method): PaymentGateway
    {
        return $this->active($method)
            ?? throw new InvalidArgumentException("No active gateway for [{$method->value}].");
    }

    public function byKey(?string $key): ?PaymentGateway
    {
        return $key ? ($this->gateways[$key] ?? null) : null;
    }

    /** Options for the checkout page: one entry per payment method (for the chosen delivery address, if any). */
    public function options(float $orderTotal, ?Address $address = null): array
    {
        return array_map(function (PaymentMethod $method) use ($orderTotal, $address) {
            $gateway = $this->active($method);

            return [
                'method' => $method->value,
                'driver' => $gateway?->key(),
                'available' => (bool) $gateway?->isAvailable($orderTotal, $address),
                'reason' => $gateway ? $gateway->unavailableReason($orderTotal, $address) : __('messages.payment.upi_coming_soon'),
            ];
        }, PaymentMethod::cases());
    }

    /** Which UPI implementation is live (for admin settings / health checks). */
    public function upiDriver(): ?string
    {
        $gateway = $this->active(PaymentMethod::Upi);

        return $gateway && $gateway->isAvailable(0) ? $gateway->key() : null;
    }
}
