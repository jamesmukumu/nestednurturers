<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'admin.verified' => \App\Http\Middleware\EnsureAdminEmailIsVerified::class,
            'admin.directory' => \App\Http\Middleware\EnsureAdminCanViewDirectory::class,
            'admin.super-admin' => \App\Http\Middleware\EnsureSuperAdminCanRegister::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (InvalidSignatureException $exception, Request $request) {
            if ($request->routeIs('admin.verification.verify')) {
                return redirect()->route('admin.verification.notice')
                    ->with('error', 'This link has expired. Request a new one.');
            }

            if ($request->routeIs('password.reset', 'password.store')) {
                return redirect()->route('password.request')
                    ->with('status', 'This password reset link is invalid or has expired. Request a new one.');
            }

            return null;
        });
    })->create();
