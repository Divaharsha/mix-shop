<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\CartTotals;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Server-side cart for signed-in customers. Guests keep a local cart in the
 * browser which is merged here on login.
 */
class CartService
{
    public const MAX_QTY_PER_ITEM = 20;

    public function __construct(private readonly SettingService $settings) {}

    /** @return Collection<int, CartItem> */
    public function items(User $user): Collection
    {
        return $user->cartItems()
            ->with(['variant.product.category'])
            ->oldest('id')
            ->get()
            ->filter(fn (CartItem $item) => $item->variant !== null)
            ->values();
    }

    public function add(User $user, int $variantId, int $quantity): CartItem
    {
        $variant = $this->purchasableVariant($variantId);
        $item = CartItem::firstOrNew(['user_id' => $user->id, 'product_variant_id' => $variant->id]);
        $newQty = ($item->exists ? $item->quantity : 0) + $quantity;
        $item->quantity = $this->guardQuantity($variant, $newQty);
        $item->save();

        return $item;
    }

    public function update(User $user, int $variantId, int $quantity): CartItem
    {
        $item = $user->cartItems()->where('product_variant_id', $variantId)->firstOrFail();
        $variant = $this->purchasableVariant($variantId);
        $item->update(['quantity' => $this->guardQuantity($variant, $quantity)]);

        return $item;
    }

    public function remove(User $user, int $variantId): void
    {
        $user->cartItems()->where('product_variant_id', $variantId)->delete();
    }

    public function clear(User $user): void
    {
        $user->cartItems()->delete();
    }

    /**
     * Merge a guest cart. Invalid / out of stock lines are skipped silently and
     * quantities are clamped to what is available.
     *
     * @param  array<int, array{variant_id:int, quantity:int}>  $lines
     */
    public function merge(User $user, array $lines): void
    {
        DB::transaction(function () use ($user, $lines) {
            foreach ($lines as $line) {
                $variant = ProductVariant::with('product.category')->find($line['variant_id']);
                if (! $variant || ! $variant->isPurchasable() || $variant->stock < 1) {
                    continue;
                }
                $item = CartItem::firstOrNew(['user_id' => $user->id, 'product_variant_id' => $variant->id]);
                $qty = max($item->quantity ?? 0, (int) $line['quantity']);
                $item->quantity = min($qty, $variant->stock, self::MAX_QTY_PER_ITEM);
                $item->save();
            }
        });
    }

    public function totals(Collection $items): CartTotals
    {
        $subtotal = $items->sum(fn (CartItem $i) => (float) $i->variant->price * $i->quantity);

        return CartTotals::calculate($subtotal, (int) $items->sum('quantity'), $this->settings);
    }

    /**
     * Problems that block checkout (unavailable product, not enough stock).
     *
     * @return array<int, string> keyed by variant id
     */
    public function issues(Collection $items): array
    {
        $issues = [];
        foreach ($items as $item) {
            $v = $item->variant;
            if (! $v->isPurchasable()) {
                $issues[$v->id] = __('messages.cart.unavailable');
            } elseif ($v->stock < $item->quantity) {
                $issues[$v->id] = $v->stock > 0
                    ? __('messages.cart.only_left', ['count' => $v->stock])
                    : __('messages.cart.out_of_stock');
            }
        }

        return $issues;
    }

    private function purchasableVariant(int $variantId): ProductVariant
    {
        $variant = ProductVariant::with('product.category')->find($variantId);
        if (! $variant || ! $variant->isPurchasable()) {
            throw ValidationException::withMessages(['variant_id' => __('messages.cart.unavailable')]);
        }

        return $variant;
    }

    private function guardQuantity(ProductVariant $variant, int $quantity): int
    {
        if ($variant->stock < 1) {
            throw ValidationException::withMessages(['quantity' => __('messages.cart.out_of_stock')]);
        }
        if ($quantity > $variant->stock) {
            throw ValidationException::withMessages(['quantity' => __('messages.cart.only_left', ['count' => $variant->stock])]);
        }
        if ($quantity > self::MAX_QTY_PER_ITEM) {
            throw ValidationException::withMessages(['quantity' => __('messages.cart.max_qty', ['max' => self::MAX_QTY_PER_ITEM])]);
        }

        return $quantity;
    }
}
