<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Tell ProductResource which products are in the signed-in user's wishlist. */
    protected function primeWishlist(Request $request): void
    {
        $user = $request->user('sanctum');
        ProductResource::$wishlistIds = $user
            ? $user->wishlistProducts()->pluck('products.id')->all()
            : [];
    }

    protected function message(string $message, int $status = 200, array $extra = []): JsonResponse
    {
        return response()->json(['message' => $message] + $extra, $status);
    }
}
