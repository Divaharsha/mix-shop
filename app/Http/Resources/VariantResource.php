<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ProductVariant */
class VariantResource extends JsonResource
{
    public const LOW_STOCK = 10;

    public function toArray(Request $request): array
    {
        $isAdmin = (bool) $request->user()?->isAdmin();

        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'label' => $this->label,
            'price' => (float) $this->price,
            'mrp' => $this->mrp !== null ? (float) $this->mrp : null,
            'in_stock' => $this->stock > 0,
            // Shoppers only see an exact count when it is running low.
            'stock' => $isAdmin || $this->stock <= self::LOW_STOCK ? $this->stock : null,
            'is_active' => $this->is_active,
        ];
    }
}
