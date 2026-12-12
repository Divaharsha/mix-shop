<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'sku', 'label', 'price', 'mrp', 'stock', 'is_active', 'sort_order'];

    protected $casts = [
        'price' => 'decimal:2',
        'mrp' => 'decimal:2',
        'stock' => 'integer',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** Purchasable means the variant, its product and its category are all live. */
    public function isPurchasable(): bool
    {
        $product = $this->product;

        return $this->is_active
            && $product && ! $product->trashed() && $product->is_active
            && $product->category?->is_active;
    }
}
