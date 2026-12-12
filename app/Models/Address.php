<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'name', 'phone', 'line1', 'line2', 'landmark',
        'city', 'district', 'state', 'pincode', 'is_default',
    ];

    protected $casts = ['is_default' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Immutable copy stored on orders. */
    public function toSnapshot(): array
    {
        return $this->only(['name', 'phone', 'line1', 'line2', 'landmark', 'city', 'district', 'state', 'pincode']);
    }
}
