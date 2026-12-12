<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ratings & reviews. Only customers who received the product may review it
 * (one review per product, editable). Product rating aggregates are cached
 * on the products table for fast listing/sorting.
 */
class ReviewService
{
    public function hasPurchased(User $user, Product $product): bool
    {
        return $user->orders()
            ->where('status', OrderStatus::Delivered)
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->exists();
    }

    public function save(User $user, Product $product, array $data): Review
    {
        if (! $this->hasPurchased($user, $product)) {
            throw ValidationException::withMessages(['rating' => __('messages.review.not_purchased')]);
        }

        return DB::transaction(function () use ($user, $product, $data) {
            $review = Review::updateOrCreate(
                ['user_id' => $user->id, 'product_id' => $product->id],
                [
                    'rating' => $data['rating'],
                    'title' => $data['title'] ?? null,
                    'comment' => $data['comment'] ?? null,
                    'is_approved' => true,
                ],
            );
            $this->refreshAggregate($product);

            return $review;
        });
    }

    public function setApproval(Review $review, bool $approved): Review
    {
        $review->update(['is_approved' => $approved]);
        $this->refreshAggregate($review->product);

        return $review;
    }

    public function delete(Review $review): void
    {
        $product = $review->product;
        $review->delete();
        $this->refreshAggregate($product);
    }

    public function refreshAggregate(Product $product): void
    {
        $stats = $product->reviews()->approved()
            ->selectRaw('COUNT(*) as cnt, COALESCE(AVG(rating), 0) as avg')
            ->first();

        $product->forceFill([
            'rating_count' => (int) $stats->cnt,
            'avg_rating' => round((float) $stats->avg, 2),
        ])->saveQuietly();
    }

    /** Count of approved reviews per star, 5 → 1. */
    public function breakdown(Product $product): array
    {
        $counts = $product->reviews()->approved()
            ->selectRaw('rating, COUNT(*) as cnt')->groupBy('rating')
            ->pluck('cnt', 'rating');

        return collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)])->all();
    }
}
