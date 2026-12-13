<?php

namespace App\Payments\Contracts;

use App\Models\Order;

/**
 * Gateways that can send money back on their own (e.g. Razorpay).
 * Gateways without it (manual UPI) only let an admin record a refund made outside the site.
 */
interface RefundsPayments
{
    /**
     * Refund the full amount of a paid order.
     *
     * @return string provider refund id
     *
     * @throws \App\Payments\PaymentException
     */
    public function refund(Order $order, ?string $note = null): string;
}
