<?php

namespace App\Payments;

use App\Enums\PaymentMethod;
use App\Payments\Contracts\PaymentGateway;
use InvalidArgumentException;

/**
 * Registry of payment gateways, bound as a singleton in AppServiceProvider.
 */
class PaymentGatewayManager
{
    /** @var array<string, PaymentGateway> */
    private array $gateways = [];

    /** @param iterable<PaymentGateway> $gateways */
    public function __construct(iterable $gateways)
    {
        foreach ($gateways as $gateway) {
            $this->gateways[$gateway->method()->value] = $gateway;
        }
    }

    public function for(PaymentMethod $method): PaymentGateway
    {
        return $this->gateways[$method->value]
            ?? throw new InvalidArgumentException("No gateway registered for [{$method->value}].");
    }

    /** Options for the checkout page. */
    public function options(float $orderTotal): array
    {
        return array_values(array_map(fn (PaymentGateway $g) => [
            'method' => $g->method()->value,
            'available' => $g->isAvailable($orderTotal),
            'reason' => $g->unavailableReason($orderTotal),
        ], $this->gateways));
    }
}
