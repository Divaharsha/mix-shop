<?php

namespace App\Http\Controllers\Api\Account;

use App\Http\Controllers\Concerns\ServesPaymentProof;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CancelOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Payments\Gateways\RazorpayUpiGateway;
use App\Payments\PaymentGatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    use ServesPaymentProof;

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['status' => ['nullable', 'string', 'max:20']]);

        return OrderResource::collection(
            $request->user()->orders()
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
                ->withCount('items')->latest('id')->paginate(10)
        );
    }

    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load(['items.product', 'statusHistory']));
    }

    /** The customer's own UPI payment screenshot. */
    public function paymentProof(Order $order): StreamedResponse
    {
        Gate::authorize('view', $order);

        return $this->paymentProofResponse($order);
    }

    /** Re-open Razorpay Checkout for an order whose online payment was not completed. */
    public function pay(Order $order, PaymentGatewayManager $payments): JsonResponse
    {
        Gate::authorize('cancel', $order); // owner only

        $gateway = $payments->byKey($order->payment_gateway);
        if (! $order->canPayOnline() || ! $gateway instanceof RazorpayUpiGateway || ! $gateway->client()->isConfigured()) {
            throw ValidationException::withMessages(['payment' => __('messages.payment.cannot_pay')]);
        }

        return response()->json(['payment' => ['requires_action' => true, 'payload' => $gateway->checkoutOptions($order)]]);
    }

    public function cancel(CancelOrderRequest $request, Order $order, OrderService $orders): OrderResource
    {
        Gate::authorize('cancel', $order);
        $order = $orders->cancelByCustomer($order, $request->user(), $request->input('reason'));

        return (new OrderResource($order->load(['items.product', 'statusHistory'])))
            ->additional(['message' => __('messages.order.cancelled')]);
    }
}
