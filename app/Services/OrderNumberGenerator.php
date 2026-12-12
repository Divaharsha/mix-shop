<?php

namespace App\Services;

use App\Models\Order;

/**
 * Human friendly, unique order numbers: MTH-261212-48213
 */
class OrderNumberGenerator
{
    public function generate(): string
    {
        do {
            $number = sprintf('MTH-%s-%05d', now()->format('ymd'), random_int(0, 99999));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
