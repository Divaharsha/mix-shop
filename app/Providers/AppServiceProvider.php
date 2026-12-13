<?php

namespace App\Providers;

use App\Enums\PaymentMethod;
use App\Models\User;
use App\Payments\Gateways\CashOnDeliveryGateway;
use App\Payments\Gateways\ManualUpiGateway;
use App\Payments\Gateways\RazorpayUpiGateway;
use App\Payments\PaymentGatewayManager;
use App\Payments\Razorpay\RazorpayClient;
use App\Services\SettingService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingService::class);
        $this->app->bind(RazorpayClient::class, fn () => RazorpayClient::fromConfig());

        // All gateways are registered (old orders keep working with the one that took them);
        // config/payments.php decides which UPI gateway new orders use.
        $this->app->bind(PaymentGatewayManager::class, function ($app) {
            $razorpay = $app->make(RazorpayUpiGateway::class);

            return new PaymentGatewayManager(
                [$app->make(CashOnDeliveryGateway::class), $app->make(ManualUpiGateway::class), $razorpay],
                [PaymentMethod::Upi->value => self::upiGatewayKey($razorpay->client()->isConfigured())],
            );
        });
    }

    public function boot(): void
    {
        Route::model('customer', User::class);
    }

    /** UPI_DRIVER → gateway key (null = "coming soon"). */
    public static function upiGatewayKey(bool $razorpayConfigured): ?string
    {
        return match (config('payments.upi_driver', 'auto')) {
            'razorpay' => 'razorpay',
            'manual' => 'manual',
            'off', 'none', '' => null,
            default => $razorpayConfigured ? 'razorpay' : null, // auto
        };
    }
}
