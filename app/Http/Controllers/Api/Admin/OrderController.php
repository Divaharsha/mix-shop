<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', Rule::in(OrderStatus::values())],
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $orders = Order::with('user')->withCount('items')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->input('search').'%';
                $q->where(fn ($w) => $w->where('order_number', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term)));
            })
            ->when($request->filled('from'), fn ($q) => $q->whereDate('placed_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('placed_at', '<=', $request->input('to')))
            ->latest('id')
            ->paginate(15)->withQueryString();

        return OrderResource::collection($orders);
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load(['user', 'items.product', 'statusHistory']));
    }

    public function updateStatus(OrderStatusRequest $request, Order $order, OrderService $orders): OrderResource
    {
        $order = $orders->changeStatus(
            $order,
            OrderStatus::from($request->input('status')),
            $request->user(),
            $request->input('note'),
        );

        return (new OrderResource($order->load(['user', 'items.product', 'statusHistory'])))
            ->additional(['message' => __('messages.admin.status_updated')]);
    }
}
