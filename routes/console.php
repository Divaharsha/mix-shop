<?php

use App\Services\OrderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Online orders whose payment never completed: cancel them and return the stock.
| Production needs the scheduler running every minute:
|   * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
*/
Artisan::command('orders:expire-unpaid {--minutes= : Override PAYMENT_TIMEOUT_MINUTES}', function (OrderService $orders) {
    $minutes = (int) ($this->option('minutes') ?: config('payments.unpaid_order_timeout', 30));
    $count = $orders->expireUnpaidOnlineOrders($minutes);
    $this->info("Cancelled {$count} unpaid online order(s) older than {$minutes} minutes.");
})->purpose('Cancel online-payment orders that were never paid and restock them');

Schedule::command('orders:expire-unpaid')->everyFiveMinutes()->withoutOverlapping();
