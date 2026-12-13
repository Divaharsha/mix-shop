<?php

/*
|--------------------------------------------------------------------------
| Online payments
|--------------------------------------------------------------------------
| UPI_DRIVER decides how the "UPI" option at checkout works:
|
|   auto     (default) Razorpay when RAZORPAY_KEY_ID + RAZORPAY_KEY_SECRET are set,
|            otherwise UPI is shown as "coming soon".
|   razorpay Razorpay Checkout (UPI only), confirmed by signature + webhook, refunds via API.
|   manual   Scan the store QR and upload a screenshot; an admin verifies it.
|   off      UPI is shown as "coming soon".
|
| Cash on Delivery is controlled from Admin → Settings.
*/

return [

    'upi_driver' => env('UPI_DRIVER', 'auto'),

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        // Dashboard → Settings → Webhooks (events: payment.captured, order.paid, payment.failed, refund.processed, refund.failed)
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'base_url' => env('RAZORPAY_BASE_URL', 'https://api.razorpay.com/v1'),
        'checkout_js' => 'https://checkout.razorpay.com/v1/checkout.js',
        // Show only UPI in Razorpay Checkout (set false to also allow cards / netbanking / wallets).
        'upi_only' => (bool) env('RAZORPAY_UPI_ONLY', true),
        'timeout' => 15, // seconds per API call
    ],

    // Unpaid online orders are cancelled (and stock returned) after this many minutes.
    'unpaid_order_timeout' => (int) env('PAYMENT_TIMEOUT_MINUTES', 30),
];
