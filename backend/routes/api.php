<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SalonController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\AuthController;

// Public authentication routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/refresh', [AuthController::class, 'refresh']);

// Protected routes - JWT autthentication required
Route::middleware('auth:api')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('salons', SalonController::class);

    Route::get('/salons/{salon}/services', [ServiceController::class, 'bySalon'])
    ->name('salons.services.index');

    Route::apiResource('services', ServiceController::class);

    Route::apiResource('reservations', ReservationController::class);

    Route::get(
        '/salons/{salon}/services/{service}/reservations',
        [ReservationController::class, 'bySalonAndService']
        )->name('salons.services.reservations.index');
});