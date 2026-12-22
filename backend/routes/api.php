<?php

use App\Http\Controllers\Api\V1\AstrologerApiController;
use App\Http\Controllers\Api\V1\AstrologerPanelApiController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\BannerApiController;
use App\Http\Controllers\Api\V1\ConsultationApiController;
use App\Http\Controllers\Api\V1\HoroscopeApiController;
use App\Http\Controllers\Api\V1\WalletApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AstroConnect REST API Routes (Version 1)
|--------------------------------------------------------------------------
|
| Prefixed with /api automatically via bootstrap/app.php.
| Token authentication handled by Laravel Sanctum (Bearer Token).
| Designed for Mobile Apps (Flutter) and Frontend Consumers.
|
*/

// -------------------------------------------------------------------------
// Health Check
// -------------------------------------------------------------------------
Route::get('/health', function () {
    return response()->json([
        'status'    => 'ok',
        'app'       => config('app.name', 'AstroConnect'),
        'version'   => 'v1',
        'timestamp' => now()->toIso8601String(),
    ]);
});

// -------------------------------------------------------------------------
// API V1 Routes
// -------------------------------------------------------------------------
Route::prefix('v1')->group(function () {

    // Platform Banner & System Status (Always reachable so apps can show maintenance notices)
    Route::get('/banners', [BannerApiController::class, 'index']);

    Route::middleware('maintenance.check')->group(function () {

        // --- 1. Daily Horoscopes ---
        Route::get('/horoscopes',        [HoroscopeApiController::class, 'index']);
        Route::get('/horoscopes/{sign}', [HoroscopeApiController::class, 'show']);

        // --- 2. Public Astrologer Directory & Self-Onboarding ---
        Route::prefix('astrologers')->group(function () {
            Route::post('/register',    [AstrologerApiController::class, 'register'])->middleware('throttle:10,1');
            Route::get('/specialties',  [AstrologerApiController::class, 'specialties']);
            Route::get('/languages',    [AstrologerApiController::class, 'languages']);
            Route::get('/',             [AstrologerApiController::class, 'index']);
            Route::get('/{id}',         [AstrologerApiController::class, 'show'])->whereNumber('id');
            Route::get('/{id}/reviews', [AstrologerApiController::class, 'reviews'])->whereNumber('id');
        });

        // --- 3. Authentication (Public, Throttled 10 requests / min) ---
        Route::prefix('auth')->middleware('throttle:10,1')->group(function () {
            Route::post('/register', [AuthController::class, 'register']);
            Route::post('/login',    [AuthController::class, 'login']);
        });

        // -----------------------------------------------------------------
        // Protected API Endpoints (Bearer Token + Active User required)
        // -----------------------------------------------------------------
        Route::middleware(['auth:sanctum', 'active.user'])->group(function () {

            // User Auth & Profile
            Route::prefix('auth')->group(function () {
                Route::get('/me',               [AuthController::class, 'me']);
                Route::put('/profile',          [AuthController::class, 'updateProfile']);
                Route::post('/change-password', [AuthController::class, 'changePassword']);
                Route::post('/logout',          [AuthController::class, 'logout']);
            });

            Route::get('/user', function (Request $request) {
                return response()->json(['status' => 'success', 'data' => ['user' => $request->user()]]);
            });

            // Astrologer Self-Verification (Identity Card Scan)
        Route::post('/astrologers/verify-identity', [AstrologerApiController::class, 'verifyIdentity']);

        // Wallet & Transactions
            Route::prefix('wallet')->group(function () {
                Route::get('/',              [WalletApiController::class, 'index']);
                Route::post('/recharge',     [WalletApiController::class, 'recharge']);
                Route::get('/transactions',  [WalletApiController::class, 'transactions']);
            });

            // Consultations & Sessions
            Route::prefix('consultations')->group(function () {
                Route::get('/',              [ConsultationApiController::class, 'index']);
                Route::post('/initiate',     [ConsultationApiController::class, 'initiate']);
                Route::get('/{id}',          [ConsultationApiController::class, 'show'])->whereNumber('id');
                Route::post('/{id}/end',     [ConsultationApiController::class, 'end'])->whereNumber('id');
                Route::post('/{id}/rate',    [ConsultationApiController::class, 'rate'])->whereNumber('id');
                Route::get('/{id}/messages', [ConsultationApiController::class, 'messages'])->whereNumber('id');
                Route::post('/{id}/messages', [ConsultationApiController::class, 'sendMessage'])->whereNumber('id');
            });

            // Astrologer Provider Panel Endpoints
            Route::prefix('astrologer')->group(function () {
                Route::get('/profile',       [AstrologerPanelApiController::class, 'profile']);
                Route::patch('/status',      [AstrologerPanelApiController::class, 'updateStatus']);
                Route::get('/consultations', [AstrologerPanelApiController::class, 'consultations']);
            });
        });
    });
});
