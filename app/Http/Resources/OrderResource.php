<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'order_number' => $this->order_number,
            'status' => $this->status->value,
            'payment_method' => $this->payment_method->value,
            'payment_status' => $this->payment_status->value,
            'payment_reference' => $this->payment_reference,
            'payment_note' => $this->payment_note,
            'payment_verified_at' => $this->payment_verified_at?->toIso8601String(),
            'has_payment_proof' => $this->hasPaymentProof(),
            'payment_gateway' => $this->payment_gateway,
            'can_pay' => $this->canPayOnline(),
            'refund_reference' => $this->refund_reference,
            'refunded_at' => $this->refunded_at?->toIso8601String(),
            $this->mergeWhen((bool) $request->user()?->isAdmin(), fn () => [
                'payment_actions' => $this->paymentActions(),
                // Only on the detail view (items loaded) to avoid a query per row in lists.
                'similar_payments' => $this->when($this->relationLoaded('items'), fn () => $this->similarPayments()),
            ]),
            'subtotal' => (float) $this->subtotal,
            'shipping_fee' => $this->shipping_fee === null ? null : (float) $this->shipping_fee, // null = varies by location
            'total' => (float) $this->total,
            'shipping_address' => $this->shipping_address,
            'notes' => $this->notes,
            'cancel_reason' => $this->cancel_reason,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'can_cancel' => $this->status->isCancellableByCustomer(),
            'next_statuses' => array_map(fn ($s) => $s->value, $this->status->nextAllowed()),
            'items_count' => $this->whenCounted('items'),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_slug' => $item->product?->slug,
                'image_url' => $item->product?->imageUrl(),
                'product_name' => $item->product_name,
                'variant_label' => $item->variant_label,
                'sku' => $item->sku,
                'unit_price' => (float) $item->unit_price,
                'quantity' => $item->quantity,
                'line_total' => (float) $item->line_total,
            ])),
            'history' => $this->whenLoaded('statusHistory', fn () => $this->statusHistory->map(fn ($h) => [
                'status' => $h->status->value,
                'note' => $h->note,
                'at' => $h->created_at?->toIso8601String(),
            ])),
            'customer' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
            ]),
        ];
    }
}
