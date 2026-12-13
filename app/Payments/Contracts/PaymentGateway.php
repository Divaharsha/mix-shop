<?php

namespace App\Payments\Contracts;

use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Models\Order;
use App\Payments\PaymentResult;

/**
 * Every payment option (COD, manual UPI, Razorpay UPI…) implements this contract.
 * Checkout talks only to this interface via PaymentGatewayManager.
 */
interface PaymentGateway
{
    /** Short id stored on the order (orders.payment_gateway): cod | manual | razorpay. */
    public function key(): string;

    public function method(): PaymentMethod;

    /** Whether shoppers may choose this method for an order of the given value (and delivery address, when known). */
    public function isAvailable(float $orderTotal, ?Address $address = null): bool;

    /** Reason shown when unavailable (translated). */
    public function unavailableReason(float $orderTotal, ?Address $address = null): ?string;

    /**
     * Called once the order row exists. Returns what the client should do next.
     *
     * @param  array<string, mixed>  $input  method-specific checkout fields (e.g. the UPI screenshot)
     */
    public function initiate(Order $order, array $input = []): PaymentResult;
}
