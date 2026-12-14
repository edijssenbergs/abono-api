<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SuggestionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Paroles atjaunošana (ar ierobežojumu pret minēšanu)
Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])
    ->middleware('throttle:5,1');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn (Request $request) => $request->user());

    Route::get('/account/export', [AccountController::class, 'export']);
    Route::put('/account/email', [AccountController::class, 'updateEmail']);
    Route::put('/account/password', [AccountController::class, 'updatePassword']);
    Route::delete('/account', [AccountController::class, 'destroy']);

    // E-pasta ieteikumi
    Route::get('/inbox', [InboxController::class, 'show']);
    Route::get('/suggestions', [SuggestionController::class, 'index']);
    Route::post('/suggestions/{id}/accept', [SuggestionController::class, 'accept']);
    Route::post('/suggestions/{id}/reject', [SuggestionController::class, 'reject']);

    Route::apiResource('subscriptions', SubscriptionController::class);
});