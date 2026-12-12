<?php

namespace Tests\Feature;

use App\Models\Product;

class ReviewAndAdminTest extends ShopTestCase
{
    private function placeOrder($user): string
    {
        $address = $this->addressFor($user);
        $this->actingAsUser($user)->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 1]);

        return $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])->json('order.order_number');
    }

    public function test_review_requires_delivered_order_and_updates_rating(): void
    {
        $customer = $this->customer();
        $admin = $this->admin();
        $product = Product::where('slug', 'multi-mix-health-mix')->first();
        $number = $this->placeOrder($customer);

        $this->postJson("/api/products/{$product->id}/reviews", ['rating' => 5])
            ->assertJsonValidationErrors('rating');

        $this->actingAsUser($admin);
        foreach (['confirmed', 'packed', 'shipped', 'delivered'] as $status) {
            $this->patchJson("/api/admin/orders/$number/status", ['status' => $status])->assertOk();
        }
        $this->getJson("/api/admin/orders/$number")->assertJsonPath('data.payment_status', 'paid');

        $this->actingAsUser($customer)
            ->postJson("/api/products/{$product->id}/reviews", ['rating' => 4, 'title' => 'Good', 'comment' => 'Tasty and healthy'])
            ->assertCreated();
        $this->assertSame(4.0, $product->fresh()->avg_rating);
        $this->assertSame(1, $product->fresh()->rating_count);

        // Admin hides it -> aggregate recalculated.
        $reviewId = $product->reviews()->first()->id;
        $this->actingAsUser($admin)->patchJson("/api/admin/reviews/$reviewId/toggle")->assertOk();
        $this->assertSame(0, $product->fresh()->rating_count);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $number = $this->placeOrder($this->customer());

        $this->actingAsUser($this->admin())
            ->patchJson("/api/admin/orders/$number/status", ['status' => 'delivered'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_admin_cancel_requires_note(): void
    {
        $number = $this->placeOrder($this->customer());

        $this->actingAsUser($this->admin())
            ->patchJson("/api/admin/orders/$number/status", ['status' => 'cancelled'])
            ->assertJsonValidationErrors('note');
    }

    public function test_customers_cannot_access_admin_api(): void
    {
        $this->actingAsUser($this->customer())->getJson('/api/admin/dashboard')->assertForbidden();
        $this->getJson('/api/account/dashboard')->assertOk();
    }

    public function test_guest_is_unauthenticated_for_account_api(): void
    {
        $this->getJson('/api/account/dashboard')->assertUnauthorized();
    }

    public function test_admin_can_create_product_with_variants_and_validation_works(): void
    {
        $this->actingAsUser($this->admin());
        $categoryId = Product::first()->category_id;

        $this->postJson('/api/admin/products', [
            'category_id' => $categoryId,
            'name' => ['en' => 'Ragi Malt'],
            'variants' => [['label' => '250 g', 'sku' => 'MTH-RAGI-250G', 'price' => 0, 'stock' => -1]],
        ])->assertJsonValidationErrors(['name.ta', 'variants.0.price', 'variants.0.stock']);

        $this->postJson('/api/admin/products', [
            'category_id' => $categoryId,
            'name' => ['en' => 'Ragi Malt', 'ta' => 'கேழ்வரகு மால்ட்'],
            'ingredients' => [['en' => 'Ragi', 'ta' => 'கேழ்வரகு']],
            'variants' => [
                ['label' => '250 g', 'sku' => 'mth-ragi-250g', 'price' => 90, 'mrp' => 100, 'stock' => 20],
                ['label' => '500 g', 'sku' => 'MTH-RAGI-500G', 'price' => 170, 'stock' => 10],
            ],
        ])->assertCreated()->assertJsonPath('data.slug', 'ragi-malt')->assertJsonCount(2, 'data.variants');

        // Duplicate SKU across products is rejected.
        $this->postJson('/api/admin/products', [
            'category_id' => $categoryId,
            'name' => ['en' => 'Another', 'ta' => 'மற்றொன்று'],
            'variants' => [['label' => '1 kg', 'sku' => 'MTH-RAGI-250G', 'price' => 50, 'stock' => 1]],
        ])->assertJsonValidationErrors('variants.0.sku');
    }

    public function test_dashboard_summary_loads(): void
    {
        $this->placeOrder($this->customer());

        $this->actingAsUser($this->admin())->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('summary.orders_total', 1)
            ->assertJsonCount(14, 'sales_trend');
    }
}
