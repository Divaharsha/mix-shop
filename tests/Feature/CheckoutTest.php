<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\SettingService;

class CheckoutTest extends ShopTestCase
{
    public function test_customer_can_place_cod_order_and_stock_is_reduced(): void
    {
        $user = $this->customer();
        $address = $this->addressFor($user);
        $variant = $this->variant(); // 250 g @ 110, stock 50

        $this->actingAsUser($user)
            ->postJson('/api/cart', ['variant_id' => $variant->id, 'quantity' => 2])
            ->assertOk()
            ->assertJsonPath('totals.subtotal', 220)
            ->assertJsonPath('totals.shipping_fee', 50) // below ₹499 free-shipping threshold
            ->assertJsonPath('totals.total', 270);

        $response = $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])
            ->assertCreated()
            ->assertJsonPath('order.status', 'pending')
            ->assertJsonPath('order.payment_method', 'cod')
            ->assertJsonPath('order.total', 270);

        $this->assertMatchesRegularExpression('/^MTH-\d{6}-\d{5}$/', $response->json('order.order_number'));
        $this->assertSame(48, $variant->fresh()->stock);
        $this->assertSame(0, $user->cartItems()->count());
        $this->assertSame('Madurai', Order::first()->shipping_address['city']);
    }

    public function test_free_shipping_applies_above_threshold(): void
    {
        $user = $this->customer();
        $this->actingAsUser($user)
            ->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 5]) // 550
            ->assertJsonPath('totals.shipping_fee', 0)
            ->assertJsonPath('totals.total', 550);
    }

    public function test_delivery_fee_varies_by_location_until_fees_are_enabled(): void
    {
        $settings = app(SettingService::class);
        $settings->update(['shipping_fees_enabled' => false]);
        $this->getJson('/api/settings')->assertJsonPath('data.shipping_fees_enabled', false);

        $user = $this->customer();
        $address = $this->addressFor($user);
        $this->actingAsUser($user)
            ->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 2])
            ->assertJsonPath('totals.shipping_fee', null)
            ->assertJsonPath('totals.free_shipping_threshold', 0)
            ->assertJsonPath('totals.total', 220); // products only

        $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])
            ->assertCreated()
            ->assertJsonPath('order.shipping_fee', null)
            ->assertJsonPath('order.total', 220);
        $this->assertNull(Order::first()->shipping_fee);

        // once decided, the existing fee rules apply again
        $settings->update(['shipping_fees_enabled' => true]);
        $this->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 2])
            ->assertJsonPath('totals.shipping_fee', 50)
            ->assertJsonPath('totals.total', 270);
    }

    public function test_cannot_add_more_than_stock(): void
    {
        $variant = $this->variant();
        $variant->update(['stock' => 3]);

        $this->actingAsUser($this->customer())
            ->postJson('/api/cart', ['variant_id' => $variant->id, 'quantity' => 4])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    public function test_checkout_fails_when_stock_ran_out_after_adding_to_cart(): void
    {
        $user = $this->customer();
        $address = $this->addressFor($user);
        $variant = $this->variant();
        $this->actingAsUser($user)->postJson('/api/cart', ['variant_id' => $variant->id, 'quantity' => 2]);
        $variant->update(['stock' => 1]);

        $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cart');

        $this->assertSame(0, Order::count());
        $this->assertSame(1, $variant->fresh()->stock);
    }

    public function test_cannot_checkout_with_someone_elses_address(): void
    {
        $other = $this->customer();
        $foreign = $this->addressFor($other);
        $user = $this->customer();
        $this->actingAsUser($user)->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 1]);

        $this->postJson('/api/checkout', ['address_id' => $foreign->id, 'payment_method' => 'cod'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('address_id');
    }

    public function test_cod_is_rejected_above_configured_limit(): void
    {
        app(SettingService::class)->update(['cod_max_order_value' => 300]);
        $user = $this->customer();
        $address = $this->addressFor($user);
        $this->actingAsUser($user)->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 4]);

        $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('payment_method');
    }

    public function test_upi_is_coming_soon_until_configured(): void
    {
        config(['payments.upi_driver' => 'auto', 'payments.razorpay.key_id' => null, 'payments.razorpay.key_secret' => null]);
        $user = $this->customer();
        $address = $this->addressFor($user);
        $this->actingAsUser($user)->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 1]);

        $this->getJson('/api/checkout/options')
            ->assertJsonFragment(['method' => 'cod', 'available' => true])
            ->assertJsonFragment(['method' => 'upi', 'available' => false]);

        $this->getJson('/api/checkout/upi')->assertUnprocessable();

        $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'upi'])
            ->assertJsonValidationErrors('payment_method');
        $this->assertSame(0, Order::count());
    }

    public function test_inactive_product_cannot_be_added_to_cart(): void
    {
        $oil = $this->variant('wood-pressed-sunflower-oil');

        $this->actingAsUser($this->customer())
            ->postJson('/api/cart', ['variant_id' => $oil->id, 'quantity' => 1])
            ->assertJsonValidationErrors('variant_id');
    }

    public function test_guest_cart_is_merged_on_login(): void
    {
        $user = $this->customer();
        $this->actingAsUser($user)
            ->postJson('/api/cart/merge', ['items' => [
                ['variant_id' => $this->variant()->id, 'quantity' => 3],
                ['variant_id' => $this->variant('wood-pressed-sunflower-oil')->id, 'quantity' => 1], // inactive: skipped
            ]])
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.quantity', 3);
    }

    public function test_customer_cancel_restores_stock_but_not_after_shipping(): void
    {
        $user = $this->customer();
        $address = $this->addressFor($user);
        $variant = $this->variant();
        $this->actingAsUser($user)->postJson('/api/cart', ['variant_id' => $variant->id, 'quantity' => 2]);
        $number = $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])->json('order.order_number');

        $this->postJson("/api/account/orders/$number/cancel", ['reason' => 'Ordered by mistake'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertSame(50, $variant->fresh()->stock);

        // Second order, shipped → cannot be cancelled by customer.
        $this->postJson('/api/cart', ['variant_id' => $variant->id, 'quantity' => 1]);
        $number2 = $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])->json('order.order_number');
        Order::where('order_number', $number2)->update(['status' => OrderStatus::Shipped]);

        $this->postJson("/api/account/orders/$number2/cancel", ['reason' => 'Too late'])->assertUnprocessable();
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = $this->customer();
        $address = $this->addressFor($owner);
        $this->actingAsUser($owner)->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 1]);
        $number = $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])->json('order.order_number');

        $this->actingAsUser($this->customer())->getJson("/api/account/orders/$number")->assertForbidden();
    }
}
