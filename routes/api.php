<?php

use App\Http\Controllers\Api\GpsPositionController;
use Illuminate\Support\Facades\Route;

Route::post('/gps/posisi', [GpsPositionController::class, 'store'])
    ->middleware('throttle:gps')
    ->name('api.gps.store');
