<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'prototype/Experience', ['screen' => 'home'])->name('home');
Route::inertia('/about', 'prototype/Experience', ['screen' => 'about'])->name('about');
Route::inertia('/contact', 'prototype/Experience', ['screen' => 'contact'])->name('contact');
Route::inertia('/privacy-policy', 'prototype/Experience', ['screen' => 'privacy'])->name('privacy');
Route::inertia('/terms', 'prototype/Experience', ['screen' => 'terms'])->name('terms');

Route::inertia('/shop', 'prototype/Experience', ['screen' => 'shop'])->name('shop');
Route::inertia('/products/{id}', 'prototype/Experience', ['screen' => 'product'])->name('product');
Route::inertia('/cart', 'prototype/Experience', ['screen' => 'cart'])->name('cart');
Route::inertia('/checkout', 'prototype/Experience', ['screen' => 'checkout'])->name('checkout');
Route::inertia('/order-confirmation', 'prototype/Experience', ['screen' => 'confirmation'])->name('confirmation');
Route::inertia('/account', 'prototype/Experience', ['screen' => 'account'])->name('account');
Route::inertia('/orders', 'prototype/Experience', ['screen' => 'orders'])->name('orders');
Route::inertia('/track-order', 'prototype/Experience', ['screen' => 'track-order'])->name('track-order');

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
