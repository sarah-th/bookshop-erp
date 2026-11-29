<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Guests hitting an "auth" route outside the panel (e.g. print links) go to the Filament login.
        $middleware->redirectGuestsTo(fn () => \Filament\Facades\Filament::getPanel('admin')->getLoginUrl());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
