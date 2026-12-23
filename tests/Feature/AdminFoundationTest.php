<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('admin routes render their Inertia pages for authenticated staff', function (string $uri, string $component) {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff, 'staff')
        ->get($uri)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['/admin', 'admin/Dashboard'],
    ['/admin/products', 'admin/Products'],
    ['/admin/inventory', 'admin/Inventory'],
    ['/admin/orders', 'admin/Orders'],
    ['/admin/pre-orders', 'admin/PreOrders'],
    ['/admin/fulfilment', 'admin/Fulfilment'],
    ['/admin/delivery', 'admin/Delivery'],
    ['/admin/payments', 'admin/Payments'],
    ['/admin/customers', 'admin/Customers'],
    ['/admin/staff', 'admin/Staff'],
    ['/admin/reports', 'admin/Reports'],
]);

test('admin login page renders for guests', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/SignIn'));
});

test('customer and prototype routes remain available', function () {
    $this->get('/shop')->assertOk();
    $this->get('/prototype/admin')->assertOk();
    $this->get('/mobile')->assertOk();
});
