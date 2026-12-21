<?php

use App\Http\Controllers\Api\V1\Auth\CustomerAuthController;
use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', HealthController::class)->name('health');

    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('/customer/otp/request', [CustomerAuthController::class, 'requestOtp'])
            ->middleware('throttle:customer-otp')
            ->name('customer.otp.request');

        Route::post('/customer/otp/verify', [CustomerAuthController::class, 'verifyOtp'])
            ->middleware('throttle:customer-otp-verify')
            ->name('customer.otp.verify');

        Route::middleware(['auth:sanctum', 'account.type:customer', 'abilities:customer:access'])->group(function (): void {
            Route::get('/customer/me', [CustomerAuthController::class, 'me'])->name('customer.me');
            Route::post('/customer/logout', [CustomerAuthController::class, 'logout'])->name('customer.logout');
        });
    });
});
