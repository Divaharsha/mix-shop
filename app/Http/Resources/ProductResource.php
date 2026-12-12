<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Translatable fields are returned as {"en": .., "ta": ..} so the Vue app can
 * switch language instantly without refetching.
 *
 * @mixin \App\Models\Product
 */
class ProductResource extends JsonResource
{
    /** Product ids in the current user's wishlist (set by the controller). */
    public static array $wishlistIds = [];

    public function toArray(Request $request): array
    {
        $variants = $this->relationLoaded('variants') ? $this->variants->where('is_active', true) : collect();
        if ($request->user()?->isAdmin() && $this->relationLoaded('variants')) {
            $variants = $this->variants;
        }
        $cheapest = $variants->sortBy('price')->first();

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'ingredients' => $this->ingredients ?? [],
            'how_to_use' => $this->how_to_use,
            'image_url' => $this->imageUrl(),
            'is_active' => $this->is_active,
            'is_featured' => $this->is_featured,
            'avg_rating' => round((float) $this->avg_rating, 1),
            'rating_count' => $this->rating_count,
            'price_from' => $cheapest ? (float) $cheapest->price : null,
            'mrp_from' => $cheapest?->mrp ? (float) $cheapest->mrp : null,
            'in_stock' => $variants->contains(fn ($v) => $v->is_active && $v->stock > 0),
            'is_wishlisted' => in_array($this->id, self::$wishlistIds, true),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'category_id' => $this->category_id,
            'variants' => VariantResource::collection($variants->values()),
            'created_at' => $this->created_at?->toIso8601String(),
            // QR details are only needed in the admin panel for printing pack stickers.
            $this->mergeWhen((bool) $request->user()?->isAdmin() && $this->qr_token, fn () => [
                'qr_token' => $this->qr_token,
                'qr_url' => $this->qrUrl(),
            ]),
        ];
    }
}
