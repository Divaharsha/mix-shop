<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CartItemRequest;
use App\Http\Requests\Shop\CartMergeRequest;
use App\Http\Resources\CartItemResource;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(Request $request): JsonResponse
    {
        return $this->cartResponse($request);
    }

    public function store(CartItemRequest $request): JsonResponse
    {
        $this->cart->add($request->user(), $request->integer('variant_id'), $request->integer('quantity'));

        return $this->cartResponse($request, __('messages.cart.added'));
    }

    public function update(CartItemRequest $request): JsonResponse
    {
        $this->cart->update($request->user(), $request->integer('variant_id'), $request->integer('quantity'));

        return $this->cartResponse($request);
    }

    public function destroy(Request $request, int $variantId): JsonResponse
    {
        $this->cart->remove($request->user(), $variantId);

        return $this->cartResponse($request, __('messages.cart.removed'));
    }

    public function merge(CartMergeRequest $request): JsonResponse
    {
        $this->cart->merge($request->user(), $request->validated('items'));

        return $this->cartResponse($request);
    }

    private function cartResponse(Request $request, ?string $message = null): JsonResponse
    {
        $items = $this->cart->items($request->user());
        CartItemResource::$issues = $this->cart->issues($items);

        return response()->json([
            'message' => $message,
            'items' => CartItemResource::collection($items),
            'totals' => $this->cart->totals($items)->toArray(),
            'has_issues' => CartItemResource::$issues !== [],
        ]);
    }
}
