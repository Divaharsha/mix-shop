<?php

namespace App\Http\Controllers\Api;

use App\Filters\ProductFilter;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ReviewResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Services\ReviewService;
use App\Payments\PaymentGatewayManager;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends Controller
{
    public function settings(SettingService $settings, PaymentGatewayManager $payments): JsonResponse
    {
        $upi = $payments->upiDriver(); // null = coming soon

        return response()->json(['data' => $settings->publicSettings() + [
            'upi_enabled' => $upi !== null,
            'upi_driver' => $upi,
        ]]);
    }

    public function categories(): AnonymousResourceCollection
    {
        $activeProducts = fn ($q) => $q->where('is_active', true);

        // Hide categories with nothing purchasable yet (e.g. oil before it is priced).
        $categories = Category::active()->ordered()
            ->whereHas('products', $activeProducts)
            ->withCount(['products' => $activeProducts])
            ->get();

        return CategoryResource::collection($categories);
    }

    /** Home page payload in one round trip. */
    public function home(Request $request): JsonResponse
    {
        $this->primeWishlist($request);
        $base = fn () => Product::active()->with(['category', 'variants']);

        return response()->json([
            'featured' => ProductResource::collection($base()->where('is_featured', true)->orderBy('id')->limit(8)->get()),
            'top_rated' => ProductResource::collection($base()->where('rating_count', '>', 0)->orderByDesc('avg_rating')->limit(4)->get()),
            'testimonials' => ReviewResource::collection(
                Review::approved()->where('rating', '>=', 4)->whereNotNull('comment')
                    ->with(['user', 'product'])->latest()->limit(6)->get()
            ),
        ]);
    }

    public function products(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'rating' => ['nullable', 'numeric', 'between:0,5'],
            'sort' => ['nullable', 'in:'.implode(',', ProductFilter::SORTS)],
            'per_page' => ['nullable', 'integer', 'between:4,48'],
        ]);
        $this->primeWishlist($request);

        $query = (new ProductFilter($request))->apply(Product::active()->with(['category', 'variants']));

        return ProductResource::collection($query->paginate($request->integer('per_page', 12))->withQueryString());
    }

    /**
     * Details page. Hidden or discontinued products are still shown (e.g. when a customer scans
     * the QR on an old pack) but flagged `available: false`, so the page offers no ordering.
     */
    public function product(Request $request, string $slug, ReviewService $reviews): JsonResponse
    {
        $product = $this->findForDetails($slug)->load(['category', 'variants']);
        $available = $this->isAvailable($product);
        $this->primeWishlist($request);
        $user = $request->user('sanctum');

        $related = Product::active()->with(['category', 'variants'])
            ->where('category_id', $product->category_id)->whereKeyNot($product->id)
            ->limit(4)->get();

        return response()->json([
            'data' => new ProductResource($product),
            'available' => $available,
            'related' => ProductResource::collection($related),
            'rating_breakdown' => $reviews->breakdown($product),
            'can_review' => $available && $user ? $reviews->hasPurchased($user, $product) : false,
            'my_review' => $user ? $product->reviews()->where('user_id', $user->id)->first()?->only(['rating', 'title', 'comment']) : null,
        ]);
    }

    public function reviews(string $slug): AnonymousResourceCollection
    {
        $product = $this->findForDetails($slug);

        return ReviewResource::collection(
            $product->reviews()->approved()->with('user')->latest()->paginate(5)
        );
    }

    /** Any product that ever existed under this slug (live first), for its details page. */
    private function findForDetails(string $slug): Product
    {
        return Product::withTrashed()->where('slug', $slug)->orderBy('deleted_at')->firstOrFail();
    }

    private function isAvailable(Product $product): bool
    {
        return ! $product->trashed() && Product::active()->whereKey($product->id)->exists();
    }
}
