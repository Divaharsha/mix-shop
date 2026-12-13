<?php

use App\Http\Controllers\Api\Account\AddressController;
use App\Http\Controllers\Api\Account\OrderController;
use App\Http\Controllers\Api\Account\ProfileController;
use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\WishlistController;
use App\Http\Controllers\RazorpayWebhookController;
use Illuminate\Support\Facades\Route;

/*
| Public catalog
*/
Route::get('settings', [CatalogController::class, 'settings']);
Route::get('home', [CatalogController::class, 'home']);
Route::get('categories', [CatalogController::class, 'categories']);
Route::get('products', [CatalogController::class, 'products']);
Route::get('products/{slug}', [CatalogController::class, 'product']);
Route::get('products/{slug}/reviews', [CatalogController::class, 'reviews']);

// Razorpay server-to-server events (authenticated by the webhook signature, not a user token).
Route::post('webhooks/razorpay', RazorpayWebhookController::class)->middleware('throttle:120,1')->name('webhooks.razorpay');

/*
| Auth
*/
Route::middleware('throttle:10,1')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
});

/*
| Signed-in customers
*/
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::get('cart', [CartController::class, 'index']);
    Route::post('cart', [CartController::class, 'store']);
    Route::put('cart', [CartController::class, 'update']);
    Route::post('cart/merge', [CartController::class, 'merge']);
    Route::delete('cart/{variantId}', [CartController::class, 'destroy'])->whereNumber('variantId');

    Route::get('wishlist', [WishlistController::class, 'index']);
    Route::get('wishlist/ids', [WishlistController::class, 'ids']);
    Route::post('wishlist/{product}', [WishlistController::class, 'toggle'])->whereNumber('product');

    Route::post('products/{product}/reviews', [ReviewController::class, 'store'])->whereNumber('product');

    Route::get('checkout/options', [CheckoutController::class, 'options']);
    Route::get('checkout/upi', [CheckoutController::class, 'upi']);
    Route::post('checkout/razorpay/verify', [CheckoutController::class, 'verifyRazorpay'])->middleware('throttle:20,1');
    Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1');

    Route::prefix('account')->group(function () {
        Route::get('dashboard', [ProfileController::class, 'dashboard']);
        Route::put('profile', [ProfileController::class, 'update']);
        Route::put('password', [ProfileController::class, 'password']);
        Route::apiResource('addresses', AddressController::class)->except('show');
        Route::get('orders', [OrderController::class, 'index']);
        Route::get('orders/{order}', [OrderController::class, 'show']);
        Route::get('orders/{order}/payment-proof', [OrderController::class, 'paymentProof']);
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
        Route::post('orders/{order}/pay', [OrderController::class, 'pay'])->middleware('throttle:20,1');
        Route::get('reviews', [ReviewController::class, 'mine']);
    });

    /*
    | Admin panel
    */
    Route::prefix('admin')->middleware('admin')->name('admin.')->group(function () {
        Route::get('dashboard', Admin\DashboardController::class);
        Route::apiResource('products', Admin\ProductController::class);
        Route::post('products/{product}/image', [Admin\ProductController::class, 'image']);
        Route::get('products/{product}/qr', [Admin\ProductController::class, 'qr'])->name('admin.products.qr');
        Route::apiResource('categories', Admin\CategoryController::class)->except('show');
        Route::get('orders', [Admin\OrderController::class, 'index']);
        Route::get('orders/{order}', [Admin\OrderController::class, 'show']);
        Route::patch('orders/{order}/status', [Admin\OrderController::class, 'updateStatus']);
        Route::get('orders/{order}/payment-proof', [Admin\OrderController::class, 'paymentProof']);
        Route::post('orders/{order}/payment', [Admin\OrderController::class, 'reviewPayment']);
        Route::get('customers', [Admin\CustomerController::class, 'index']);
        Route::get('customers/{customer}', [Admin\CustomerController::class, 'show']);
        Route::patch('customers/{customer}/toggle', [Admin\CustomerController::class, 'toggleActive']);
        Route::get('reviews', [Admin\ReviewController::class, 'index']);
        Route::patch('reviews/{review}/toggle', [Admin\ReviewController::class, 'toggle']);
        Route::delete('reviews/{review}', [Admin\ReviewController::class, 'destroy']);
        Route::get('settings', [Admin\SettingController::class, 'show']);
        Route::put('settings', [Admin\SettingController::class, 'update']);
        Route::post('settings/hero-image', [Admin\SettingController::class, 'heroImage']);
        Route::delete('settings/hero-image', [Admin\SettingController::class, 'removeHeroImage']);
        Route::post('settings/upi-qr', [Admin\SettingController::class, 'upiQrImage']);
        Route::delete('settings/upi-qr', [Admin\SettingController::class, 'removeUpiQrImage']);
    });
});
