<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Address */
class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->only([
            'id', 'name', 'phone', 'line1', 'line2', 'landmark', 'city', 'district', 'state', 'pincode', 'is_default',
        ]);
    }
}
