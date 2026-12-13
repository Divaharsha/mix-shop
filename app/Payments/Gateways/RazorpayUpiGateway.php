<?php

namespace App\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Contracts\RefundsPayments;
use App\Payments\PaymentException;
use App\Payments\PaymentResult;
use App\Payments\Razorpay\RazorpayClient;
use App\Services\SettingService;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * UPI through Razorpay Checkout.
 *
 *  1. initiate(): create a Razorpay order for the amount; the browser opens Checkout with it.
 *  2. The shopper pays in their UPI app; Checkout returns payment id + signature, which
 *     CheckoutController::verifyRazorpay() checks (HMAC with the key secret) → order paid.
 *  3. The webhook (payment.captured / order.paid) confirms the same thing server-to-server,
 *     so a closed browser tab never loses a payment.
 *  4. refund(): full refund through the Refunds API when a paid order is cancelled.
 *
 * Enable it by putting RAZORPAY_KEY_ID / RAZORPAY_KEY_SECRET in .env (UPI_DRIVER=auto).
 * In the Razorpay dashboard keep "automatic capture" on (the default) so payments settle.
 */
class RazorpayUpiGateway implements PaymentGateway, RefundsPayments
{
    public function __construct(
        private readonly RazorpayClient $client,
        private readonly SettingService $settings,
    ) {}

    public function key(): string
    {
        return 'razorpay';
    }

    public function method(): PaymentMethod
    {
        return PaymentMethod::Upi;
    }

    public function client(): RazorpayClient
    {
        return $this->client;
    }

    public function isAvailable(float $orderTotal, ?Address $address = null): bool
    {
        return $this->unavailableReason($orderTotal, $address) === null;
    }

    public function unavailableReason(float $orderTotal, ?Address $address = null): ?string
    {
        if (! $this->client->isConfigured()) {
            return __('messages.payment.upi_coming_soon');
        }
        // Razorpay's minimum charge is ₹1.
        return $orderTotal > 0 && $orderTotal < 1 ? __('messages.payment.upi_disabled') : null;
    }

    public function initiate(Order $order, array $input = []): PaymentResult
    {
        try {
            $rzpOrder = $this->client->createOrder(self::paise($order->total), $order->order_number, [
                'order_number' => $order->order_number,
            ]);
        } catch (PaymentException $e) {
            Log::error('Razorpay order creation failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
            // Rolls the whole checkout back: no order, stock untouched, cart kept.
            throw ValidationException::withMessages(['payment_method' => __('messages.payment.gateway_unavailable')]);
        }

        $order->update(['gateway_order_id' => $rzpOrder['id']]);

        return new PaymentResult(PaymentStatus::Pending, requiresAction: true, payload: $this->checkoutOptions($order));
    }

    /** Options for Razorpay Checkout (checkout.js) — safe to send to the browser (no secret). */
    public function checkoutOptions(Order $order): array
    {
        $order->loadMissing('user');
        $options = [
            'key' => $this->client->keyId(),
            'order_id' => $order->gateway_order_id,
            'amount' => self::paise($order->total),
            'currency' => 'INR',
            'name' => $this->settings->get('store_name'),
            'description' => __('messages.payment.razorpay_description', ['number' => $order->order_number]),
            'image' => url('/images/logo.png'),
            'prefill' => array_filter([
                'name' => $order->user?->name,
                'email' => $order->user?->email,
                'contact' => $order->user?->phone,
            ]),
            'notes' => ['order_number' => $order->order_number],
            'theme' => ['color' => '#b8174e'],
            'order_number' => $order->order_number, // for our own front end
            'checkout_js' => $this->client->config('checkout_js'),
        ];

        if ($this->client->config('upi_only', true)) {
            $options['config'] = ['display' => [
                'blocks' => ['upi' => ['name' => 'UPI', 'instruments' => [['method' => 'upi']]]],
                'sequence' => ['block.upi'],
                'preferences' => ['show_default_blocks' => false],
            ]];
        }

        return $options;
    }

    /**
     * Checks for a captured payment on the order with Razorpay (used before expiring an
     * unpaid order, in case the webhook was missed).
     */
    public function findCapturedPaymentId(Order $order): ?string
    {
        if (! $order->gateway_order_id) {
            return null;
        }
        foreach ($this->client->orderPayments($order->gateway_order_id) as $payment) {
            if (($payment['status'] ?? null) === 'captured') {
                return $payment['id'];
            }
        }

        return null;
    }

    public function refund(Order $order, ?string $note = null): string
    {
        if (! $order->payment_reference) {
            throw new PaymentException("Order {$order->order_number} has no Razorpay payment id.");
        }

        $refund = $this->client->refund($order->payment_reference, self::paise($order->total), array_filter([
            'order_number' => $order->order_number,
            'reason' => $note ? mb_substr($note, 0, 250) : null,
        ]));

        return $refund['id'];
    }

    public static function paise(float|string $rupees): int
    {
        return (int) round(((float) $rupees) * 100);
    }
}
