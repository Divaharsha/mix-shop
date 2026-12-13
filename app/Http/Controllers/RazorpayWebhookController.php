<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Payments\Razorpay\RazorpayClient;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Server-to-server confirmation from Razorpay, so payments are recorded even if the
 * shopper closes the browser before returning. Every request is authenticated with
 * the webhook secret (X-Razorpay-Signature). Handlers are idempotent: Razorpay may
 * retry or send several events for one payment.
 *
 * Dashboard → Settings → Webhooks → URL: {APP_URL}/api/webhooks/razorpay
 * Events: payment.captured, order.paid, payment.failed, refund.processed, refund.failed
 */
class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, RazorpayClient $client, OrderService $orders): JsonResponse
    {
        if (! $client->isValidWebhookSignature($request->getContent(), $request->header('X-Razorpay-Signature'))) {
            Log::warning('Rejected Razorpay webhook: bad signature', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $event = (string) $request->input('event');
        $payment = $request->input('payload.payment.entity', []);
        $refund = $request->input('payload.refund.entity', []);

        $order = $this->findOrder($payment['order_id'] ?? $request->input('payload.order.entity.id'), $refund['payment_id'] ?? null);
        if (! $order) {
            return response()->json(['message' => 'Ignored: unknown order.']); // 200 so Razorpay stops retrying
        }

        match ($event) {
            'payment.captured', 'order.paid' => isset($payment['id']) ? $orders->markPaidOnline($order, $payment['id']) : null,
            'refund.failed' => $orders->markRefundFailed($order, (string) ($refund['error_description'] ?? 'Refund failed at Razorpay')),
            'payment.failed' => Log::info('Razorpay payment failed', ['order' => $order->order_number, 'reason' => $payment['error_description'] ?? null]),
            default => null, // refund.processed: already marked refunded when the refund was created
        };

        return response()->json(['message' => 'OK']);
    }

    private function findOrder(?string $gatewayOrderId, ?string $paymentId): ?Order
    {
        if ($gatewayOrderId) {
            return Order::where('gateway_order_id', $gatewayOrderId)->first();
        }

        return $paymentId
            ? Order::where('payment_gateway', Order::GATEWAY_RAZORPAY)->where('payment_reference', $paymentId)->first()
            : null;
    }
}
