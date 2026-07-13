<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AlexaSmartHomeController;
use App\Http\Controllers\GoogleSmartHomeController;
use App\Http\Middleware\AuthenticateAlexaToken;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:api');

Route::post('/smarthome/alexa', [AlexaSmartHomeController::class, 'handle'])
    ->middleware([AuthenticateAlexaToken::class, 'auth:api']);

Route::post('/smarthome/google', [GoogleSmartHomeController::class, 'handle'])
    ->middleware('auth:api');
