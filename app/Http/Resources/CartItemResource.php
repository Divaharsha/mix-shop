<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\CartItem */
class CartItemResource extends JsonResource
{
    /** variant id => issue text, set by the controller. */
    public static array $issues = [];

    public function toArray(Request $request): array
    {
        $variant = $this->variant;
        $product = $variant->product;

        return [
            'variant_id' => $variant->id,
            'quantity' => $this->quantity,
            'line_total' => round((float) $variant->price * $this->quantity, 2),
            'issue' => self::$issues[$variant->id] ?? null,
            'variant' => new VariantResource($variant),
            'product' => [
                'id' => $product->id,
                'slug' => $product->slug,
                'name' => $product->name,
                'image_url' => $product->imageUrl(),
                'category_slug' => $product->category?->slug,
            ],
        ];
    }
}
