<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role->value,
            'is_active' => $this->is_active,
            'preferred_locale' => $this->preferred_locale,
            'created_at' => $this->created_at?->toIso8601String(),
            'orders_count' => $this->whenCounted('orders'),
            'total_spent' => $this->when(isset($this->orders_sum_total), fn () => (float) $this->orders_sum_total),
        ];
    }
}
