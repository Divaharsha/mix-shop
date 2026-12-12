<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Applies catalog query-string filters: ?search=&category=&min_price=&max_price=&rating=&sort=
 * Each filter is a small method, so new filters are one method away.
 */
class ProductFilter
{
    public const SORTS = ['featured', 'newest', 'price_asc', 'price_desc', 'rating', 'name'];

    private const PRICE_SUBQUERY = '(select min(price) from product_variants where product_variants.product_id = products.id and product_variants.is_active = 1)';

    public function __construct(private readonly Request $request) {}

    public function apply(Builder $query): Builder
    {
        foreach (['search', 'category', 'min_price', 'max_price', 'rating', 'sort'] as $filter) {
            $value = $this->request->query($filter);
            if ($value !== null && $value !== '') {
                $this->{lcfirst(str_replace('_', '', ucwords($filter, '_')))}($query, $value);
            }
        }
        if (! $this->request->filled('sort')) {
            $this->sort($query, 'featured');
        }

        return $query;
    }

    private function search(Builder $query, string $term): void
    {
        $like = '%'.str_replace(['%', '_'], '', mb_substr(trim($term), 0, 100)).'%';
        $query->where(fn (Builder $q) => $q
            ->where('name', 'like', $like)
            ->orWhere('short_description', 'like', $like)
            ->orWhere('ingredients', 'like', $like));
    }

    private function category(Builder $query, string $slug): void
    {
        $query->whereHas('category', fn (Builder $q) => $q->where('slug', $slug));
    }

    private function minPrice(Builder $query, string $value): void
    {
        if (is_numeric($value)) {
            $query->whereRaw(self::PRICE_SUBQUERY.' >= ?', [(float) $value]);
        }
    }

    private function maxPrice(Builder $query, string $value): void
    {
        if (is_numeric($value)) {
            $query->whereRaw(self::PRICE_SUBQUERY.' <= ?', [(float) $value]);
        }
    }

    private function rating(Builder $query, string $value): void
    {
        if (is_numeric($value)) {
            $query->where('avg_rating', '>=', min(5, max(0, (float) $value)));
        }
    }

    private function sort(Builder $query, string $sort): void
    {
        match (in_array($sort, self::SORTS, true) ? $sort : 'featured') {
            'newest' => $query->latest('id'),
            'price_asc' => $query->orderByRaw(self::PRICE_SUBQUERY.' asc'),
            'price_desc' => $query->orderByRaw(self::PRICE_SUBQUERY.' desc'),
            'rating' => $query->orderByDesc('avg_rating')->orderByDesc('rating_count'),
            'name' => $query->orderBy('slug'),
            default => $query->orderByDesc('is_featured')->orderBy('id'),
        };
    }
}
