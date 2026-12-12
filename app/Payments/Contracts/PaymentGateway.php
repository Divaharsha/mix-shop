<?php

namespace App\Payments\Contracts;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Payments\PaymentResult;

/**
 * Every payment option (COD today, UPI later) implements this contract.
 * Checkout talks only to this interface via PaymentGatewayManager.
 */
interface PaymentGateway
{
    public function method(): PaymentMethod;

    /** Whether shoppers may choose this method for an order of the given value. */
    public function isAvailable(float $orderTotal): bool;

    /** Reason shown when unavailable (translated). */
    public function unavailableReason(float $orderTotal): ?string;

    /** Called once the order row exists. Returns what the client should do next. */
    public function initiate(Order $order): PaymentResult;
}
