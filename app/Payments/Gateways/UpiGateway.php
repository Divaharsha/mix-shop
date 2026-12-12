<?php

namespace App\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\PaymentResult;
use App\Services\SettingService;
use LogicException;

/**
 * Placeholder for the upcoming UPI integration (e.g. Razorpay / PhonePe / Cashfree).
 * It stays unavailable until implemented and enabled in settings.
 *
 * To integrate: create the provider order in initiate(), return a PaymentResult with
 * requiresAction=true and the intent/redirect payload, then add a webhook controller
 * that verifies the signature and sets payment_status=paid + payment_reference.
 */
class UpiGateway implements PaymentGateway
{
    public function __construct(private readonly SettingService $settings) {}

    public function method(): PaymentMethod
    {
        return PaymentMethod::Upi;
    }

    public function isAvailable(float $orderTotal): bool
    {
        return false;
    }

    public function unavailableReason(float $orderTotal): ?string
    {
        return __('messages.payment.upi_coming_soon');
    }

    public function initiate(Order $order): PaymentResult
    {
        throw new LogicException('UPI payments are not integrated yet.');
    }
}
