<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImageUploadRequest;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\Admin\ProductAdminService;
use App\Services\ProductQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function __construct(private readonly ProductAdminService $products) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:active,inactive,low_stock'],
        ]);
        ProductResource::$wishlistIds = [];

        $query = Product::with(['category', 'variants'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->input('search').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('slug', 'like', $term)
                    ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $term)));
            })
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->input('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->input('status') === 'low_stock', fn ($q) => $q->whereHas('variants', fn ($v) => $v->where('stock', '<=', 10)))
            ->latest('id');

        return ProductResource::collection($query->paginate(15)->withQueryString());
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load(['category', 'variants']));
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $product = $this->products->create($request->validated());

        return (new ProductResource($product))->additional(['message' => __('messages.admin.saved')])
            ->response()->setStatusCode(201);
    }

    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $product = $this->products->update($product, $request->validated());

        return (new ProductResource($product))->additional(['message' => __('messages.admin.saved')]);
    }

    public function image(ImageUploadRequest $request, Product $product): ProductResource
    {
        $product = $this->products->replaceImage($product, $request->file('image'));

        return (new ProductResource($product->load(['category', 'variants'])))->additional(['message' => __('messages.admin.saved')]);
    }

    /** Download the product's QR code (svg|png) for printing on the physical pack. */
    public function qr(Request $request, Product $product, ProductQrService $qr): Response
    {
        $format = $request->validate(['format' => ['nullable', Rule::in(ProductQrService::FORMATS)]])['format'] ?? 'svg';

        return response($qr->render($product, $format), 200, [
            'Content-Type' => $qr->mimeType($format),
            'Content-Disposition' => 'attachment; filename="'.$qr->filename($product, $format).'"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** Soft delete keeps order history intact. */
    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return $this->message(__('messages.admin.deleted'));
    }
}
