<?php

namespace App\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\PaymentResult;
use App\Services\SettingService;

class CashOnDeliveryGateway implements PaymentGateway
{
    public function __construct(private readonly SettingService $settings) {}

    public function method(): PaymentMethod
    {
        return PaymentMethod::Cod;
    }

    public function isAvailable(float $orderTotal): bool
    {
        return $this->unavailableReason($orderTotal) === null;
    }

    public function unavailableReason(float $orderTotal): ?string
    {
        if (! $this->settings->get('cod_enabled')) {
            return __('messages.payment.cod_disabled');
        }
        $max = (float) $this->settings->get('cod_max_order_value');
        if ($max > 0 && $orderTotal > $max) {
            return __('messages.payment.cod_limit', ['amount' => number_format($max, 2)]);
        }

        return null;
    }

    /** Cash is collected by the courier; payment is marked paid on delivery. */
    public function initiate(Order $order): PaymentResult
    {
        return new PaymentResult(PaymentStatus::Pending);
    }
}
