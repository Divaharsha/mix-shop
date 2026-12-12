<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Payments\PaymentGatewayManager;
use App\Payments\PaymentResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Places orders from the cart and moves them through their lifecycle,
 * keeping stock and status history consistent.
 */
class OrderService
{
    public function __construct(
        private readonly CartService $cart,
        private readonly PaymentGatewayManager $payments,
        private readonly OrderNumberGenerator $numbers,
    ) {}

    /** @return array{0: Order, 1: PaymentResult} */
    public function place(User $user, Address $address, PaymentMethod $method, ?string $notes = null): array
    {
        $gateway = $this->payments->for($method);

        return DB::transaction(function () use ($user, $address, $gateway, $method, $notes) {
            $items = $this->cart->items($user);
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => __('messages.cart.empty')]);
            }
            if ($issues = $this->cart->issues($items)) {
                throw ValidationException::withMessages(['cart' => array_values($issues)]);
            }

            $totals = $this->cart->totals($items);
            if (! $gateway->isAvailable($totals->total)) {
                throw ValidationException::withMessages(['payment_method' => $gateway->unavailableReason($totals->total)]);
            }

            $order = Order::create([
                'order_number' => $this->numbers->generate(),
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'payment_method' => $method,
                'payment_status' => PaymentStatus::Pending,
                'subtotal' => $totals->subtotal,
                'shipping_fee' => $totals->shippingFee,
                'total' => $totals->total,
                'shipping_address' => $address->toSnapshot(),
                'notes' => $notes,
                'placed_at' => now(),
            ]);

            $items->each(fn (CartItem $item) => $this->addLine($order, $item));
            $this->recordHistory($order, OrderStatus::Pending, __('messages.order.placed'), $user);

            $result = $gateway->initiate($order);
            $order->update(['payment_status' => $result->status]);
            $this->cart->clear($user);

            return [$order->fresh(['items', 'statusHistory']), $result];
        });
    }

    public function cancelByCustomer(Order $order, User $customer, ?string $reason): Order
    {
        if (! $order->status->isCancellableByCustomer()) {
            throw ValidationException::withMessages(['status' => __('messages.order.cannot_cancel')]);
        }

        return $this->changeStatus($order, OrderStatus::Cancelled, $customer, $reason, $reason);
    }

    public function changeStatus(Order $order, OrderStatus $next, User $actor, ?string $note = null, ?string $cancelReason = null): Order
    {
        if (! $order->status->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'status' => __('messages.order.invalid_transition', ['from' => $order->status->value, 'to' => $next->value]),
            ]);
        }

        return DB::transaction(function () use ($order, $next, $actor, $note, $cancelReason) {
            $attributes = ['status' => $next];

            if ($next === OrderStatus::Cancelled) {
                $this->restock($order);
                $attributes['cancel_reason'] = $cancelReason ?? $note;
            }
            if ($next === OrderStatus::Delivered) {
                $attributes['delivered_at'] = now();
                if ($order->payment_method === PaymentMethod::Cod) {
                    $attributes['payment_status'] = PaymentStatus::Paid; // cash collected
                }
            }

            $order->update($attributes);
            $this->recordHistory($order, $next, $note, $actor);

            return $order->fresh(['items', 'statusHistory']);
        });
    }

    private function addLine(Order $order, CartItem $item): void
    {
        $variant = $item->variant;

        // Atomic, race-safe stock decrement (works on MySQL and SQLite).
        $updated = ProductVariant::whereKey($variant->id)
            ->where('stock', '>=', $item->quantity)
            ->decrement('stock', $item->quantity);

        if ($updated === 0) {
            throw ValidationException::withMessages(['cart' => __('messages.cart.stock_changed', ['name' => $variant->product->translate('name')])]);
        }

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => $variant->price,
            'quantity' => $item->quantity,
            'line_total' => round((float) $variant->price * $item->quantity, 2),
        ]);
    }

    private function restock(Order $order): void
    {
        foreach ($order->items as $line) {
            if ($line->product_variant_id) {
                ProductVariant::whereKey($line->product_variant_id)->increment('stock', $line->quantity);
            }
        }
    }

    private function recordHistory(Order $order, OrderStatus $status, ?string $note, ?User $actor): void
    {
        $order->statusHistory()->create([
            'status' => $status,
            'note' => $note,
            'changed_by' => $actor?->id,
        ]);
    }
}
