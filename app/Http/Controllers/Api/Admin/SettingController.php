<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerImageRequest;
use App\Http\Requests\Admin\SettingsRequest;
use App\Http\Requests\Admin\UpiQrImageRequest;
use App\Payments\PaymentGatewayManager;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function show(PaymentGatewayManager $payments): JsonResponse
    {
        return response()->json(['data' => $this->settings->forAdmin(), 'payments' => self::paymentStatus($payments)]);
    }

    /** How UPI is configured (from .env) — shown read-only on the settings screen. Never includes secrets. */
    public static function paymentStatus(PaymentGatewayManager $payments): array
    {
        $razorpay = config('payments.razorpay');

        return [
            'upi_driver_setting' => config('payments.upi_driver'),
            'upi_live' => $payments->upiDriver(),
            'razorpay_configured' => filled($razorpay['key_id']) && filled($razorpay['key_secret']),
            'razorpay_test_mode' => str_starts_with((string) $razorpay['key_id'], 'rzp_test_'),
            'razorpay_webhook_configured' => filled($razorpay['webhook_secret']),
            'webhook_url' => route('webhooks.razorpay'),
        ];
    }

    public function heroImage(BannerImageRequest $request): JsonResponse
    {
        return $this->saved($this->settings->replaceImage('hero_image', $request->file('image')));
    }

    public function removeHeroImage(): JsonResponse
    {
        return $this->saved($this->settings->replaceImage('hero_image', null), __('messages.admin.deleted'));
    }

    /** QR image exported from the store's UPI / bank app, shown at checkout instead of the generated one. */
    public function upiQrImage(UpiQrImageRequest $request): JsonResponse
    {
        return $this->saved($this->settings->replaceImage('upi_qr_image', $request->file('image')));
    }

    public function removeUpiQrImage(): JsonResponse
    {
        return $this->saved($this->settings->replaceImage('upi_qr_image', null), __('messages.admin.deleted'));
    }

    public function update(SettingsRequest $request): JsonResponse
    {
        $this->settings->update($request->validated());

        return $this->saved($this->settings->forAdmin());
    }

    private function saved(array $data, ?string $message = null): JsonResponse
    {
        return response()->json(['data' => $data, 'message' => $message ?? __('messages.admin.saved')]);
    }
}
