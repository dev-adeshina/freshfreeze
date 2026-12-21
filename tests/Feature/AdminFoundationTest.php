<?php

use Inertia\Testing\AssertableInertia as Assert;

test('admin routes render their Inertia pages', function (string $uri, string $component) {
    $this->get($uri)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['/admin', 'admin/Dashboard'],
    ['/admin/login', 'admin/SignIn'],
    ['/admin/products', 'admin/Products'],
    ['/admin/inventory', 'admin/Inventory'],
    ['/admin/orders', 'admin/Orders'],
    ['/admin/fulfilment', 'admin/Fulfilment'],
    ['/admin/delivery', 'admin/Delivery'],
    ['/admin/payments', 'admin/Payments'],
    ['/admin/customers', 'admin/Customers'],
    ['/admin/staff', 'admin/Staff'],
    ['/admin/reports', 'admin/Reports'],
]);

test('customer and prototype routes remain available', function () {
    $this->get('/shop')->assertOk();
    $this->get('/prototype/admin')->assertOk();
    $this->get('/mobile')->assertOk();
});
