<?php

use Illuminate\Support\Facades\Route;

Route::prefix(
    config('jwellery.api_prefix', 'api/v1')
)
    ->middleware('api')
    ->group(function () {

        require __DIR__.'/../src/Domains/Example/example.php';
        require __DIR__.'/../src/Domains/Auth/routes.php';

    });

require __DIR__.'/../src/Domains/Shared/routes.php';
