<?php

namespace App\Providers;

use App\Models\User;
use App\Payments\Gateways\CashOnDeliveryGateway;
use App\Payments\Gateways\UpiGateway;
use App\Payments\PaymentGatewayManager;
use App\Services\SettingService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingService::class);

        // Register payment gateways here. Adding UPI later = implement UpiGateway; no checkout changes.
        $this->app->singleton(PaymentGatewayManager::class, fn ($app) => new PaymentGatewayManager([
            $app->make(CashOnDeliveryGateway::class),
            $app->make(UpiGateway::class),
        ]));
    }

    public function boot(): void
    {
        Route::model('customer', User::class);
    }
}
