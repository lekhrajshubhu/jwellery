<?php

use Illuminate\Support\Facades\Route;
use Systha\Jwellery\Domains\Catalog\Controllers\ImageShowController;
use Systha\Jwellery\Domains\Catalog\Controllers\CatalogController;

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2',
], function () {
    Route::get('img/{folder_name}/{file_name}', [ImageShowController::class, 'show'])
        ->name('img.show');
    Route::get('img/noimage.png', [ImageShowController::class, 'noimage'])
        ->name('img.noimage');
    Route::get('catalogs', [CatalogController::class, 'index'])
        ->name('catalog.index');
    Route::get('products/{id}/details', [CatalogController::class, 'details'])
        ->name('catalog.details');
});
