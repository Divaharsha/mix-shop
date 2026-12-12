<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\TranslatableRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    use TranslatableRules;

    protected function prepareForValidation(): void
    {
        $slug = $this->slug ?: data_get($this->name, 'en');
        $this->merge(['slug' => Str::slug((string) $slug)]);
    }

    public function rules(): array
    {
        $product = $this->route('product');

        $rules = [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'slug' => ['required', 'string', 'max:150', Rule::unique('products', 'slug')->ignore($product?->id)],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'ingredients' => ['nullable', 'array', 'max:40'],
            'ingredients.*.en' => ['required', 'string', 'max:100'],
            'ingredients.*.ta' => ['nullable', 'string', 'max:100'],
            'variants' => ['required', 'array', 'min:1', 'max:10'],
            'variants.*.id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')->where('product_id', $product?->id ?? 0)],
            'variants.*.label' => ['required', 'string', 'max:50', 'distinct'],
            'variants.*.sku' => ['required', 'string', 'max:60', 'alpha_dash', 'distinct'],
            'variants.*.price' => ['required', 'numeric', 'min:1', 'max:100000'],
            'variants.*.mrp' => ['nullable', 'numeric', 'max:100000'],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'variants.*.is_active' => ['boolean'],
        ];

        // SKUs must be unique across products, ignoring the variant's own row.
        foreach ((array) $this->input('variants', []) as $i => $variant) {
            $rules["variants.{$i}.sku"][] = Rule::unique('product_variants', 'sku')->ignore($variant['id'] ?? null);
            $rules["variants.{$i}.mrp"][] = 'gte:variants.'.$i.'.price';
        }

        return array_merge(
            $rules,
            $this->translatable('name', required: true, max: 150, tamilRequired: true),
            $this->translatable('short_description', max: 300),
            $this->translatable('description', max: 5000),
            $this->translatable('how_to_use', max: 3000),
        );
    }

    public function attributes(): array
    {
        return array_merge(
            $this->translatableAttributes('name', 'Product name'),
            $this->translatableAttributes('how_to_use', 'How to use'),
            ['variants.*.label' => 'pack size', 'variants.*.sku' => 'SKU', 'variants.*.price' => 'price', 'variants.*.mrp' => 'MRP', 'variants.*.stock' => 'stock'],
        );
    }
}
