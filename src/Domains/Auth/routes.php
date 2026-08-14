<?php

use Illuminate\Support\Facades\Route;
use Systha\Jwellery\Domains\Auth\Controllers\AuthController;

Route::prefix('auth')
    ->group(function () {

        Route::post(
            '/login',
            [AuthController::class, 'login']
        );

        Route::middleware('jwellery.jwt')
            ->group(function () {

                Route::get(
                    '/me',
                    [AuthController::class, 'me']
                );

                Route::post(
                    '/logout',
                    [AuthController::class, 'logout']
                );

            });

    });
