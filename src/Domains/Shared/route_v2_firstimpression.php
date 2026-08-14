<?php

use Illuminate\Support\Facades\Route;

use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Cart\FirstimpressionCartApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Cart\FirstimpressionStateTaxApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Product\FirstimpressionCollectionApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Contract\FirstimpressionContractApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\DefaultData\FirstimpressionDefaultApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\File\FirstimpressionFileApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Fingerprint\FirstimpressionFingerprintApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Product\FirstimpressionInventoryApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Order\FirstimpressionOrderApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Order\FirstimpressionOrderReturnApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Order\FirstimpressionOrderViewApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Product\FirstimpressionProductApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Staffs\StaffApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\StaticPage\FirstimpressionStaticPageApiController;

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'], 
    function(){
        Route::post('/firstimpression-carts', [FirstimpressionCartApiController::class,'carts']);
        Route::post('/firstimpression-add-to-cart', [FirstimpressionCartApiController::class,'addToCart']);
        Route::get('/firstimpression-cart-item-delete/{cart_id}', [FirstimpressionCartApiController::class,'cartItemDelete']);
        Route::post('/firstimpression-cart-item-update', [FirstimpressionCartApiController::class,'cartItemUpdate']);

        // Route::post('/firstimpression-cart-tax-update', [FirstimpressionCartApiController::class,'cartTaxUpdate']);
        Route::post('/firstimpression-cart-tax-update', [FirstimpressionStateTaxApiController::class,'cartTaxUpdate']);

        Route::post('/firstimpression-cart-delete', [FirstimpressionCartApiController::class,'cartItemRemove']);
});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'], 
    function(){

    Route::post('/firstimpression-collections', [FirstimpressionCollectionApiController::class,'collections']);

    
});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2/firstimpression'
], function () {
    Route::post('/getcontract', [FirstimpressionContractApiController::class,'getContract']);
    Route::post('/setupprofile', [FirstimpressionContractApiController::class,'setupProfile']);
});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'], 
    function(){
    Route::post('/firstimpression-default', [FirstimpressionDefaultApiController::class,'firstimpressionDefault']);
});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'], 
    function(){
    Route::post('/firstimpression/file-upload-screenshoot', [FirstimpressionFileApiController::class,'fileUploadScreenshoot']);
    Route::post('/firstimpression/file-upload-fingerprint', [FirstimpressionFileApiController::class,'fileUploadFingerprint']);
    Route::get('/firstimpression/file-download-fingerprint', [FirstimpressionFileApiController::class,'fileDownloadFingerprint']);
});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'], 
    function(){
        Route::post('/email-fingerprint', [FirstimpressionFingerprintApiController::class,'emailFingerprint']);
});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'], 
    function(){
        Route::post('/firstimpression-order', [FirstimpressionOrderApiController::class,'storeOrder']);
        Route::get('/firstimpression-order/{id}', [FirstimpressionOrderViewApiController::class,'orderDetail']);
        Route::post('/firstimpression-orders', [FirstimpressionOrderViewApiController::class,'orderListClient']);
        Route::post('/firstimpression-orders-vendor', [FirstimpressionOrderViewApiController::class,'orderListVendor']);

        Route::post('/firstimpression-order-return-request', [FirstimpressionOrderReturnApiController::class,'orderReturnRequest']);

});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'], 
    function(){
    Route::get('/firstimpression-product/{id}', [FirstimpressionProductApiController::class,'firstimpressionProduct']);
    Route::get('/firstimpression-inventories/{code}', [FirstimpressionProductApiController::class,'firstimpressionInventories']);
    Route::post('/firstimpression-inventory-find', [FirstimpressionInventoryApiController::class,'inventoryFind']);
    Route::get('/firstimpression-inventory/{id}', [FirstimpressionInventoryApiController::class,'inventoryFindGet']);
    Route::post('/firstimpression-inventory/{id}', [FirstimpressionInventoryApiController::class,'inventoryFindPost']);
    Route::post('/firstimpression-inventory', [FirstimpressionInventoryApiController::class,'inventory']);

    // Route::post('/firstimpression-collections', [FirstimpressionInventoryApiController::class,'collections']);

    Route::post('/firstimpression-selected-tilte', [FirstimpressionProductApiController::class,'selectedTitle']);

    
});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'], 
    function(){
    Route::post('/firstimpression/staff', [StaffApiController::class,'staffCreateUpdate']);
    Route::post('/firstimpression/staff/list', [StaffApiController::class,'staffsList']);
    Route::get('/firstimpression/staff/{id}', [StaffApiController::class,'staffDetail']);
});

Route::group([
    'middleware' => 'api', 
    'prefix' => 'api/v2'], 
    function(){
        Route::post('/firstimpression-static-content', [FirstimpressionStaticPageApiController::class,'page']);
});
