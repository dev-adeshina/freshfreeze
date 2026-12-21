<?php

use Illuminate\Support\Facades\Route;

test('health endpoint returns a predictable response', function () {
    $response = $this->getJson('/api/v1/health');

    $response->assertOk()
        ->assertExactJsonStructure([
            'status',
            'service',
            'version',
            'checks' => ['application', 'database'],
        ])
        ->assertJson([
            'status' => 'ok',
            'service' => config('app.name'),
            'version' => 'v1',
            'checks' => [
                'application' => 'ok',
                'database' => 'ok',
            ],
        ]);
});

test('api not found responses use the documented format', function () {
    $response = $this->getJson('/api/v1/missing-route');

    $response->assertNotFound();
    expect($response->json('message'))->toBe('Route not found.');
    expect($response->json('errors'))->toBe([]);
});

test('api validation responses use the documented format', function () {
    Route::post('/api/v1/_foundation-validation', function () {
        request()->validate([
            'name' => ['required', 'string'],
        ]);

        return response()->json(['ok' => true]);
    })->middleware('api');

    $this->postJson('/api/v1/_foundation-validation', [])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'The name field is required.')
        ->assertJsonPath('errors.name.0', 'The name field is required.');
});
