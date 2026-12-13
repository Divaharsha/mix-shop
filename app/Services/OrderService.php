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
use App\Payments\Contracts\RefundsPayments;
use App\Payments\Gateways\RazorpayUpiGateway;
use App\Payments\PaymentException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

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

    /**
     * @param  array<string, mixed>  $paymentInput  method-specific fields, e.g. the UPI screenshot
     * @return array{0: Order, 1: PaymentResult}
     */
    public function place(User $user, Address $address, PaymentMethod $method, ?string $notes = null, array $paymentInput = []): array
    {
        try {
            return $this->placeInTransaction($user, $address, $method, $notes, $paymentInput);
        } catch (Throwable $e) {
            // The order row was rolled back: don't leave an orphaned screenshot behind.
            if ($this->storedProof) {
                Storage::disk(Order::PROOF_DISK)->delete($this->storedProof);
            }
            throw $e;
        } finally {
            $this->storedProof = null;
        }
    }

    private ?string $storedProof = null;

    /** @return array{0: Order, 1: PaymentResult} */
    private function placeInTransaction(User $user, Address $address, PaymentMethod $method, ?string $notes, array $paymentInput): array
    {
        $gateway = $this->payments->active($method)
            ?? throw ValidationException::withMessages(['payment_method' => __('messages.payment.upi_coming_soon')]);

        return DB::transaction(function () use ($user, $address, $gateway, $method, $notes, $paymentInput) {
            $items = $this->cart->items($user);
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => __('messages.cart.empty')]);
            }
            if ($issues = $this->cart->issues($items)) {
                throw ValidationException::withMessages(['cart' => array_values($issues)]);
            }

            $totals = $this->cart->totals($items);
            if (! $gateway->isAvailable($totals->total, $address)) {
                throw ValidationException::withMessages(['payment_method' => $gateway->unavailableReason($totals->total, $address)]);
            }

            $order = Order::create([
                'order_number' => $this->numbers->generate(),
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'payment_method' => $method,
                'payment_gateway' => $gateway->key(),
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

            $result = $gateway->initiate($order, $paymentInput);
            $this->storedProof = $order->payment_proof;
            $order->update(['payment_status' => $result->status]);
            $this->cart->clear($user);

            return [$order->fresh(['items', 'statusHistory']), $result];
        });
    }

    /**
     * Admin decision on a manual UPI payment.
     *  approve: money received → payment paid, order confirmed.
     *  reject:  not received / wrong amount → payment failed, order cancelled, stock returned.
     *  refund:  a cancelled order's money was sent back → payment refunded.
     */
    public function reviewPayment(Order $order, string $action, User $admin, ?string $note = null): Order
    {
        if (! in_array($action, $order->paymentActions(), true)) {
            throw ValidationException::withMessages(['action' => __('messages.payment.action_not_allowed')]);
        }

        // Online gateways send the money back themselves.
        if ($action === 'refund' && $this->payments->byKey($order->payment_gateway) instanceof RefundsPayments) {
            try {
                return $this->refundOnline($order, $admin, $note);
            } catch (PaymentException $e) {
                Log::error('Refund failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
                throw ValidationException::withMessages(['action' => __('messages.payment.refund_failed')]);
            }
        }

        return DB::transaction(function () use ($order, $action, $admin, $note) {
            $order->update([
                'payment_status' => match ($action) {
                    'approve' => PaymentStatus::Paid,
                    'reject' => PaymentStatus::Failed,
                    'refund' => PaymentStatus::Refunded,
                },
                'payment_note' => $note,
                'payment_verified_at' => now(),
                'payment_verified_by' => $admin->id,
            ]);

            $historyNote = __('messages.payment.history_'.$action).($note ? ' — '.$note : '');

            if ($action === 'approve') {
                return $this->changeStatus($order, OrderStatus::Confirmed, $admin, $historyNote);
            }
            if ($action === 'reject' && $order->status !== OrderStatus::Cancelled) {
                return $this->changeStatus($order, OrderStatus::Cancelled, $admin, $historyNote, $note);
            }
            $this->recordHistory($order, $order->status, $historyNote, $admin);

            return $order->fresh(['items', 'statusHistory']);
        });
    }

    public function cancelByCustomer(Order $order, User $customer, ?string $reason): Order
    {
        if (! $order->status->isCancellableByCustomer()) {
            throw ValidationException::withMessages(['status' => __('messages.order.cannot_cancel')]);
        }

        return $this->changeStatus($order, OrderStatus::Cancelled, $customer, $reason, $reason);
    }

    public function changeStatus(Order $order, OrderStatus $next, ?User $actor, ?string $note = null, ?string $cancelReason = null): Order
    {
        // A UPI order may only go ahead once someone has seen the money arrive.
        if ($next !== OrderStatus::Cancelled && $order->payment_method === PaymentMethod::Upi && $order->payment_status !== PaymentStatus::Paid) {
            throw ValidationException::withMessages(['status' => __('messages.payment.verify_first')]);
        }
        if (! $order->status->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'status' => __('messages.order.invalid_transition', ['from' => $order->status->value, 'to' => $next->value]),
            ]);
        }

        $order = DB::transaction(function () use ($order, $next, $actor, $note, $cancelReason) {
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

        if ($next === OrderStatus::Cancelled) {
            $order = $this->autoRefund($order, $actor);
        }

        return $order;
    }

    /**
     * An online payment arrived (Checkout callback, webhook or the expiry check).
     * Safe to call more than once for the same payment.
     */
    public function markPaidOnline(Order $order, string $paymentId, ?User $actor = null): Order
    {
        $order = DB::transaction(function () use ($order, $paymentId, $actor) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (in_array($order->payment_status, [PaymentStatus::Paid, PaymentStatus::Refunded], true)) {
                return $order; // already handled
            }

            // Money verified by the gateway = same as an admin approving a manual UPI payment.
            $order->update([
                'payment_status' => PaymentStatus::Paid,
                'payment_reference' => $paymentId,
                'payment_verified_at' => now(),
            ] + ($order->status === OrderStatus::Pending ? ['status' => OrderStatus::Confirmed] : []));
            $this->recordHistory($order, $order->status, __('messages.payment.history_paid_online', ['id' => $paymentId]), $actor);

            return $order;
        });

        // Money for an order that was already cancelled (e.g. expired while the shopper paid): send it back.
        if ($order->status === OrderStatus::Cancelled) {
            $order = $this->autoRefund($order, $actor);
        }

        return $order->fresh(['items', 'statusHistory']);
    }

    /** Full refund through the order's gateway. @throws PaymentException */
    public function refundOnline(Order $order, ?User $actor = null, ?string $note = null): Order
    {
        $gateway = $this->payments->byKey($order->payment_gateway);
        if (! $gateway instanceof RefundsPayments || $order->payment_status !== PaymentStatus::Paid) {
            throw ValidationException::withMessages(['action' => __('messages.payment.action_not_allowed')]);
        }

        $refundId = $gateway->refund($order, $note ?? $order->cancel_reason);

        return DB::transaction(function () use ($order, $refundId, $actor, $note) {
            $order->update([
                'payment_status' => PaymentStatus::Refunded,
                'refund_reference' => $refundId,
                'refunded_at' => now(),
                'payment_note' => $note ?? $order->payment_note,
            ]);
            $this->recordHistory($order, $order->status, __('messages.payment.history_refund_online', ['id' => $refundId]), $actor);

            return $order->fresh(['items', 'statusHistory']);
        });
    }

    /** Called by the gateway webhook when a refund it reported earlier failed. */
    public function markRefundFailed(Order $order, string $reason): Order
    {
        if ($order->payment_status !== PaymentStatus::Refunded) {
            return $order;
        }
        $order->update(['payment_status' => PaymentStatus::Paid, 'payment_note' => $reason]);
        $this->recordHistory($order, $order->status, __('messages.payment.history_refund_failed').' — '.$reason, null);

        return $order->fresh(['items', 'statusHistory']);
    }

    /**
     * Cancel online orders whose payment never arrived and return their stock. Before
     * cancelling, ask the gateway once more in case its webhook was missed.
     *
     * @return int number of orders cancelled
     */
    public function expireUnpaidOnlineOrders(int $olderThanMinutes): int
    {
        $count = 0;
        Order::where('payment_gateway', Order::GATEWAY_RAZORPAY)
            ->whereIn('payment_status', [PaymentStatus::Pending->value, PaymentStatus::Failed->value])
            ->where('status', OrderStatus::Pending->value)
            ->where('placed_at', '<', now()->subMinutes($olderThanMinutes))
            ->orderBy('id')
            ->each(function (Order $order) use (&$count) {
                $gateway = $this->payments->byKey($order->payment_gateway);
                try {
                    $paid = $gateway instanceof RazorpayUpiGateway ? $gateway->findCapturedPaymentId($order) : null;
                } catch (PaymentException $e) {
                    Log::warning('Could not check payment before expiry; will retry', ['order' => $order->order_number, 'error' => $e->getMessage()]);

                    return;
                }
                if ($paid) {
                    $this->markPaidOnline($order, $paid);

                    return;
                }
                $order->update(['payment_status' => PaymentStatus::Failed]);
                $this->changeStatus($order->fresh(), OrderStatus::Cancelled, null, __('messages.payment.expired'), __('messages.payment.expired'));
                $count++;
            });

        return $count;
    }

    /** Refund automatically when a paid online order is cancelled; never blocks the cancellation. */
    private function autoRefund(Order $order, ?User $actor): Order
    {
        if ($order->payment_status !== PaymentStatus::Paid || ! $this->payments->byKey($order->payment_gateway) instanceof RefundsPayments) {
            return $order;
        }

        try {
            return $this->refundOnline($order, $actor);
        } catch (PaymentException $e) {
            Log::error('Automatic refund failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
            $this->recordHistory($order, $order->status, __('messages.payment.history_refund_failed'), null);

            return $order->fresh(['items', 'statusHistory']);
        }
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
