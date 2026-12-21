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
| Existing prototype/admin/mobile routes (kept from Unit 001)
|--------------------------------------------------------------------------
*/
Route::inertia('/admin', 'prototype/Experience', ['screen' => 'admin-dashboard'])->name('admin.dashboard');
Route::inertia('/admin/catalogue', 'prototype/Experience', ['screen' => 'admin-catalogue'])->name('admin.catalogue');
Route::inertia('/admin/inventory', 'prototype/Experience', ['screen' => 'admin-inventory'])->name('admin.inventory');
Route::inertia('/admin/orders', 'prototype/Experience', ['screen' => 'admin-orders'])->name('admin.orders');
Route::inertia('/admin/fulfilment', 'prototype/Experience', ['screen' => 'admin-fulfilment'])->name('admin.fulfilment');
Route::inertia('/admin/delivery', 'prototype/Experience', ['screen' => 'admin-delivery'])->name('admin.delivery');
Route::inertia('/admin/payments', 'prototype/Experience', ['screen' => 'admin-payments'])->name('admin.payments');
Route::inertia('/admin/staff', 'prototype/Experience', ['screen' => 'admin-staff'])->name('admin.staff');
Route::inertia('/admin/reporting', 'prototype/Experience', ['screen' => 'admin-reporting'])->name('admin.reporting');

Route::inertia('/mobile', 'prototype/Experience', ['screen' => 'mobile'])->name('mobile');

Route::inertia('/ui-system', 'ui-system/Showcase')->name('ui-system');

Route::fallback(fn () => Inertia::render('customer/NotFound')->toResponse(request())->setStatusCode(404));
