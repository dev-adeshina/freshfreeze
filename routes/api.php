<?php

use App\Http\Controllers\Api\V1\Auth\CustomerAuthController;
use App\Http\Controllers\Api\V1\Cart\CartController;
use App\Http\Controllers\Api\V1\Cart\CartPackageItemController;
use App\Http\Controllers\Api\V1\Catalog\ProductCategoryController as CatalogCategoryController;
use App\Http\Controllers\Api\V1\Catalog\ProductController as CatalogProductController;
use App\Http\Controllers\Api\V1\Customer\CustomerAddressController;
use App\Http\Controllers\Api\V1\Customer\CustomerNotificationController;
use App\Http\Controllers\Api\V1\Customer\CustomerProfileController;
use App\Http\Controllers\Api\V1\Customer\QuotationRequestController as ApiCustomerQuotationRequestController;
use App\Http\Controllers\Api\V1\Delivery\DeliveryZoneController as ApiDeliveryZoneController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\Inventory\AvailabilityController;
use App\Http\Controllers\Api\V1\Order\OrderController as ApiOrderController;
use App\Http\Controllers\Api\V1\Payment\FlutterwaveWebhookController;
use App\Http\Controllers\Api\V1\Payment\PaymentController as ApiPaymentController;
use App\Http\Controllers\Api\V1\Payment\PaystackWebhookController;
use App\Http\Controllers\Api\V1\Promotion\PromotionalPackageController as ApiPromotionalPackageController;
use App\Http\Controllers\Api\V1\WhatsApp\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', HealthController::class)->name('health');

    Route::prefix('categories')->name('categories.')->group(function (): void {
        Route::get('/', [CatalogCategoryController::class, 'index'])->name('index');
    });

    Route::prefix('products')->name('products.')->group(function (): void {
        Route::get('/', [CatalogProductController::class, 'index'])->name('index');
        Route::get('/{product}', [CatalogProductController::class, 'show'])
            ->where('product', '[A-Za-z0-9._-]+')
            ->name('show');
        Route::get('/{product}/recommendations', [CatalogProductController::class, 'recommendations'])
            ->where('product', '[A-Za-z0-9._-]+')
            ->name('recommendations');
    });

    Route::get('/inventory/availability', [AvailabilityController::class, 'index'])->name('inventory.availability');

    Route::get('/packages', [ApiPromotionalPackageController::class, 'index'])->name('packages.index');
    Route::get('/delivery-zones', [ApiDeliveryZoneController::class, 'index'])->name('delivery-zones.index');
    Route::post('/delivery-fee', [ApiDeliveryZoneController::class, 'quote'])->name('delivery-fee.quote');

    Route::post('/payments/paystack/webhook', PaystackWebhookController::class)->name('payments.paystack.webhook');
    Route::post('/payments/flutterwave/webhook', FlutterwaveWebhookController::class)->name('payments.flutterwave.webhook');

    Route::get('/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify'])->name('whatsapp.webhook.verify');
    Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'handle'])->name('whatsapp.webhook.handle');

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

    Route::prefix('customer')->name('customer.')
        ->middleware(['auth:sanctum', 'account.type:customer', 'abilities:customer:access'])
        ->group(function (): void {
            Route::get('/profile', [CustomerProfileController::class, 'show'])->name('profile.show');
            Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');
            Route::get('/notifications', [CustomerNotificationController::class, 'index'])->name('notifications.index');
            Route::post('/notifications/{notification}/read', [CustomerNotificationController::class, 'markAsRead'])
                ->whereUuid('notification')
                ->name('notifications.read');

            Route::get('/addresses', [CustomerAddressController::class, 'index'])->name('addresses.index');
            Route::post('/addresses', [CustomerAddressController::class, 'store'])->name('addresses.store');
            Route::get('/addresses/{address}', [CustomerAddressController::class, 'show'])
                ->whereNumber('address')
                ->name('addresses.show');
            Route::put('/addresses/{address}', [CustomerAddressController::class, 'update'])
                ->whereNumber('address')
                ->name('addresses.update');
            Route::delete('/addresses/{address}', [CustomerAddressController::class, 'destroy'])
                ->whereNumber('address')
                ->name('addresses.destroy');
            Route::post('/addresses/{address}/default', [CustomerAddressController::class, 'setDefault'])
                ->whereNumber('address')
                ->name('addresses.default');

            Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
            Route::get('/cart/recommendations', [CartController::class, 'recommendations'])->name('cart.recommendations');
            Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
            Route::put('/cart/items/{cartItem}', [CartController::class, 'update'])
                ->whereNumber('cartItem')
                ->name('cart.items.update');
            Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])
                ->whereNumber('cartItem')
                ->name('cart.items.destroy');
            Route::post('/cart/validate', [CartController::class, 'validateCart'])->name('cart.validate');
            Route::post('/cart/packages', [CartPackageItemController::class, 'store'])->name('cart.packages.store');
            Route::put('/cart/packages/{cartPackageItem}', [CartPackageItemController::class, 'update'])
                ->whereNumber('cartPackageItem')
                ->name('cart.packages.update');
            Route::delete('/cart/packages/{cartPackageItem}', [CartPackageItemController::class, 'destroy'])
                ->whereNumber('cartPackageItem')
                ->name('cart.packages.destroy');

            Route::prefix('quotation-requests')->name('quotation-requests.')->group(function (): void {
                Route::get('/', [ApiCustomerQuotationRequestController::class, 'index'])->name('index');
                Route::post('/', [ApiCustomerQuotationRequestController::class, 'store'])->name('store');
            });

            Route::prefix('orders')->name('orders.')->group(function (): void {
                Route::get('/', [ApiOrderController::class, 'index'])->name('index');
                Route::post('/', [ApiOrderController::class, 'store'])->name('store');
                Route::get('/{order}', [ApiOrderController::class, 'show'])
                    ->whereNumber('order')
                    ->name('show');
                Route::get('/{order}/tracking', [ApiOrderController::class, 'tracking'])
                    ->whereNumber('order')
                    ->name('tracking');
                Route::post('/{order}/cancel', [ApiOrderController::class, 'cancel'])
                    ->whereNumber('order')
                    ->name('cancel');
                Route::post('/{order}/payments/bank-transfer', [ApiPaymentController::class, 'storeBankTransfer'])
                    ->whereNumber('order')
                    ->name('payments.bank-transfer.store');
                Route::post('/{order}/payments/paystack', [ApiPaymentController::class, 'storePaystack'])
                    ->whereNumber('order')
                    ->name('payments.paystack.store');
                Route::post('/{order}/payments/flutterwave', [ApiPaymentController::class, 'storeFlutterwave'])
                    ->whereNumber('order')
                    ->name('payments.flutterwave.store');
            });

            Route::prefix('payments')->name('payments.')->group(function (): void {
                Route::get('/{payment}', [ApiPaymentController::class, 'show'])
                    ->whereNumber('payment')
                    ->name('show');
                Route::post('/{payment}/verify', [ApiPaymentController::class, 'verify'])
                    ->whereNumber('payment')
                    ->name('verify');
                Route::post('/{payment}/reference', [ApiPaymentController::class, 'captureReference'])
                    ->whereNumber('payment')
                    ->name('reference');
            });
        });
});
