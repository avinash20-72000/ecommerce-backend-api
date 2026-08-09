<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'E-Commerce API is running',
        'data' => [
            'app' => config('app.name'),
            'environment' => app()->environment(),
        ],
    ]);
});

Route::prefix('auth')->group(function () {
    Route::post('/register',        [AuthController::class, 'register']);
    Route::post('/login',           [AuthController::class, 'login']);
});

Route::middleware(['auth:sanctum', 'customer'])->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/logout',      [AuthController::class, 'logout']);
        Route::get('/me',           [AuthController::class, 'me']);
    });

    Route::put('/profile',          [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'changePassword']);

    Route::apiResource('addresses', AddressController::class);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/payment/create',  [PaymentController::class, 'create']);
    Route::post('/payment/verify',  [PaymentController::class, 'verify']);
     Route::get('/orders',          [OrderController::class, 'index']);
    Route::get('/orders/{id}',      [OrderController::class, 'show']);
});

// Admin Route
Route::prefix('admin')->group(function () {
    Route::post('/login',           [AdminAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::post('/logout',      [AdminAuthController::class, 'logout']);
        Route::get('/me',           [AdminAuthController::class, 'me']);
    });
});

Route::prefix('admin')->middleware('auth:admin')->group(function () {
        Route::get('/orders',       [AdminOrderController::class,'index']);

        Route::get('/orders/{id}',  [AdminOrderController::class,'show']);

        Route::put('/orders/{id}/status',   [AdminOrderController::class,'updateStatus']);

        Route::put('/orders/{id}/shipping', [AdminOrderController::class,'updateShipping']);
});
