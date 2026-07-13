<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AlexaSmartHomeController;
use App\Http\Controllers\GoogleSmartHomeController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:api');

Route::middleware('auth:api')->group(function () {
    Route::post('/smarthome/alexa', [AlexaSmartHomeController::class, 'handle']);
    Route::post('/smarthome/google', [GoogleSmartHomeController::class, 'handle']);
});
