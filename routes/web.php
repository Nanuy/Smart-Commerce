<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Seller;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

// Public: guests can browse and chat. Login is asked for only at cart / checkout.
Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('/products/{product}', [ShopController::class, 'product'])->name('products.show');
Route::get('/stores/{store}', [ShopController::class, 'store'])->name('stores.show');

// Product photos, used only when the public/storage link is missing.
Route::get('/media/{path}', function (string $path) {
    abort_unless(str_starts_with($path, 'products/') && ! str_contains($path, '..'), 404);
    abort_unless(\Illuminate\Support\Facades\Storage::disk('public')->exists($path), 404);

    return \Illuminate\Support\Facades\Storage::disk('public')->response($path);
})->where('path', '.*')->name('media.show');

Route::post('/chat', [ChatController::class, 'message'])->name('chat.message');
Route::post('/chat/messages/{message}/rate', [ChatController::class, 'rate'])->name('chat.rate');
Route::post('/chat/reset', [ChatController::class, 'reset'])->name('chat.reset');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/{product}', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::patch('/cart/items/{item}/accept-price', [CartController::class, 'acceptPrice'])->name('cart.accept-price');
    Route::delete('/cart/items/{item}', [CartController::class, 'remove'])->name('cart.remove');

    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'place'])->name('checkout.place');
    Route::get('/checkout/{checkout}/pay', [CheckoutController::class, 'payment'])->name('checkout.payment');
    Route::post('/checkout/{checkout}/pay', [CheckoutController::class, 'pay'])->name('checkout.pay');
    Route::post('/checkout/{checkout}/cancel', [CheckoutController::class, 'cancel'])->name('checkout.cancel');
    Route::get('/checkout/{checkout}/done', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/received', [OrderController::class, 'received'])->name('orders.received');
    Route::post('/orders/{order}/reviews/{product}', [ReviewController::class, 'store'])->name('reviews.store');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    // Becoming a seller
    Route::get('/sell', [Seller\OnboardingController::class, 'create'])->name('seller.onboarding');
    Route::post('/sell', [Seller\OnboardingController::class, 'store']);
    Route::get('/sell/status', [Seller\OnboardingController::class, 'status'])->name('seller.status');
    Route::post('/sell/reapply', [Seller\OnboardingController::class, 'reapply'])->name('seller.reapply');

    Route::middleware('seller')->prefix('seller')->name('seller.')->group(function () {
        Route::get('/', Seller\DashboardController::class)->name('dashboard');
        Route::get('/products', [Seller\ProductController::class, 'index'])->name('products.index');
        Route::get('/products/new', [Seller\ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [Seller\ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [Seller\ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [Seller\ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/status', [Seller\ProductController::class, 'setStatus'])->name('products.status');
        Route::get('/orders', [Seller\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Seller\OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/advance', [Seller\OrderController::class, 'advance'])->name('orders.advance');
        Route::post('/orders/{order}/cancel', [Seller\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('/reviews', [Seller\ReviewController::class, 'index'])->name('reviews.index');
        Route::post('/reviews/{review}/reply', [Seller\ReviewController::class, 'reply'])->name('reviews.reply');
        Route::get('/reports', Seller\ReportController::class)->name('reports');
        Route::get('/certifications/{certification}/document', [Seller\ProductController::class, 'certificationDocument'])->name('certifications.document');
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('/sellers', [Admin\SellerController::class, 'index'])->name('sellers.index');
        Route::post('/sellers/{store}/decide', [Admin\SellerController::class, 'decide'])->name('sellers.decide');
        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');
        Route::get('/products', [Admin\ProductController::class, 'index'])->name('products.index');
        Route::post('/products/{product}/remove', [Admin\ProductController::class, 'remove'])->name('products.remove');
        Route::post('/products/{product}/restore', [Admin\ProductController::class, 'restore'])->name('products.restore');
        Route::get('/faqs', [Admin\FaqController::class, 'index'])->name('faqs.index');
        Route::post('/faqs', [Admin\FaqController::class, 'store'])->name('faqs.store');
        Route::delete('/faqs/{faq}', [Admin\FaqController::class, 'destroy'])->name('faqs.destroy');
        Route::get('/certifications', [Admin\CertificationController::class, 'index'])->name('certifications.index');
        Route::post('/certifications/{certification}/decide', [Admin\CertificationController::class, 'decide'])->name('certifications.decide');
        Route::get('/certifications/{certification}/document', [Admin\CertificationController::class, 'document'])->name('certifications.document');
    });
});
