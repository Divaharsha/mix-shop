<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** @mixin \App\Models\Review */
class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAdmin = (bool) $request->user()?->isAdmin();
        $name = $this->user?->name ?? '';
        // Public pages show "Priya K." rather than full names.
        $parts = preg_split('/\s+/', trim($name));
        $display = count($parts) > 1 ? $parts[0].' '.Str::upper(mb_substr(end($parts), 0, 1)).'.' : $name;

        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'title' => $this->title,
            'comment' => $this->comment,
            'author' => $isAdmin ? $name : $display,
            'is_approved' => $this->is_approved,
            'created_at' => $this->created_at?->toIso8601String(),
            'product' => $this->whenLoaded('product', fn () => [
                'id' => $this->product->id,
                'slug' => $this->product->slug,
                'name' => $this->product->name,
            ]),
            'customer_email' => $this->when($isAdmin, fn () => $this->user?->email),
        ];
    }
}
