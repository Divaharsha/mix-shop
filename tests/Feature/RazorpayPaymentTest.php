<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class RazorpayPaymentTest extends ShopTestCase
{
    private const SECRET = 'test_key_secret';

    private const WEBHOOK_SECRET = 'test_webhook_secret';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'payments.upi_driver' => 'auto',
            'payments.razorpay.key_id' => 'rzp_test_abc123',
            'payments.razorpay.key_secret' => self::SECRET,
            'payments.razorpay.webhook_secret' => self::WEBHOOK_SECRET,
        ]);
        Http::preventStrayRequests();
    }

    private function fakeRazorpay(array $payments = [], int $orderStatus = 200): void
    {
        Http::fake([
            'api.razorpay.com/v1/orders/*/payments' => Http::response(['items' => $payments]),
            'api.razorpay.com/v1/orders' => Http::response(['id' => 'order_TEST123', 'amount' => 27000, 'status' => 'created'], $orderStatus),
            'api.razorpay.com/v1/payments/*/refund' => Http::response(['id' => 'rfnd_TEST1', 'status' => 'processed', 'amount' => 27000]),
        ]);
    }

    /** Places a ₹270 UPI order through Razorpay; returns [user, order number, checkout payload]. */
    private function placeOrder(array $capturedPayments = []): array
    {
        $this->fakeRazorpay($capturedPayments);
        $user = $this->customer();
        $address = $this->addressFor($user);
        $this->actingAsUser($user)->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 2])->assertOk();

        $res = $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'upi'])->assertCreated();

        return [$user, $res->json('order.order_number'), $res->json('payment.payload')];
    }

    private function signature(string $orderId, string $paymentId): string
    {
        return hash_hmac('sha256', "$orderId|$paymentId", self::SECRET);
    }

    private function webhook(array $body, ?string $secret = self::WEBHOOK_SECRET): \Illuminate\Testing\TestResponse
    {
        $json = json_encode($body);

        return $this->call('POST', '/api/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $json, (string) $secret),
        ], $json);
    }

    public function test_upi_is_coming_soon_without_keys(): void
    {
        config(['payments.razorpay.key_id' => null, 'payments.razorpay.key_secret' => null]);
        $user = $this->customer();
        $address = $this->addressFor($user);
        $this->actingAsUser($user)->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 1]);

        $this->getJson('/api/settings')->assertJsonPath('data.upi_enabled', false);
        $this->getJson('/api/checkout/options')->assertJsonFragment(['method' => 'upi', 'available' => false, 'reason' => __('messages.payment.upi_coming_soon')]);
        $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'upi'])->assertJsonValidationErrors('payment_method');
        $this->assertSame(0, Order::count());
    }

    public function test_checkout_creates_razorpay_order_and_returns_safe_options(): void
    {
        $this->getJson('/api/settings')->assertJsonPath('data.upi_enabled', true)->assertJsonPath('data.upi_driver', 'razorpay');
        [, $number, $payload] = $this->placeOrder();

        $this->assertSame('rzp_test_abc123', $payload['key']);
        $this->assertSame('order_TEST123', $payload['order_id']);
        $this->assertSame(27000, $payload['amount']);
        $this->assertStringNotContainsString(self::SECRET, json_encode($payload));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/orders') && $r['amount'] === 27000 && $r['currency'] === 'INR');

        $order = Order::firstWhere('order_number', $number);
        $this->assertSame(Order::GATEWAY_RAZORPAY, $order->payment_gateway);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->getJson("/api/account/orders/$number")->assertJsonPath('data.can_pay', true);
    }

    public function test_gateway_failure_rolls_back_the_order(): void
    {
        Http::fake(['api.razorpay.com/*' => Http::response(['error' => ['description' => 'Bad key']], 401)]);
        $user = $this->customer();
        $address = $this->addressFor($user);
        $this->actingAsUser($user)->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 2]);

        $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'upi'])->assertJsonValidationErrors('payment_method');
        $this->assertSame(0, Order::count());
        $this->assertSame(50, $this->variant()->fresh()->stock);
        $this->assertSame(1, $user->cartItems()->count()); // cart kept so they can retry or pick COD
    }

    public function test_valid_signature_marks_order_paid_and_invalid_is_rejected(): void
    {
        [, $number] = $this->placeOrder();
        $body = ['order_number' => $number, 'razorpay_order_id' => 'order_TEST123', 'razorpay_payment_id' => 'pay_ABC'];

        $this->postJson('/api/checkout/razorpay/verify', $body + ['razorpay_signature' => str_repeat('a', 64)])
            ->assertJsonValidationErrors('payment');
        $this->postJson('/api/checkout/razorpay/verify', ['razorpay_order_id' => 'order_OTHER'] + $body + ['razorpay_signature' => $this->signature('order_OTHER', 'pay_ABC')])
            ->assertJsonValidationErrors('payment');
        $this->assertSame(PaymentStatus::Pending, Order::firstWhere('order_number', $number)->payment_status);

        $this->postJson('/api/checkout/razorpay/verify', $body + ['razorpay_signature' => $this->signature('order_TEST123', 'pay_ABC')])
            ->assertOk()
            ->assertJsonPath('order.payment_status', 'paid')
            ->assertJsonPath('order.status', 'confirmed')
            ->assertJsonPath('order.payment_reference', 'pay_ABC')
            ->assertJsonPath('order.can_pay', false);

        // Another customer cannot verify someone else's order.
        $this->actingAsUser($this->customer())
            ->postJson('/api/checkout/razorpay/verify', $body + ['razorpay_signature' => $this->signature('order_TEST123', 'pay_ABC')])
            ->assertNotFound();
    }

    public function test_webhook_requires_signature_and_is_idempotent(): void
    {
        [, $number] = $this->placeOrder();
        $event = ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_WH1', 'order_id' => 'order_TEST123']]]];

        $this->webhook($event, 'wrong-secret')->assertStatus(400);
        $this->assertSame(PaymentStatus::Pending, Order::firstWhere('order_number', $number)->payment_status);

        $this->webhook($event)->assertOk();
        $this->webhook($event)->assertOk(); // retried by Razorpay

        $order = Order::firstWhere('order_number', $number);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame('pay_WH1', $order->payment_reference);
        $this->assertSame(1, $order->statusHistory()->where('note', 'like', '%pay_WH1%')->count());

        $this->webhook(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_X', 'order_id' => 'order_UNKNOWN']]]])->assertOk();
    }

    public function test_cancelling_a_paid_order_refunds_automatically(): void
    {
        [$user, $number] = $this->placeOrder();
        $this->postJson('/api/checkout/razorpay/verify', [
            'order_number' => $number, 'razorpay_order_id' => 'order_TEST123', 'razorpay_payment_id' => 'pay_ABC',
            'razorpay_signature' => $this->signature('order_TEST123', 'pay_ABC'),
        ])->assertOk();

        $this->actingAsUser($user)->postJson("/api/account/orders/$number/cancel", ['reason' => 'Ordered by mistake'])->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.payment_status', 'refunded')
            ->assertJsonPath('data.refund_reference', 'rfnd_TEST1');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'payments/pay_ABC/refund') && $r['amount'] === 27000);
        $this->assertSame(50, $this->variant()->fresh()->stock);

        // A failed refund reported later puts it back for the admin to handle.
        $this->webhook(['event' => 'refund.failed', 'payload' => ['refund' => ['entity' => ['id' => 'rfnd_TEST1', 'payment_id' => 'pay_ABC']]]])->assertOk();
        $order = Order::firstWhere('order_number', $number);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->actingAsUser($this->admin())->getJson("/api/admin/orders/$number")->assertJsonPath('data.payment_actions', ['refund']);
        $this->postJson("/api/admin/orders/$number/payment", ['action' => 'refund'])->assertOk()->assertJsonPath('data.payment_status', 'refunded');
    }

    public function test_unpaid_orders_expire_and_paid_ones_are_recovered(): void
    {
        [, $number] = $this->placeOrder();
        Order::where('order_number', $number)->update(['placed_at' => now()->subHour()]);

        // Razorpay reports no captured payment: order is cancelled and stock returned.
        $this->artisan('orders:expire-unpaid')->assertSuccessful();
        $order = Order::firstWhere('order_number', $number);
        $this->assertSame('cancelled', $order->status->value);
        $this->assertSame(PaymentStatus::Failed, $order->payment_status);
        $this->assertSame(50, $this->variant()->fresh()->stock);
    }

    public function test_expiry_marks_order_paid_when_payment_was_captured(): void
    {
        [, $number] = $this->placeOrder([['id' => 'pay_LATE', 'status' => 'captured']]);
        Order::where('order_number', $number)->update(['placed_at' => now()->subHour()]);

        $this->artisan('orders:expire-unpaid')->assertSuccessful();
        $order = Order::firstWhere('order_number', $number);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame('pay_LATE', $order->payment_reference);
    }

    public function test_customer_can_retry_payment_for_pending_order(): void
    {
        [$user, $number] = $this->placeOrder();

        $this->postJson("/api/account/orders/$number/pay")->assertOk()
            ->assertJsonPath('payment.payload.order_id', 'order_TEST123');
        $this->actingAsUser($this->customer())->postJson("/api/account/orders/$number/pay")->assertForbidden();
    }
}
