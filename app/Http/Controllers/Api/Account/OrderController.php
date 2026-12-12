<?php

namespace App\Http\Controllers\Api\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CancelOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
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

    public function cancel(CancelOrderRequest $request, Order $order, OrderService $orders): OrderResource
    {
        Gate::authorize('cancel', $order);
        $order = $orders->cancelByCustomer($order, $request->user(), $request->input('reason'));

        return (new OrderResource($order->load(['items.product', 'statusHistory'])))
            ->additional(['message' => __('messages.order.cancelled')]);
    }
}
