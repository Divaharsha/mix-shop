<?php

namespace App\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\PaymentResult;
use App\Services\SettingService;
use Illuminate\Http\UploadedFile;
use LogicException;

/**
 * Manual UPI ("scan & pay"): the shopper pays to the store's UPI ID / QR from any
 * UPI app and uploads the payment screenshot with the order. The order waits in
 * payment_status=verifying until an admin accepts it (→ paid, order confirmed)
 * or rejects it (→ failed, order cancelled and stock returned).
 *
 * Used when UPI_DRIVER=manual (see config/payments.php). With Razorpay keys set
 * (UPI_DRIVER=auto|razorpay) RazorpayUpiGateway is used instead.
 */
class ManualUpiGateway implements PaymentGateway
{
    public function __construct(private readonly SettingService $settings) {}

    public function key(): string
    {
        return 'manual';
    }

    public function method(): PaymentMethod
    {
        return PaymentMethod::Upi;
    }

    public function isAvailable(float $orderTotal, ?Address $address = null): bool
    {
        return $this->unavailableReason($orderTotal, $address) === null;
    }

    public function unavailableReason(float $orderTotal, ?Address $address = null): ?string
    {
        // Switched on by UPI_DRIVER=manual; usable once the store UPI ID or QR is set in Admin → Settings.
        return $this->settings->get('upi_id') || $this->settings->get('upi_qr_image')
            ? null
            : __('messages.payment.upi_coming_soon');
    }

    /** @param array{payment_proof?: UploadedFile, payment_reference?: ?string} $input */
    public function initiate(Order $order, array $input = []): PaymentResult
    {
        $proof = $input['payment_proof'] ?? null;
        if (! $proof instanceof UploadedFile) {
            throw new LogicException('A UPI order needs the payment screenshot.'); // CheckoutRequest guarantees it
        }

        $order->update([
            'payment_proof' => $proof->store('payment-proofs/'.now()->format('Y/m'), Order::PROOF_DISK),
            'payment_proof_hash' => hash_file('sha256', $proof->getRealPath()),
            'payment_reference' => $input['payment_reference'] ?? null,
        ]);

        return new PaymentResult(PaymentStatus::Verifying);
    }
}
