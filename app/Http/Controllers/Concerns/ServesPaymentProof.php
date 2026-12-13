<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Order;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * UPI screenshots can show bank names and balances, so they live on the private
 * disk and are streamed only to the order's owner and to admins.
 */
trait ServesPaymentProof
{
    protected function paymentProofResponse(Order $order): StreamedResponse
    {
        $disk = Storage::disk(Order::PROOF_DISK);
        abort_unless($order->payment_proof && $disk->exists($order->payment_proof), 404, __('messages.not_found'));

        return $disk->response($order->payment_proof, $order->order_number.'-payment.'.pathinfo($order->payment_proof, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
