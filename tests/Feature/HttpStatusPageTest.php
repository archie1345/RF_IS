<?php

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('browser http errors render the dedicated status page', function () {
    $this->get('/missing-http-status-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 404)
            ->where('statusText', 'Not Found'));
});

test('explicit browser errors use the same dedicated status page', function () {
    Route::middleware('web')->get('/testing/forbidden-status-page', fn () => abort(403));

    $this->get('/testing/forbidden-status-page')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 403)
            ->where('statusText', 'Forbidden'));
});

test('bad request 400 renders the dedicated status page gracefully', function () {
    Route::middleware('web')->get('/testing/bad-request-page', fn () => abort(400, 'Invalid request parameter'));

    $this->get('/testing/bad-request-page')
        ->assertStatus(400)
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 400)
            ->where('statusText', 'Bad Request'));
});

test('method not allowed 405 renders dedicated status page and preserves allow header', function () {
    Route::middleware('web')->post('/testing/post-only-route', fn () => response()->noContent());

    $response = $this->get('/testing/post-only-route');

    $response->assertStatus(405)
        ->assertHeader('Allow', 'POST')
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 405)
            ->where('statusText', 'Method Not Allowed'));
});

test('page expired 419 renders dedicated status page gracefully', function () {
    Route::middleware('web')->get('/testing/page-expired-page', fn () => abort(419, 'CSRF token mismatch'));

    $this->get('/testing/page-expired-page')
        ->assertStatus(419)
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 419));
});

test('rate limit exceeded 429 renders dedicated status page and preserves retry-after header', function () {
    Route::middleware('web')->get('/testing/rate-limited-page', fn () => abort(429, 'Too Many Requests', ['Retry-After' => '60']));

    $response = $this->get('/testing/rate-limited-page');

    $response->assertStatus(429)
        ->assertHeader('Retry-After', '60')
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 429)
            ->where('statusText', 'Too Many Requests'));
});

test('internal server error 500 in non-debug mode renders dedicated status page without leaking trace', function () {
    config(['app.debug' => false]);
    Route::middleware('web')->get('/testing/server-error-page', function () {
        throw new RuntimeException('Secret database connection string or sensitive failure');
    });

    $response = $this->get('/testing/server-error-page');

    $response->assertStatus(500)
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 500)
            ->where('statusText', 'Internal Server Error'));

    expect($response->getContent())->not->toContain('Secret database connection string');
});

test('service unavailable 503 renders dedicated status page gracefully', function () {
    Route::middleware('web')->get('/testing/service-unavailable-page', fn () => abort(503, 'System under maintenance'));

    $this->get('/testing/service-unavailable-page')
        ->assertStatus(503)
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 503)
            ->where('statusText', 'Service Unavailable'));
});

test('json errors remain machine readable instead of rendering inertia', function () {
    $this->getJson('/missing-json-status-endpoint')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

test('json 500 server error returns machine readable response without inertia markup', function () {
    config(['app.debug' => false]);
    Route::get('/api/testing-error-endpoint', function () {
        throw new RuntimeException('API runtime failure');
    });

    $this->getJson('/api/testing-error-endpoint')
        ->assertStatus(500)
        ->assertJsonStructure(['message']);
});
