<?php

namespace App\Services\Admin;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Creates/updates products together with their variants in one transaction.
 */
class ProductAdminService
{
    private const PRODUCT_FIELDS = [
        'category_id', 'name', 'slug', 'short_description', 'description',
        'ingredients', 'how_to_use', 'is_active', 'is_featured',
    ];

    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $product = Product::create(Arr::only($data, self::PRODUCT_FIELDS));
            $this->syncVariants($product, $data['variants']);

            return $product->load(['category', 'variants']);
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $product->update(Arr::only($data, self::PRODUCT_FIELDS));
            $this->syncVariants($product, $data['variants']);

            return $product->load(['category', 'variants']);
        });
    }

    public function replaceImage(Product $product, UploadedFile $file): Product
    {
        $old = $product->image;
        $path = $file->store('products', 'public');
        $product->update(['image' => $path]);

        if ($old && ! str_starts_with($old, '/') && ! str_starts_with($old, 'http')) {
            Storage::disk('public')->delete($old);
        }

        return $product;
    }

    /** Upsert submitted variants; delete the ones removed in the form. */
    private function syncVariants(Product $product, array $variants): void
    {
        $keep = [];
        foreach (array_values($variants) as $index => $row) {
            $attributes = [
                'sku' => strtoupper($row['sku']),
                'label' => $row['label'],
                'price' => $row['price'],
                'mrp' => $row['mrp'] ?? null,
                'stock' => $row['stock'],
                'is_active' => $row['is_active'] ?? true,
                'sort_order' => $index,
            ];
            $variant = ! empty($row['id'])
                ? tap($product->variants()->findOrFail($row['id']))->update($attributes)
                : $product->variants()->create($attributes);
            $keep[] = $variant->id;
        }
        $product->variants()->whereNotIn('id', $keep)->delete();
    }
}
