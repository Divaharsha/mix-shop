<?php

namespace App\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\Order;
use App\Payments\CodArea;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\PaymentResult;
use App\Services\SettingService;

class CashOnDeliveryGateway implements PaymentGateway
{
    public function __construct(private readonly SettingService $settings) {}

    public function key(): string
    {
        return 'cod';
    }

    public function method(): PaymentMethod
    {
        return PaymentMethod::Cod;
    }

    public function isAvailable(float $orderTotal, ?Address $address = null): bool
    {
        return $this->unavailableReason($orderTotal, $address) === null;
    }

    public function unavailableReason(float $orderTotal, ?Address $address = null): ?string
    {
        if (! $this->settings->get('cod_enabled')) {
            return __('messages.payment.cod_disabled');
        }
        $max = (float) $this->settings->get('cod_max_order_value');
        if ($max > 0 && $orderTotal > $max) {
            return __('messages.payment.cod_limit', ['amount' => number_format($max, 2)]);
        }
        // Couriered (outside the local area) orders are prepaid: COD only where the shop can collect cash itself.
        if ($address && ! CodArea::parse($this->settings->get('cod_areas'))->covers($address)) {
            return __('messages.payment.cod_area');
        }

        return null;
    }

    /** Cash is collected by the courier; payment is marked paid on delivery. */
    public function initiate(Order $order, array $input = []): PaymentResult
    {
        return new PaymentResult(PaymentStatus::Pending);
    }
}
