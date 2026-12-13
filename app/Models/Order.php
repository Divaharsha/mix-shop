<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number', 'user_id', 'status', 'payment_method', 'payment_status', 'payment_reference',
        'subtotal', 'shipping_fee', 'total', 'shipping_address', 'notes', 'cancel_reason',
        'placed_at', 'delivered_at',
        'payment_proof', 'payment_proof_hash', 'payment_note', 'payment_verified_at', 'payment_verified_by',
        'payment_gateway', 'gateway_order_id', 'refund_reference', 'refunded_at',
    ];

    protected $hidden = ['payment_proof', 'payment_proof_hash'];

    protected $casts = [
        'status' => OrderStatus::class,
        'payment_method' => PaymentMethod::class,
        'payment_status' => PaymentStatus::class,
        'subtotal' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'total' => 'decimal:2',
        'shipping_address' => 'array',
        'placed_at' => 'datetime',
        'delivered_at' => 'datetime',
        'payment_verified_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public const GATEWAY_MANUAL = 'manual';

    public const GATEWAY_RAZORPAY = 'razorpay';

    /** Disk holding UPI screenshots: private, never served directly. */
    public const PROOF_DISK = 'local';

    public function hasPaymentProof(): bool
    {
        return (bool) $this->payment_proof;
    }

    /**
     * What an admin may do with this order's UPI payment right now.
     *  manual:   approve / reject a screenshot, or record a refund made outside the site.
     *  razorpay: refund through Razorpay (normally automatic on cancel; this retries it).
     *
     * @return list<string> approve | reject | refund
     */
    public function paymentActions(): array
    {
        if ($this->payment_method !== PaymentMethod::Upi) {
            return [];
        }
        if ($this->payment_gateway === self::GATEWAY_RAZORPAY) {
            return $this->status === OrderStatus::Cancelled && $this->payment_status === PaymentStatus::Paid ? ['refund'] : [];
        }

        $actions = [];
        if ($this->payment_status === PaymentStatus::Verifying) {
            if ($this->status === OrderStatus::Pending) {
                $actions[] = 'approve';
            }
            $actions[] = 'reject';
        }
        if ($this->status === OrderStatus::Cancelled && in_array($this->payment_status, [PaymentStatus::Paid, PaymentStatus::Verifying], true)) {
            $actions[] = 'refund';
        }

        return $actions;
    }

    /** The customer can (re)open online payment: a Razorpay order that is still waiting for money. */
    public function canPayOnline(): bool
    {
        return $this->payment_gateway === self::GATEWAY_RAZORPAY
            && $this->status === OrderStatus::Pending
            && in_array($this->payment_status, [PaymentStatus::Pending, PaymentStatus::Failed], true);
    }

    /**
     * Other orders paid with the same screenshot or UPI reference — a hint for the
     * admin that a payment may be re-used.
     *
     * @return list<array{order_number: string, reason: string}>
     */
    public function similarPayments(): array
    {
        if (! $this->payment_proof_hash && ! $this->payment_reference) {
            return [];
        }

        return static::query()
            ->whereKeyNot($this->id)
            ->where(function ($q) {
                if ($this->payment_proof_hash) {
                    $q->orWhere('payment_proof_hash', $this->payment_proof_hash);
                }
                if ($this->payment_reference) {
                    $q->orWhere('payment_reference', $this->payment_reference);
                }
            })
            ->latest('id')->limit(10)
            ->get(['order_number', 'payment_proof_hash', 'payment_reference'])
            ->map(fn (Order $o) => [
                'order_number' => $o->order_number,
                'reason' => $this->payment_proof_hash && $o->payment_proof_hash === $this->payment_proof_hash ? 'screenshot' : 'reference',
            ])->all();
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_verified_by');
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->oldest('id');
    }
}
