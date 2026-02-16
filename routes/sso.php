<?php

use Illuminate\Support\Facades\Route;
use Sobiz\LaravelSSO\Http\Controllers\SSOController;

// Use the config prefix, or default to 'auth/sso'
$prefix = config('sso.routes_prefix', 'auth/sso');
$middleware = config('sso.routes_middleware', ['web']);

Route::prefix($prefix)
    ->middleware($middleware)
    ->name('sso.')
    ->group(function () {
        Route::get('/redirect', [SSOController::class, 'redirect'])->name('redirect');
        Route::get('/callback', [SSOController::class, 'callback'])->name('callback');
        Route::get('/logout', [SSOController::class, 'logout'])->name('logout');
    });