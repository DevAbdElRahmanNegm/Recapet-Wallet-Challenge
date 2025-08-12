<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\Wallet\WalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Health check endpoint
Route::get('/health', [WalletController::class, 'health']);

// Authentication routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });
});

// Protected routes requiring authentication
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    
    // Wallet routes
    Route::prefix('wallet')->group(function () {
        Route::get('/', [WalletController::class, 'show']);
        Route::get('/balance', [WalletController::class, 'balance']);
        Route::get('/transactions', [WalletController::class, 'transactions']);
        Route::get('/summary', [WalletController::class, 'summary']);
        
        // Money movement routes with higher rate limiting
        Route::middleware('throttle:10,1')->group(function () {
            Route::post('/deposit', [WalletController::class, 'deposit']);
        });
    });
    
    // Transfer routes with rate limiting for money movement
    Route::prefix('transfers')->group(function () {
        Route::get('/', [TransferController::class, 'index']);
        Route::get('/{id}', [TransferController::class, 'show']);
        Route::get('/calculate-fee', [TransferController::class, 'calculateFee']);
        Route::get('/stats', [TransferController::class, 'stats']);
        
        // Money movement with higher rate limiting
        Route::middleware('throttle:5,1')->group(function () {
            Route::post('/', [TransferController::class, 'store']);
        });
    });
});
