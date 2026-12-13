<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WishlistController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->primeWishlist($request);

        return ProductResource::collection(
            $request->user()->wishlistProducts()->active()->with(['category', 'variants'])
                ->orderByPivot('created_at', 'desc')->paginate(12)
        );
    }

    public function ids(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->wishlistProducts()->pluck('products.id')]);
    }

    /** Add if missing, remove if present. */
    public function toggle(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->is_active, 404);
        $result = $request->user()->wishlistProducts()->toggle($product->id);
        $added = ! empty($result['attached']);

        return $this->message(
            $added ? __('messages.wishlist.added') : __('messages.wishlist.removed'),
            extra: ['wishlisted' => $added],
        );
    }
}
