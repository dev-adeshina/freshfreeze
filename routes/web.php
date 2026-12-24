<?php

use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\Catalog\ProductCategoryController as AdminProductCategoryController;
use App\Http\Controllers\Admin\Catalog\ProductController as AdminProductController;
use App\Http\Controllers\Admin\Catalog\ProductRecommendationController as AdminProductRecommendationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Delivery\DeliveryOperationsController as AdminDeliveryOperationsController;
use App\Http\Controllers\Admin\Delivery\DeliveryZoneController as AdminDeliveryZoneController;
use App\Http\Controllers\Admin\Delivery\RiderController as AdminRiderController;
use App\Http\Controllers\Admin\Fulfillment\FulfillmentController;
use App\Http\Controllers\Admin\Inventory\InventoryBatchController;
use App\Http\Controllers\Admin\Inventory\PreOrderController;
use App\Http\Controllers\Admin\Order\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\Payment\PaymentTransactionController as AdminPaymentTransactionController;
use App\Http\Controllers\Admin\Pricing\VariationPriceController as AdminVariationPriceController;
use App\Http\Controllers\Admin\Promotion\PromotionalPackageController as AdminPromotionalPackageController;
use App\Http\Controllers\Admin\Promotion\QuotationRequestController as AdminQuotationRequestController;
use App\Http\Controllers\Admin\StaffRoleController;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\StaffAuthController;
use App\Http\Controllers\Auth\StaffNewPasswordController;
use App\Http\Controllers\Auth\StaffPasswordResetLinkController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CartPackageItemController;
use App\Http\Controllers\Customer\CatalogController as CustomerCatalogController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\CustomerAddressController as CustomerWebAddressController;
use App\Http\Controllers\Customer\CustomerProfileController as CustomerWebProfileController;
use App\Http\Controllers\Customer\CustomerProfilePageController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Customer\QuotationRequestController as CustomerQuotationRequestController;
use App\Http\Controllers\Payment\FlutterwaveCallbackController;
use App\Http\Controllers\Payment\PaystackCallbackController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Customer web foundation
|--------------------------------------------------------------------------
*/
Route::get('/', [CustomerCatalogController::class, 'home'])->name('home');
Route::inertia('/about', 'customer/About')->name('about');
Route::inertia('/contact', 'customer/Contact')->name('contact');
Route::inertia('/privacy-policy', 'customer/PrivacyPolicy')->name('privacy');
Route::inertia('/terms', 'customer/Terms')->name('terms');

Route::get('/shop', [CustomerCatalogController::class, 'index'])->name('shop');
Route::get('/products/{product}', [CustomerCatalogController::class, 'show'])
    ->where('product', '[A-Za-z0-9._-]+')
    ->name('product');
Route::get('/cart', [CartController::class, 'show'])->name('cart');
Route::middleware(['auth:web', 'account.type:customer'])->group(function (): void {
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])
        ->whereNumber('order')
        ->name('orders.cancel');
    Route::post('/orders/{order}/reorder', [OrderController::class, 'reorder'])
        ->whereNumber('order')
        ->name('orders.reorder');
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
    Route::get('/quotations', [CustomerQuotationRequestController::class, 'index'])->name('quotations.index');
    Route::post('/quotations', [CustomerQuotationRequestController::class, 'store'])->name('quotations.store');
});
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout', [OrderController::class, 'store'])
    ->middleware(['auth:web', 'account.type:customer'])
    ->name('checkout.store');
Route::get('/order-confirmation', [OrderController::class, 'confirmation'])->name('confirmation');

Route::middleware(['auth:web', 'account.type:customer'])->group(function (): void {
    Route::post('/orders/{order}/payments/bank-transfer', [CustomerPaymentController::class, 'initiateBankTransfer'])
        ->whereNumber('order')
        ->name('orders.payments.bank-transfer.store');
    Route::post('/orders/{order}/payments/paystack', [CustomerPaymentController::class, 'initiatePaystack'])
        ->whereNumber('order')
        ->name('orders.payments.paystack.store');
    Route::post('/orders/{order}/payments/flutterwave', [CustomerPaymentController::class, 'initiateFlutterwave'])
        ->whereNumber('order')
        ->name('orders.payments.flutterwave.store');
    Route::post('/payments/{payment}/verify', [CustomerPaymentController::class, 'verify'])
        ->whereNumber('payment')
        ->name('payments.verify');
    Route::post('/payments/{payment}/reference', [CustomerPaymentController::class, 'captureReference'])
        ->whereNumber('payment')
        ->name('payments.reference.store');
});
Route::get('/payments/paystack/callback', PaystackCallbackController::class)->name('payments.paystack.callback');
Route::get('/payments/flutterwave/callback', FlutterwaveCallbackController::class)->name('payments.flutterwave.callback');
Route::get('/account', [CustomerProfilePageController::class, 'show'])->name('account');
Route::get('/profile', [CustomerProfilePageController::class, 'show'])->name('profile');
Route::get('/orders', [OrderController::class, 'index'])->name('orders');
Route::get('/track-order', [OrderController::class, 'tracking'])->name('track-order');

Route::prefix('customer')->name('customer.')->group(function (): void {
    Route::middleware('guest:web')->group(function (): void {
        Route::get('/login', [CustomerAuthController::class, 'create'])->name('login');
        Route::post('/login/otp', [CustomerAuthController::class, 'requestOtp'])->middleware('throttle:customer-otp')->name('login.otp');
        Route::get('/login/verify', [CustomerAuthController::class, 'showVerify'])->name('login.verify');
        Route::post('/login/verify', [CustomerAuthController::class, 'verify'])->middleware('throttle:customer-otp-verify')->name('login.verify.store');
    });

    Route::middleware(['auth:web', 'account.type:customer'])->group(function (): void {
        Route::post('/logout', [CustomerAuthController::class, 'destroy'])->name('logout');
        Route::put('/profile', [CustomerWebProfileController::class, 'update'])->name('profile.update');

        Route::post('/addresses', [CustomerWebAddressController::class, 'store'])->name('addresses.store');
        Route::put('/addresses/{address}', [CustomerWebAddressController::class, 'update'])
            ->whereNumber('address')
            ->name('addresses.update');
        Route::delete('/addresses/{address}', [CustomerWebAddressController::class, 'destroy'])
            ->whereNumber('address')
            ->name('addresses.destroy');
        Route::post('/addresses/{address}/default', [CustomerWebAddressController::class, 'setDefault'])
            ->whereNumber('address')
            ->name('addresses.default');
    });
});

/*
|--------------------------------------------------------------------------
| Administrative dashboard (Unit 006: staff auth context)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest:staff')->group(function (): void {
        Route::get('/login', [StaffAuthController::class, 'create'])->name('login');
        Route::post('/login', [StaffAuthController::class, 'store'])->middleware('throttle:staff-login')->name('login.store');

        Route::get('/forgot-password', [StaffPasswordResetLinkController::class, 'create'])->name('password.request');
        Route::post('/forgot-password', [StaffPasswordResetLinkController::class, 'store'])->middleware('throttle:staff-login')->name('password.email');
        Route::get('/reset-password/{token}', [StaffNewPasswordController::class, 'create'])->name('password.reset');
        Route::post('/reset-password', [StaffNewPasswordController::class, 'store'])->middleware('throttle:staff-login')->name('password.store');
    });

    Route::middleware(['auth:staff', 'account.type:staff'])->group(function (): void {
        Route::post('/logout', [StaffAuthController::class, 'destroy'])->name('logout');
        Route::get('/', [DashboardController::class, '__invoke'])->name('dashboard');
        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{notification}/read', [AdminNotificationController::class, 'markAsRead'])
            ->whereUuid('notification')
            ->name('notifications.read');

        Route::get('/products', [AdminProductController::class, 'index'])->name('products');
        Route::get('/products/search', [AdminProductController::class, 'search'])->name('products.search');

        Route::prefix('products')->name('products.')->group(function (): void {
            Route::get('/create', [AdminProductController::class, 'create'])->name('create');
            Route::post('/', [AdminProductController::class, 'store'])
                ->middleware('permission:catalog.manage')
                ->name('store');
            Route::get('/{product}', [AdminProductController::class, 'show'])
                ->whereNumber('product')
                ->name('show');
            Route::get('/{product}/edit', [AdminProductController::class, 'edit'])
                ->whereNumber('product')
                ->name('edit');
            Route::put('/{product}', [AdminProductController::class, 'update'])
                ->whereNumber('product')
                ->middleware('permission:catalog.manage')
                ->name('update');
            Route::post('/{product}/publish', [AdminProductController::class, 'publish'])
                ->whereNumber('product')
                ->middleware('permission:catalog.manage')
                ->name('publish');
            Route::post('/{product}/unpublish', [AdminProductController::class, 'unpublish'])
                ->whereNumber('product')
                ->middleware('permission:catalog.manage')
                ->name('unpublish');

            Route::prefix('{product}/recommendations')->name('recommendations.')->group(function (): void {
                Route::post('/', [AdminProductRecommendationController::class, 'store'])
                    ->whereNumber('product')
                    ->middleware('permission:catalog.manage')
                    ->name('store');
                Route::put('/{recommendation}', [AdminProductRecommendationController::class, 'update'])
                    ->whereNumber('product')
                    ->whereNumber('recommendation')
                    ->middleware('permission:catalog.manage')
                    ->name('update');
                Route::post('/{recommendation}/activate', [AdminProductRecommendationController::class, 'activate'])
                    ->whereNumber('product')
                    ->whereNumber('recommendation')
                    ->middleware('permission:catalog.manage')
                    ->name('activate');
                Route::post('/{recommendation}/deactivate', [AdminProductRecommendationController::class, 'deactivate'])
                    ->whereNumber('product')
                    ->whereNumber('recommendation')
                    ->middleware('permission:catalog.manage')
                    ->name('deactivate');
                Route::delete('/{recommendation}', [AdminProductRecommendationController::class, 'destroy'])
                    ->whereNumber('product')
                    ->whereNumber('recommendation')
                    ->middleware('permission:catalog.manage')
                    ->name('destroy');
            });
        });

        Route::prefix('categories')->name('categories.')->group(function (): void {
            Route::get('/', [AdminProductCategoryController::class, 'index'])->name('index');
            Route::get('/create', [AdminProductCategoryController::class, 'create'])->name('create');
            Route::post('/', [AdminProductCategoryController::class, 'store'])
                ->middleware('permission:catalog.manage')
                ->name('store');
            Route::get('/{category}/edit', [AdminProductCategoryController::class, 'edit'])
                ->whereNumber('category')
                ->name('edit');
            Route::put('/{category}', [AdminProductCategoryController::class, 'update'])
                ->whereNumber('category')
                ->middleware('permission:catalog.manage')
                ->name('update');
        });
        Route::put('/variations/{variation}/price', [AdminVariationPriceController::class, 'update'])
            ->whereNumber('variation')
            ->middleware('permission:pricing.manage')
            ->name('variations.price.update');
        Route::get('/inventory', [InventoryBatchController::class, 'index'])->name('inventory');
        Route::post('/inventory/receipts', [InventoryBatchController::class, 'storeReceipt'])
            ->middleware('permission:inventory.manage')
            ->name('inventory.receipts.store');
        Route::post('/inventory/batches/{batch}/adjustments', [InventoryBatchController::class, 'storeAdjustment'])
            ->whereNumber('batch')
            ->middleware('permission:inventory.manage')
            ->name('inventory.batches.adjustments.store');
        Route::get('/pre-orders', [PreOrderController::class, 'index'])->name('pre-orders');
        Route::post('/pre-orders/{preOrder}/release', [PreOrderController::class, 'release'])
            ->whereNumber('preOrder')
            ->middleware('permission:orders.release-preorder')
            ->name('pre-orders.release');
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])
            ->whereNumber('order')
            ->name('orders.show');
        Route::post('/orders/{order}/status', [AdminOrderController::class, 'transition'])
            ->whereNumber('order')
            ->middleware('permission:orders.manage')
            ->name('orders.status');
        Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])
            ->whereNumber('order')
            ->middleware('permission:orders.manage')
            ->name('orders.cancel');
        Route::get('/fulfilment', [FulfillmentController::class, 'index'])->name('fulfilment');
        Route::post('/fulfilment/items/{orderItem}/pick', [FulfillmentController::class, 'pick'])
            ->whereNumber('orderItem')
            ->middleware('permission:orders.manage')
            ->name('fulfilment.items.pick');
        Route::post('/fulfilment/items/{orderItem}/measurements', [FulfillmentController::class, 'measure'])
            ->whereNumber('orderItem')
            ->middleware('permission:orders.manage')
            ->name('fulfilment.items.measurements.store');
        Route::post('/fulfilment/items/{orderItem}/pack', [FulfillmentController::class, 'pack'])
            ->whereNumber('orderItem')
            ->middleware('permission:orders.manage')
            ->name('fulfilment.items.pack');
        Route::get('/delivery', [AdminDeliveryZoneController::class, 'index'])->name('delivery.index');
        Route::post('/delivery-zones', [AdminDeliveryZoneController::class, 'store'])
            ->middleware('permission:delivery.manage')
            ->name('delivery-zones.store');
        Route::put('/delivery-zones/{deliveryZone}', [AdminDeliveryZoneController::class, 'update'])
            ->whereNumber('deliveryZone')
            ->middleware('permission:delivery.manage')
            ->name('delivery-zones.update');
        Route::post('/riders', [AdminRiderController::class, 'store'])
            ->middleware('permission:delivery.manage')
            ->name('riders.store');
        Route::put('/riders/{rider}', [AdminRiderController::class, 'update'])
            ->whereNumber('rider')
            ->middleware('permission:delivery.manage')
            ->name('riders.update');
        Route::post('/delivery/orders/{order}/assignments', [AdminDeliveryOperationsController::class, 'assignRider'])
            ->whereNumber('order')
            ->middleware('permission:delivery.manage')
            ->name('delivery.orders.riders.assign');
        Route::post('/delivery/assignments/{assignment}/status', [AdminDeliveryOperationsController::class, 'updateStatus'])
            ->whereNumber('assignment')
            ->middleware('permission:delivery.manage')
            ->name('delivery.assignments.status');
        Route::get('/payments', [AdminPaymentTransactionController::class, 'index'])->name('payments');
        Route::put('/payments/gateway', [AdminPaymentTransactionController::class, 'updateGateway'])
            ->middleware('permission:payments.manage-gateways')
            ->name('payments.gateway.update');
        Route::post('/payments/{payment}/verify', [AdminPaymentTransactionController::class, 'verify'])
            ->whereNumber('payment')
            ->middleware('permission:payments.verify')
            ->name('payments.verify');
        Route::post('/payments/{payment}/fail', [AdminPaymentTransactionController::class, 'fail'])
            ->whereNumber('payment')
            ->middleware('permission:payments.verify')
            ->name('payments.fail');
        Route::inertia('/customers', 'admin/Customers')->name('customers');
        Route::inertia('/staff', 'admin/Staff')->name('staff');
        Route::put('/staff/{user}/roles', [StaffRoleController::class, 'update'])
            ->middleware('permission:manage-staff')
            ->name('staff.roles.update');
        Route::inertia('/reports', 'admin/Reports')->name('reports');
        Route::get('/packages', [AdminPromotionalPackageController::class, 'index'])->name('packages.index');
        Route::post('/packages', [AdminPromotionalPackageController::class, 'store'])
            ->middleware('permission:promotions.manage')
            ->name('packages.store');
        Route::put('/packages/{package}', [AdminPromotionalPackageController::class, 'update'])
            ->whereNumber('package')
            ->middleware('permission:promotions.manage')
            ->name('packages.update');
        Route::get('/quotations', [AdminQuotationRequestController::class, 'index'])->name('quotations.index');
        Route::post('/quotations/{quotationRequest}/review', [AdminQuotationRequestController::class, 'review'])
            ->whereNumber('quotationRequest')
            ->middleware('permission:promotions.manage')
            ->name('quotations.review');
    });
});

/*
|--------------------------------------------------------------------------
| Existing prototype/mobile routes (kept from Unit 001)
|--------------------------------------------------------------------------
*/
Route::inertia('/prototype/admin', 'prototype/Experience', ['screen' => 'admin-dashboard'])->name('prototype.admin.dashboard');
Route::inertia('/prototype/admin/catalogue', 'prototype/Experience', ['screen' => 'admin-catalogue'])->name('prototype.admin.catalogue');
Route::inertia('/prototype/admin/inventory', 'prototype/Experience', ['screen' => 'admin-inventory'])->name('prototype.admin.inventory');
Route::inertia('/prototype/admin/orders', 'prototype/Experience', ['screen' => 'admin-orders'])->name('prototype.admin.orders');
Route::inertia('/prototype/admin/fulfilment', 'prototype/Experience', ['screen' => 'admin-fulfilment'])->name('prototype.admin.fulfilment');
Route::inertia('/prototype/admin/delivery', 'prototype/Experience', ['screen' => 'admin-delivery'])->name('prototype.admin.delivery');
Route::inertia('/prototype/admin/payments', 'prototype/Experience', ['screen' => 'admin-payments'])->name('prototype.admin.payments');
Route::inertia('/prototype/admin/staff', 'prototype/Experience', ['screen' => 'admin-staff'])->name('prototype.admin.staff');
Route::inertia('/prototype/admin/reporting', 'prototype/Experience', ['screen' => 'admin-reporting'])->name('prototype.admin.reporting');

Route::inertia('/mobile', 'prototype/Experience', ['screen' => 'mobile'])->name('mobile');

Route::inertia('/ui-system', 'ui-system/Showcase')->name('ui-system');

Route::fallback(function () {
    if (request()->is('api/*')) {
        return response()->json([
            'message' => 'Route not found.',
            'errors' => (object) [],
        ], 404);
    }

    return Inertia::render('customer/NotFound')->toResponse(request())->setStatusCode(404);
});
