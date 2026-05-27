<?php

use App\Http\Controllers\MobileAuthController;
use App\Http\Controllers\MobileContentController;
use App\Http\Controllers\MobileEventsController;
use App\Http\Controllers\MobileMapController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile')->group(function () {
    Route::post('/auth/login', [MobileAuthController::class, 'login']);
    Route::post('/auth/register', [MobileAuthController::class, 'register']);

    Route::middleware('mobile.token')->group(function () {
        Route::get('/auth/me', [MobileAuthController::class, 'me']);
        Route::post('/auth/logout', [MobileAuthController::class, 'logout']);

        Route::get('/feed', [MobileContentController::class, 'feed']);
        Route::get('/posts/{postId}', [MobileContentController::class, 'showPost']);
        Route::post('/posts/{postId}/like', [MobileContentController::class, 'toggleLike']);
        Route::post('/posts/{postId}/comments', [MobileContentController::class, 'addComment']);

        Route::get('/events', [MobileEventsController::class, 'index']);
        Route::get('/events/{eventId}', [MobileEventsController::class, 'show']);
        Route::post('/events', [MobileEventsController::class, 'store']);
        Route::put('/events/{eventId}', [MobileEventsController::class, 'update']);
        Route::delete('/events/{eventId}', [MobileEventsController::class, 'destroy']);
        Route::post('/events/{eventId}/register', [MobileEventsController::class, 'register']);
        Route::delete('/events/{eventId}/register', [MobileEventsController::class, 'unregister']);

        Route::put('/map/location', [MobileMapController::class, 'updateLocation']);
        Route::get('/map/services', [MobileMapController::class, 'services']);
        Route::post('/map/services/{serviceId}/rating', [MobileMapController::class, 'rateService']);
        Route::get('/map/fuel-stations', [MobileMapController::class, 'fuelStations']);
        Route::post('/map/fuel-stations/{stationId}/rating', [MobileMapController::class, 'rateFuelStation']);
    });
});
