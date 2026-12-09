<?php

use App\Models\Checkout;
use App\Models\Order;
use App\Services\CheckoutService;
use App\Services\OrderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Release stock held by checkouts that were never paid.
Artisan::command('checkouts:expire', function (CheckoutService $checkouts) {
    $expired = Checkout::where('payment_status', 'unpaid')->where('expires_at', '<', now())->get();
    $expired->each(fn ($c) => $checkouts->expire($c));
    $this->info("Expired {$expired->count()} checkout(s).");
})->purpose('Cancel unpaid checkouts past their payment window');

// Buyers often forget to press "Order received".
Artisan::command('orders:auto-complete', function (OrderService $orders) {
    $due = Order::where('status', 'shipped')->where('shipped_at', '<', now()->subDays(Order::AUTO_COMPLETE_DAYS))->get();
    $due->each(fn ($o) => $orders->advance($o, 'completed'));
    $this->info("Completed {$due->count()} order(s).");
})->purpose('Complete orders shipped more than '.Order::AUTO_COMPLETE_DAYS.' days ago');

Schedule::command('checkouts:expire')->everyFiveMinutes();
Schedule::command('orders:auto-complete')->daily();
