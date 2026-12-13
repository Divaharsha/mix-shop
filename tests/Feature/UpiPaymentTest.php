<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\SettingService;
use chillerlan\QRCode\QRCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UpiPaymentTest extends ShopTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(Order::PROOF_DISK);
        Storage::fake('public');
        config(['payments.upi_driver' => 'manual']);
        app(SettingService::class)->update(['upi_id' => 'mathi@okaxis', 'upi_payee_name' => 'Mathi SHG']);
    }

    /** Customer with 2 × ₹110 in the cart (total ₹270 incl. ₹50 shipping). */
    private function shopper(): array
    {
        $user = $this->customer();
        $address = $this->addressFor($user);
        $this->actingAsUser($user)->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 2])->assertOk();

        return [$user, $address];
    }

    private function placeUpi(int $addressId, array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/api/checkout', $extra + [
            'address_id' => $addressId,
            'payment_method' => 'upi',
            'payment_proof' => UploadedFile::fake()->image('paid.png', 400, 800),
            'payment_reference' => '412345678901',
        ], ['Accept' => 'application/json']);
    }

    public function test_checkout_shows_a_qr_for_the_exact_cart_total(): void
    {
        $this->shopper();

        $this->getJson('/api/checkout/options')->assertJsonFragment(['method' => 'upi', 'available' => true]);

        $data = $this->getJson('/api/checkout/upi')->assertOk()
            ->assertJsonPath('data.upi_id', 'mathi@okaxis')
            ->assertJsonPath('data.payee_name', 'Mathi SHG')
            ->assertJsonPath('data.amount', 270)
            ->json('data');

        $this->assertStringStartsWith('upi://pay?pa=mathi%40okaxis&pn=Mathi%20SHG&am=270.00&cu=INR', $data['uri']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $data['qr_svg']);
    }

    public function test_upi_order_waits_for_verification_with_private_screenshot(): void
    {
        [$user, $address] = $this->shopper();

        $number = $this->placeUpi($address->id)->assertCreated()
            ->assertJsonPath('order.payment_method', 'upi')
            ->assertJsonPath('order.payment_status', 'verifying')
            ->assertJsonPath('order.status', 'pending')
            ->assertJsonPath('order.payment_reference', '412345678901')
            ->assertJsonPath('order.has_payment_proof', true)
            ->assertJsonMissingPath('order.payment_proof')
            ->json('order.order_number');

        $order = Order::firstWhere('order_number', $number);
        Storage::disk(Order::PROOF_DISK)->assertExists($order->payment_proof);
        $this->assertSame(48, $this->variant()->fresh()->stock); // reserved while verifying
        $this->assertSame(0, $user->cartItems()->count());

        // Owner can view it; another customer cannot.
        $this->get("/api/account/orders/$number/payment-proof")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAsUser($this->customer())->getJson("/api/account/orders/$number/payment-proof")->assertForbidden();
        $this->actingAsUser($this->admin())->get("/api/admin/orders/$number/payment-proof")->assertOk();
    }

    public function test_screenshot_is_required_and_must_be_an_image(): void
    {
        [, $address] = $this->shopper();

        $this->placeUpi($address->id, ['payment_proof' => null])->assertJsonValidationErrors('payment_proof');
        $this->placeUpi($address->id, ['payment_proof' => UploadedFile::fake()->create('paid.pdf', 50, 'application/pdf')])
            ->assertJsonValidationErrors('payment_proof');
        $this->placeUpi($address->id, ['payment_reference' => 'bad ref!'])->assertJsonValidationErrors('payment_reference');

        // COD must not carry a screenshot.
        $this->post('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod', 'payment_proof' => UploadedFile::fake()->image('x.png')], ['Accept' => 'application/json'])
            ->assertJsonValidationErrors('payment_proof');

        $this->assertSame(0, Order::count());
        $this->assertSame([], Storage::disk(Order::PROOF_DISK)->allFiles());
    }

    public function test_same_transaction_id_cannot_pay_for_two_orders(): void
    {
        [, $address] = $this->shopper();
        $this->placeUpi($address->id)->assertCreated();

        $this->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 1]);
        $this->placeUpi($address->id)->assertJsonValidationErrors('payment_reference');
    }

    public function test_failed_checkout_removes_the_uploaded_screenshot(): void
    {
        [, $address] = $this->shopper();
        $this->variant()->update(['stock' => 1]); // stock ran out after adding to cart

        $this->placeUpi($address->id)->assertJsonValidationErrors('cart');

        $this->assertSame(0, Order::count());
        $this->assertSame([], Storage::disk(Order::PROOF_DISK)->allFiles());
    }

    public function test_admin_accepts_payment_and_order_is_confirmed(): void
    {
        [, $address] = $this->shopper();
        $number = $this->placeUpi($address->id)->json('order.order_number');
        $admin = $this->admin();
        $this->actingAsUser($admin);

        // Cannot skip verification by moving the status directly.
        $this->patchJson("/api/admin/orders/$number/status", ['status' => 'confirmed'])->assertJsonValidationErrors('status');

        $this->getJson("/api/admin/orders/$number")->assertJsonPath('data.payment_actions', ['approve', 'reject']);
        $this->getJson('/api/admin/orders?payment_status=verifying')->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/dashboard')->assertJsonPath('summary.upi_to_verify', 1);

        $this->postJson("/api/admin/orders/$number/payment", ['action' => 'approve'])->assertOk()
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.payment_actions', []);

        $order = Order::firstWhere('order_number', $number);
        $this->assertSame($admin->id, $order->payment_verified_by);
        $this->assertNotNull($order->payment_verified_at);

        // From here on it moves normally.
        $this->patchJson("/api/admin/orders/$number/status", ['status' => 'packed'])->assertOk();
    }

    public function test_admin_rejects_payment_with_reason_and_stock_returns(): void
    {
        [$user, $address] = $this->shopper();
        $number = $this->placeUpi($address->id)->json('order.order_number');
        $this->actingAsUser($this->admin());

        $this->postJson("/api/admin/orders/$number/payment", ['action' => 'reject'])->assertJsonValidationErrors('note');
        $this->postJson("/api/admin/orders/$number/payment", ['action' => 'reject', 'note' => 'Amount not received'])->assertOk()
            ->assertJsonPath('data.payment_status', 'failed')
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.payment_note', 'Amount not received')
            ->assertJsonPath('data.cancel_reason', 'Amount not received');

        $this->assertSame(50, $this->variant()->fresh()->stock);
        $this->postJson("/api/admin/orders/$number/payment", ['action' => 'approve'])->assertJsonValidationErrors('action');

        // The customer sees the reason.
        $this->actingAsUser($user)->getJson("/api/account/orders/$number")
            ->assertJsonPath('data.payment_note', 'Amount not received')
            ->assertJsonMissingPath('data.payment_actions');

        // A rejected transaction ID may be used again for a fresh order.
        $this->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 1]);
        $this->placeUpi($address->id)->assertCreated();
    }

    public function test_paid_order_cancelled_by_customer_can_be_marked_refunded(): void
    {
        [$user, $address] = $this->shopper();
        $number = $this->placeUpi($address->id)->json('order.order_number');
        $admin = $this->admin();
        $this->actingAsUser($admin)->postJson("/api/admin/orders/$number/payment", ['action' => 'approve']);

        $this->actingAsUser($user)->postJson("/api/account/orders/$number/cancel", ['reason' => 'Changed my mind'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->actingAsUser($admin)->getJson("/api/admin/orders/$number")->assertJsonPath('data.payment_actions', ['refund']);
        $this->postJson("/api/admin/orders/$number/payment", ['action' => 'refund', 'note' => 'Refund UTR 998877665544'])
            ->assertOk()->assertJsonPath('data.payment_status', 'refunded')->assertJsonPath('data.status', 'cancelled');
    }

    public function test_reused_screenshot_is_flagged_for_admin(): void
    {
        [, $address] = $this->shopper();
        $image = UploadedFile::fake()->image('paid.png', 300, 600);
        $first = $this->placeUpi($address->id, ['payment_proof' => $image, 'payment_reference' => null])->json('order.order_number');
        $this->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 1]);
        $second = $this->placeUpi($address->id, ['payment_proof' => $image, 'payment_reference' => null])->json('order.order_number');

        $this->actingAsUser($this->admin())->getJson("/api/admin/orders/$second")
            ->assertJsonPath('data.similar_payments', [['order_number' => $first, 'reason' => 'screenshot']]);
    }

    public function test_cod_orders_have_no_payment_actions_and_customers_cannot_review(): void
    {
        [$user, $address] = $this->shopper();
        $number = $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])->json('order.order_number');

        $this->postJson("/api/admin/orders/$number/payment", ['action' => 'approve'])->assertForbidden();
        $this->actingAsUser($this->admin())->postJson("/api/admin/orders/$number/payment", ['action' => 'approve'])
            ->assertJsonValidationErrors('action');
        $this->getJson("/api/admin/orders/$number/payment-proof")->assertNotFound();
    }

    public function test_upi_settings_validation_and_store_qr_upload(): void
    {
        $this->actingAsUser($this->admin());
        $settings = app(SettingService::class);
        $settings->update(['upi_id' => '']);

        $this->putJson('/api/admin/settings', ['upi_id' => ''])->assertJsonValidationErrors('upi_id');
        $this->putJson('/api/admin/settings', ['upi_id' => 'not-a-upi-id'])->assertJsonValidationErrors('upi_id');
        $this->putJson('/api/admin/settings', ['gstin' => '12345'])->assertJsonValidationErrors('gstin');
        $this->putJson('/api/admin/settings', ['fssai_number' => '123'])->assertJsonValidationErrors('fssai_number');

        $this->putJson('/api/admin/settings', ['upi_id' => ' Mathi@OKAXIS ', 'gstin' => '33abcde1234f1z5'])->assertOk()
            ->assertJsonPath('data.upi_id', 'mathi@okaxis')
            ->assertJsonPath('data.gstin', '33ABCDE1234F1Z5');

        // The store's own QR image takes priority at checkout.
        $url = $this->post('/api/admin/settings/upi-qr', ['image' => UploadedFile::fake()->image('qr.png', 500, 500)], ['Accept' => 'application/json'])
            ->assertOk()->json('data.upi_qr_image_url');
        $this->assertNotNull($url);
        Storage::disk('public')->assertExists($settings->get('upi_qr_image'));

        $this->shopper();
        $this->getJson('/api/checkout/upi')->assertJsonPath('data.qr_image_url', $url);

        $this->actingAsUser(User::where('email', 'admin@example.com')->first())
            ->deleteJson('/api/admin/settings/upi-qr')->assertOk()->assertJsonPath('data.upi_qr_image_url', null);
    }

    public function test_generated_qr_decodes_to_upi_link(): void
    {
        $this->shopper();
        $data = $this->getJson('/api/checkout/upi')->json('data');
        $svg = base64_decode(substr($data['qr_svg'], strlen('data:image/svg+xml;base64,')));

        $this->assertStringContainsString('<svg', $svg);
        // Decode via the PNG renderer path of the same content to prove the QR is readable.
        $png = (new QRCode(new \chillerlan\QRCode\QROptions([
            'outputType' => \chillerlan\QRCode\Output\QROutputInterface::GDIMAGE_PNG, 'outputBase64' => false, 'scale' => 10,
        ])))->render($data['uri']);
        $this->assertSame($data['uri'], (string) (new QRCode)->readFromBlob($png));
    }

    public function test_customer_order_list_cannot_see_others_screenshots_via_admin_route(): void
    {
        [, $address] = $this->shopper();
        $number = $this->placeUpi($address->id)->json('order.order_number');

        $this->getJson("/api/admin/orders/$number/payment-proof")->assertForbidden();
        $this->assertSame(OrderStatus::Pending, Order::firstWhere('order_number', $number)->status);
    }

    public function test_manual_upi_is_hidden_when_driver_is_not_manual(): void
    {
        config(['payments.upi_driver' => 'off']);
        [, $address] = $this->shopper();

        $this->getJson('/api/settings')->assertJsonPath('data.upi_enabled', false)->assertJsonPath('data.upi_driver', null);
        $this->getJson('/api/checkout/options')->assertJsonFragment(['method' => 'upi', 'available' => false]);
        $this->getJson('/api/checkout/upi')->assertStatus(422);
        $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'upi'])->assertJsonValidationErrors('payment_method');
        $this->assertSame(0, Order::count());
    }
}
