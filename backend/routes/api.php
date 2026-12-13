<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CourierController;
use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::middleware('throttle:auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
    });

    Route::get('email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware('signed')->name('verification.verify');

    Route::get('config', [CatalogController::class, 'config']);
    Route::get('terms', [CatalogController::class, 'terms']);
    Route::get('plans', [CatalogController::class, 'plans']);
    Route::get('menus', [CatalogController::class, 'index']);
    Route::get('menus/{menu:slug}', [CatalogController::class, 'show']);

    Route::post('webhooks/midtrans', MidtransWebhookController::class);

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1');
        Route::post('terms/accept', [AccountController::class, 'acceptTerms']);

        Route::middleware('role:pelanggan')->group(function () {
            Route::put('profile', [AccountController::class, 'updateProfile']);
            Route::get('preferences', [AccountController::class, 'preferences']);
            Route::put('preferences', [AccountController::class, 'updatePreferences']);
            Route::get('addresses', [AccountController::class, 'addresses']);
            Route::post('addresses', [AccountController::class, 'storeAddress']);
            Route::put('addresses/{address}', [AccountController::class, 'updateAddress'])->can('update', 'address');
            Route::delete('addresses/{address}', [AccountController::class, 'destroyAddress'])->can('delete', 'address');

            Route::get('orders', [OrderController::class, 'index']);
            Route::get('orders/{order:code}', [OrderController::class, 'show'])->can('view', 'order');
            Route::post('orders/{order:code}/sync', [OrderController::class, 'sync'])->can('view', 'order');
            Route::get('subscriptions', [SubscriptionController::class, 'index']);
            Route::get('subscriptions/{subscription:code}', [SubscriptionController::class, 'show'])->can('view', 'subscription');
            Route::post('deliveries/{delivery:code}/reviews', [OrderController::class, 'review'])->can('view', 'delivery');

            Route::middleware('ready')->group(function () {
                Route::post('checkout/quote', [OrderController::class, 'quote']);
                Route::post('orders', [OrderController::class, 'store']);
                Route::post('orders/{order:code}/pay', [OrderController::class, 'pay'])->can('view', 'order');
                Route::post('orders/{order:code}/simulate', [OrderController::class, 'simulate'])->can('view', 'order');
                Route::post('subscriptions', [SubscriptionController::class, 'store']);
                Route::put('subscription-days/{day}', [SubscriptionController::class, 'chooseMenu'])->can('update', 'day');
                Route::post('subscription-days/{day}/skip', [SubscriptionController::class, 'skip'])->can('update', 'day');
            });
        });

        Route::prefix('courier')->middleware('role:kurir')->group(function () {
            Route::get('deliveries', [CourierController::class, 'index']);
            Route::patch('deliveries/{delivery:code}', [CourierController::class, 'update'])->can('deliver', 'delivery');
        });
    });
});
