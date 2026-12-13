<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CheckoutRequest;
use App\Http\Requests\Shop\RazorpayVerifyRequest;
use App\Http\Resources\OrderResource;
use App\Models\Address;
use App\Models\Order;
use App\Payments\Gateways\RazorpayUpiGateway;
use App\Payments\PaymentGatewayManager;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\UpiQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    /** Payment options with availability for the current cart total and (optionally) the chosen address. */
    public function options(Request $request, CartService $cart, PaymentGatewayManager $payments): JsonResponse
    {
        $request->validate(['address_id' => ['nullable', 'integer']]);
        $totals = $cart->totals($cart->items($request->user()));
        $address = $request->filled('address_id')
            ? $request->user()->addresses()->whereKey($request->integer('address_id'))->first()
            : null;

        return response()->json(['payment_methods' => $payments->options($totals->total, $address)]);
    }

    /** Manual UPI only: store UPI ID + a QR for exactly the cart total, for the "scan & pay" panel. */
    public function upi(Request $request, CartService $cart, PaymentGatewayManager $payments, UpiQrService $upi): JsonResponse
    {
        $items = $cart->items($request->user());
        $total = $cart->totals($items)->total;
        $gateway = $payments->active(PaymentMethod::Upi);

        if ($items->isEmpty() || $gateway?->key() !== Order::GATEWAY_MANUAL || ! $gateway->isAvailable($total)) {
            $message = match (true) {
                $items->isEmpty() => __('messages.cart.empty'),
                $gateway === null || $gateway->key() !== Order::GATEWAY_MANUAL => __('messages.payment.upi_coming_soon'),
                default => $gateway->unavailableReason($total),
            };

            return response()->json(['message' => $message], 422);
        }

        return response()->json(['data' => $upi->details($total)]);
    }

    public function store(CheckoutRequest $request, OrderService $orders): JsonResponse
    {
        $address = Address::findOrFail($request->integer('address_id'));

        [$order, $payment] = $orders->place(
            $request->user(),
            $address,
            PaymentMethod::from($request->input('payment_method')),
            $request->input('notes'),
            $request->paymentInput(),
        );

        return response()->json([
            'message' => __('messages.order.placed'),
            'order' => new OrderResource($order),
            'payment' => $payment->toArray(),
        ], 201);
    }

    /**
     * Razorpay Checkout succeeded in the browser: check its signature (HMAC with our key
     * secret, so it can't be forged from the browser) and mark the order paid.
     */
    public function verifyRazorpay(RazorpayVerifyRequest $request, OrderService $orders, PaymentGatewayManager $payments): JsonResponse
    {
        $order = Order::where('order_number', $request->input('order_number'))
            ->where('user_id', $request->user()->id)
            ->where('payment_gateway', Order::GATEWAY_RAZORPAY)
            ->firstOrFail();

        $gateway = $payments->byKey(Order::GATEWAY_RAZORPAY);
        $valid = $gateway instanceof RazorpayUpiGateway
            && hash_equals((string) $order->gateway_order_id, $request->input('razorpay_order_id'))
            && $gateway->client()->isValidPaymentSignature($order->gateway_order_id, $request->input('razorpay_payment_id'), $request->input('razorpay_signature'));

        if (! $valid) {
            Log::warning('Invalid Razorpay signature', ['order' => $order->order_number, 'user' => $request->user()->id]);
            throw ValidationException::withMessages(['payment' => __('messages.payment.verification_failed')]);
        }

        $order = $orders->markPaidOnline($order, $request->input('razorpay_payment_id'), $request->user());

        return response()->json([
            'message' => __('messages.payment.paid'),
            'order' => new OrderResource($order),
        ]);
    }
}
