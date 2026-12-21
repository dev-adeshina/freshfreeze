<?php

use Inertia\Testing\AssertableInertia as Assert;

test('customer routes render their Inertia pages', function (string $uri, string $component) {
    $this->get($uri)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['/', 'customer/Home'],
    ['/about', 'customer/About'],
    ['/contact', 'customer/Contact'],
    ['/privacy-policy', 'customer/PrivacyPolicy'],
    ['/terms', 'customer/Terms'],
    ['/shop', 'customer/Catalogue'],
    ['/products/sample-product', 'customer/ProductDetail'],
    ['/cart', 'customer/Cart'],
    ['/checkout', 'customer/Checkout'],
    ['/order-confirmation', 'customer/OrderConfirmation'],
    ['/account', 'customer/Profile'],
    ['/profile', 'customer/Profile'],
    ['/orders', 'customer/Orders'],
    ['/track-order', 'customer/TrackOrder'],
]);

test('unknown web routes render the customer not found page', function () {
    $this->get('/definitely-unknown-route')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('customer/NotFound'));
});
