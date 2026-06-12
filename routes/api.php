<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\DonationController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));

Route::get('/ready', function () {
    try {
        DB::connection()->getPdo();

        return response()->json(['status' => 'ready']);
    } catch (Throwable) {
        return response()->json(['status' => 'unready'], 503);
    }
});

Route::prefix('v1')->group(function () {
    Route::middleware('throttle:login')->post('/auth/login', [AuthController::class, 'login']);
    Route::middleware('throttle:register')->post('/auth/register', [AuthController::class, 'register']);
    Route::middleware('throttle:sso-exchange')->post('/auth/sso/exchange', [AuthController::class, 'ssoExchange']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::apiResource('campaigns', CampaignController::class);
        Route::get('/donations', [DonationController::class, 'index']);
        Route::middleware('throttle:donations')->group(function () {
            Route::post('/donations', [DonationController::class, 'store']);
        });
        Route::get('/donations/{donation}', [DonationController::class, 'show']);
    });
});
