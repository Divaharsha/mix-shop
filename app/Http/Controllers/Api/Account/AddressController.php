<?php

namespace App\Http\Controllers\Api\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\AddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AddressController extends Controller
{
    public const MAX_ADDRESSES = 10;

    public function index(Request $request): AnonymousResourceCollection
    {
        return AddressResource::collection($request->user()->addresses);
    }

    public function store(AddressRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user->addresses()->count() >= self::MAX_ADDRESSES, 422, __('messages.address.limit', ['max' => self::MAX_ADDRESSES]));

        $address = DB::transaction(function () use ($user, $request) {
            // First address is always the default.
            $makeDefault = $request->boolean('is_default') || ! $user->addresses()->exists();
            $address = $user->addresses()->create(['is_default' => false] + $request->validated());
            if ($makeDefault) {
                $this->makeDefault($user, $address);
            }

            return $address->fresh();
        });

        return (new AddressResource($address))->additional(['message' => __('messages.address.saved')])
            ->response()->setStatusCode(201);
    }

    public function update(AddressRequest $request, Address $address): AddressResource
    {
        Gate::authorize('manage', $address);
        DB::transaction(function () use ($request, $address) {
            $address->update($request->safe()->except('is_default'));
            if ($request->boolean('is_default')) {
                $this->makeDefault($request->user(), $address);
            }
        });

        return (new AddressResource($address->fresh()))->additional(['message' => __('messages.address.saved')]);
    }

    public function destroy(Request $request, Address $address): JsonResponse
    {
        Gate::authorize('manage', $address);
        $wasDefault = $address->is_default;
        $address->delete();
        if ($wasDefault && ($next = $request->user()->addresses()->first())) {
            $next->update(['is_default' => true]);
        }

        return $this->message(__('messages.address.deleted'));
    }

    private function makeDefault(User $user, Address $address): void
    {
        $user->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
        $address->update(['is_default' => true]);
    }
}
