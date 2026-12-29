<?php

use Illuminate\Support\Facades\Http;
use Inertia\Ssr\Gateway;

test('admin pages are not dispatched to the inertia ssr server', function () {
    Http::fake();

    $response = app(Gateway::class)->dispatch([
        'component' => 'Admin/Dashboard',
    ]);

    expect($response)->toBeNull();
    Http::assertNothingSent();
});

test('public website pages are dispatched to the inertia ssr server', function () {
    config([
        'inertia.ssr.enabled' => true,
        'inertia.ssr.ensure_bundle_exists' => false,
        'inertia.ssr.url' => 'http://ssr.test',
    ]);

    Http::fake([
        'http://ssr.test/render' => Http::response([
            'head' => ['<title>Nested Nurturers</title>'],
            'body' => '<main>Welcome</main>',
        ]),
    ]);

    $response = app(Gateway::class)->dispatch([
        'component' => 'Home',
    ]);

    expect($response?->body)->toBe('<main>Welcome</main>');
    Http::assertSent(fn ($request) => $request->url() === 'http://ssr.test/render');
});

test('managed SSR sends a bearer token only over HTTPS', function () {
    config([
        'inertia.ssr.enabled' => true,
        'inertia.ssr.ensure_bundle_exists' => false,
        'inertia.ssr.url' => 'https://ssr.test',
        'inertia.ssr.auth_token' => 'test-only-ssr-token',
    ]);
    Http::fake(['https://ssr.test/render' => Http::response([
        'head' => ['<title>Nested Nurturers</title>'],
        'body' => '<main>Welcome</main>',
    ])]);
    $page = ['component' => 'Home', 'props' => ['auth' => ['user' => null]]];
    expect(app(Gateway::class)->dispatch($page)?->body)->toBe('<main>Welcome</main>');
    Http::assertSent(fn ($request) => $request->url() === 'https://ssr.test/render'
        && $request->hasHeader('Authorization', 'Bearer test-only-ssr-token'));
});

test('managed SSR never forwards signed-in users or uses plain HTTP', function () {
    config([
        'inertia.ssr.enabled' => true,
        'inertia.ssr.ensure_bundle_exists' => false,
        'inertia.ssr.url' => 'https://ssr.test',
        'inertia.ssr.auth_token' => 'test-only-ssr-token',
    ]);
    Http::fake();
    expect(app(Gateway::class)->dispatch(['component' => 'Home', 'props' => ['auth' => ['user' => ['id' => 1]]]]))->toBeNull();
    config(['inertia.ssr.url' => 'http://ssr.test']);
    expect(app(Gateway::class)->dispatch(['component' => 'Home']))->toBeNull();
    Http::assertNothingSent();
});

test('managed SSR falls back when the service fails or returns invalid JSON', function () {
    config([
        'inertia.ssr.enabled' => true,
        'inertia.ssr.ensure_bundle_exists' => false,
        'inertia.ssr.url' => 'https://ssr.test',
        'inertia.ssr.auth_token' => 'test-only-ssr-token',
    ]);
    Http::fake(['https://ssr.test/render' => Http::sequence()
        ->push(['status' => 'unavailable'], 503)
        ->push(['status' => 'OK'])]);
    expect(app(Gateway::class)->dispatch(['component' => 'Home']))->toBeNull();
    expect(app(Gateway::class)->dispatch(['component' => 'Home']))->toBeNull();
    Http::assertSentCount(2);
});
