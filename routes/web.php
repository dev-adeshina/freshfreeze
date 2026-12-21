<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Customer web foundation (Unit 003)
|--------------------------------------------------------------------------
| Public/customer routes rendered by Inertia React pages using mock data.
| No live backend API assumptions.
*/
Route::inertia('/', 'customer/Home')->name('home');
Route::inertia('/about', 'customer/About')->name('about');
Route::inertia('/contact', 'customer/Contact')->name('contact');
Route::inertia('/privacy-policy', 'customer/PrivacyPolicy')->name('privacy');
Route::inertia('/terms', 'customer/Terms')->name('terms');

Route::inertia('/shop', 'customer/Catalogue')->name('shop');
Route::get('/products/{id}', fn (string $id) => inertia('customer/ProductDetail', ['id' => $id]))->name('product');
Route::inertia('/cart', 'customer/Cart')->name('cart');
Route::inertia('/checkout', 'customer/Checkout')->name('checkout');
Route::inertia('/order-confirmation', 'customer/OrderConfirmation')->name('confirmation');
Route::inertia('/account', 'customer/Profile')->name('account');
Route::inertia('/profile', 'customer/Profile')->name('profile');
Route::inertia('/orders', 'customer/Orders')->name('orders');
Route::inertia('/track-order', 'customer/TrackOrder')->name('track-order');

/*
|--------------------------------------------------------------------------
| Administrative dashboard foundation (Unit 004)
|--------------------------------------------------------------------------
| Inertia React admin pages using a separate layout from customer pages.
| Navigation and placeholders are presentational; no staff auth is assumed.
*/
Route::inertia('/admin', 'admin/Dashboard')->name('admin.dashboard');
Route::inertia('/admin/login', 'admin/SignIn')->name('admin.login');
Route::inertia('/admin/products', 'admin/Products')->name('admin.products');
Route::inertia('/admin/inventory', 'admin/Inventory')->name('admin.inventory');
Route::inertia('/admin/orders', 'admin/Orders')->name('admin.orders');
Route::inertia('/admin/fulfilment', 'admin/Fulfilment')->name('admin.fulfilment');
Route::inertia('/admin/delivery', 'admin/Delivery')->name('admin.delivery');
Route::inertia('/admin/payments', 'admin/Payments')->name('admin.payments');
Route::inertia('/admin/customers', 'admin/Customers')->name('admin.customers');
Route::inertia('/admin/staff', 'admin/Staff')->name('admin.staff');
Route::inertia('/admin/reports', 'admin/Reports')->name('admin.reports');

/*
|--------------------------------------------------------------------------
| Existing prototype/mobile routes (kept from Unit 001)
|--------------------------------------------------------------------------
| The original admin prototype screens moved under /prototype/admin so the
| canonical /admin paths can render the Unit 004 foundation.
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
