<?php

use Illuminate\Support\Facades\Route;
use Systha\Jwellery\Domains\Shared\Controllers\FirebaseNotification\FirebaseNotificationApiController;

Route::prefix('api/v2/firebase')
    ->middleware(['api', 'jwellery.jwt'])
    ->group(function (): void {

        Route::post('deviceToken/save', [FirebaseNotificationApiController::class, 'saveDeviceToken']);
        Route::get('topics', [FirebaseNotificationApiController::class, 'topics']);
        Route::post('notify/{deviceToken}', [FirebaseNotificationApiController::class, 'notifyDevice']);
        Route::post('offline/notification', [FirebaseNotificationApiController::class, 'notifyOffline']);
        Route::post('blast/nearby', [FirebaseNotificationApiController::class, 'blastNearby']);

    });
