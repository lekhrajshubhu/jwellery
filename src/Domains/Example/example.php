<?php

use Illuminate\Support\Facades\Route;
use Systha\Jwellery\Domains\Example\Controllers\ExampleController;

Route::get(
    '/example',
    [ExampleController::class, 'index']
);
