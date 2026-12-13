<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\ReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Product;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    /** Reviews written by the signed-in customer. */
    public function mine(Request $request): AnonymousResourceCollection
    {
        return ReviewResource::collection(
            $request->user()->reviews()->with(['product', 'user'])->latest()->paginate(10)
        );
    }

    public function store(ReviewRequest $request, Product $product): JsonResponse
    {
        $review = $this->reviews->save($request->user(), $product, $request->validated());

        return response()->json([
            'message' => __('messages.review.saved'),
            'data' => new ReviewResource($review->load('user')),
        ], 201);
    }
}
