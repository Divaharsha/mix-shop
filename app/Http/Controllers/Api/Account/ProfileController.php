<?php

namespace App\Http\Controllers\Api\Account;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\PasswordRequest;
use App\Http\Requests\Account\ProfileRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    /** Customer dashboard overview. */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $orders = $user->orders();

        return response()->json([
            'stats' => [
                'orders' => (clone $orders)->count(),
                'active_orders' => (clone $orders)->whereNotIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled])->count(),
                'delivered' => (clone $orders)->where('status', OrderStatus::Delivered)->count(),
                'wishlist' => $user->wishlistProducts()->count(),
                'reviews' => $user->reviews()->count(),
                'total_spent' => (float) (clone $orders)->where('status', '!=', OrderStatus::Cancelled)->sum('total'),
            ],
            'recent_orders' => OrderResource::collection((clone $orders)->withCount('items')->latest('id')->limit(5)->get()),
        ]);
    }

    public function update(ProfileRequest $request): UserResource
    {
        $request->user()->update($request->validated());

        return (new UserResource($request->user()->fresh()))->additional(['message' => __('messages.profile.updated')]);
    }

    public function password(PasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->input('password')]);
        // Sign out other devices.
        $user->tokens()->whereKeyNot($user->currentAccessToken()->id)->delete();

        return $this->message(__('messages.profile.password_updated'));
    }
}
