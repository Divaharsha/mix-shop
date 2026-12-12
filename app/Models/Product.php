<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory, HasTranslations, SoftDeletes;

    protected array $translatable = ['name', 'short_description', 'description', 'how_to_use'];

    protected $fillable = [
        'category_id', 'name', 'slug', 'short_description', 'description', 'ingredients',
        'how_to_use', 'image', 'is_active', 'is_featured', 'avg_rating', 'rating_count',
    ];

    protected $casts = [
        'ingredients' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'avg_rating' => 'float',
        'rating_count' => 'integer',
    ];

    /** Length of the QR short code: 31^8 ≈ 850 billion combinations. */
    public const QR_TOKEN_LENGTH = 8;

    protected static function booted(): void
    {
        // Every product gets its own permanent QR code the moment it is created.
        static::creating(function (Product $product) {
            $product->qr_token ??= static::newQrToken();
        });
    }

    /** Unique, unambiguous code (no 0/o, 1/l/i) that is easy to read off a printed label. */
    public static function newQrToken(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        do {
            $token = '';
            for ($i = 0; $i < self::QR_TOKEN_LENGTH; $i++) {
                $token .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::withTrashed()->where('qr_token', $token)->exists());

        return $token;
    }

    /**
     * The URL encoded in the product's QR code. Built from APP_URL (not the current request)
     * so stickers printed from any machine always point at the live website.
     */
    public function qrUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/q/'.$this->qr_token;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('price');
    }

    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereHas('category', fn (Builder $q) => $q->where('is_active', true));
    }

    public function imageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return str_starts_with($this->image, 'http') || str_starts_with($this->image, '/')
            ? $this->image
            : Storage::disk('public')->url($this->image);
    }
}
