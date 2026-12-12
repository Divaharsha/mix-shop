<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $customers = User::where('role', UserRole::Customer)
            ->withCount('orders')
            ->withSum(['orders' => fn ($q) => $q->where('status', '!=', OrderStatus::Cancelled)], 'total')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->input('search').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->latest('id')->paginate(15)->withQueryString();

        return UserResource::collection($customers);
    }

    public function show(User $customer): JsonResponse
    {
        abort_unless($customer->role === UserRole::Customer, 404);

        return response()->json([
            'data' => new UserResource($customer->loadCount('orders')),
            'addresses' => AddressResource::collection($customer->addresses),
            'orders' => OrderResource::collection($customer->orders()->withCount('items')->latest('id')->limit(20)->get()),
        ]);
    }

    public function toggleActive(User $customer): JsonResponse
    {
        abort_unless($customer->role === UserRole::Customer, 404);
        $customer->update(['is_active' => ! $customer->is_active]);
        if (! $customer->is_active) {
            $customer->tokens()->delete();
        }

        return $this->message(__('messages.admin.saved'), extra: ['is_active' => $customer->is_active]);
    }
}
