<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Address;
use App\Payments\PaymentGatewayManager;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    /** Payment options with availability for the current cart total. */
    public function options(Request $request, CartService $cart, PaymentGatewayManager $payments): JsonResponse
    {
        $totals = $cart->totals($cart->items($request->user()));

        return response()->json(['payment_methods' => $payments->options($totals->total)]);
    }

    public function store(CheckoutRequest $request, OrderService $orders): JsonResponse
    {
        $address = Address::findOrFail($request->integer('address_id'));

        [$order, $payment] = $orders->place(
            $request->user(),
            $address,
            PaymentMethod::from($request->input('payment_method')),
            $request->input('notes'),
        );

        return response()->json([
            'message' => __('messages.order.placed'),
            'order' => new OrderResource($order),
            'payment' => $payment->toArray(),
        ], 201);
    }
}
