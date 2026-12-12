<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', 'in:approved,hidden'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ]);

        return ReviewResource::collection(
            Review::with(['user', 'product'])
                ->when($request->input('status') === 'approved', fn ($q) => $q->where('is_approved', true))
                ->when($request->input('status') === 'hidden', fn ($q) => $q->where('is_approved', false))
                ->when($request->filled('rating'), fn ($q) => $q->where('rating', $request->integer('rating')))
                ->latest('id')->paginate(15)->withQueryString()
        );
    }

    public function toggle(Review $review): ReviewResource
    {
        $review = $this->reviews->setApproval($review, ! $review->is_approved);

        return (new ReviewResource($review->load(['user', 'product'])))->additional(['message' => __('messages.admin.saved')]);
    }

    public function destroy(Review $review): JsonResponse
    {
        $this->reviews->delete($review);

        return $this->message(__('messages.admin.deleted'));
    }
}
