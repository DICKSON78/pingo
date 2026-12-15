<?php

use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\CreditController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\OtpController;
use App\Http\Controllers\Api\V1\VoiceController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['ok' => true, 'service' => 'Pingo API']));

Route::middleware(['auth:sanctum', 'throttle:api'])
    ->prefix('v1')
    ->group(function () {
        // Available to every valid token, so integrations can always run a health check.
        Route::get('/me', [MeController::class, 'show']);
        Route::get('/balance', [MeController::class, 'balance']);

        Route::middleware('abilities:reports:read')->group(function () {
            Route::get('/credits/transactions', [CreditController::class, 'index']);
            Route::get('/messages', [MessageController::class, 'index']);
            Route::get('/messages/{message}', [MessageController::class, 'show']);
        });

        Route::post('/messages', [MessageController::class, 'store'])->middleware('abilities:sms:send');

        Route::middleware('abilities:otp:send')->group(function () {
            Route::post('/otp/send', [OtpController::class, 'send'])->middleware('throttle:provider-actions');
            Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:otp-verify');
        });

        Route::middleware('abilities:contacts:manage')->group(function () {
            Route::get('/contacts', [ContactController::class, 'index']);
            Route::post('/contacts', [ContactController::class, 'store']);
        });

        Route::post('/voice/callouts', [VoiceController::class, 'store'])->middleware(['abilities:voice:send', 'throttle:provider-actions']);
    });
