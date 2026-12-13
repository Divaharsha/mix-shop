<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Concerns\ServesPaymentProof;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStatusRequest;
use App\Http\Requests\Admin\PaymentReviewRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    use ServesPaymentProof;

    private const DETAIL_RELATIONS = ['user', 'items.product', 'statusHistory'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', Rule::in(OrderStatus::values())],
            'payment_status' => ['nullable', Rule::in(PaymentStatus::values())],
            'search' => ['nullable', 'string', 'max:100'],
            'customer_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $orders = Order::with('user')->withCount('items')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->input('payment_status')))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('user_id', $request->integer('customer_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->input('search').'%';
                $q->where(fn ($w) => $w->where('order_number', 'like', $term)
                    ->orWhere('payment_reference', 'like', $term)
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
        return new OrderResource($order->load(self::DETAIL_RELATIONS));
    }

    public function updateStatus(OrderStatusRequest $request, Order $order, OrderService $orders): OrderResource
    {
        $order = $orders->changeStatus(
            $order,
            OrderStatus::from($request->input('status')),
            $request->user(),
            $request->input('note'),
        );

        return (new OrderResource($order->load(self::DETAIL_RELATIONS)))
            ->additional(['message' => __('messages.admin.status_updated')]);
    }

    public function paymentProof(Order $order): StreamedResponse
    {
        return $this->paymentProofResponse($order);
    }

    /** Accept / reject a UPI screenshot, or record that a cancelled order was refunded. */
    public function reviewPayment(PaymentReviewRequest $request, Order $order, OrderService $orders): OrderResource
    {
        $action = $request->input('action');
        $order = $orders->reviewPayment($order, $action, $request->user(), $request->input('note'));

        return (new OrderResource($order->load(self::DETAIL_RELATIONS)))
            ->additional(['message' => __('messages.payment.reviewed_'.$action)]);
    }
}
