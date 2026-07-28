<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\ServicePricingController;
use App\Http\Controllers\OrderController;

// --- PUBLIC ROUTES ---
Route::get('/services', [ServicePricingController::class, 'index']);

// --- STAFF ROUTES (POS & Admin) ---
Route::prefix('staff')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        
        // Manage Services & Pricing
        Route::post('/services', [ServicePricingController::class, 'storeService']);
        Route::post('/services/{id}/pricing', [ServicePricingController::class, 'storePricing']);
        
        // POS Orders
        Route::post('/pos/orders', [OrderController::class, 'storePOSOrder']);
    });
});

// --- CUSTOMER ROUTES (Next.js Portal) ---
Route::prefix('customer')->group(function () {
    Route::post('/register', [CustomerAuthController::class, 'register']);
    Route::post('/login', [CustomerAuthController::class, 'login']);
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [CustomerAuthController::class, 'logout']);
        Route::get('/me', [CustomerAuthController::class, 'me']);
        
        // Customer Orders
        Route::get('/orders', [OrderController::class, 'customerOrders']);
        Route::post('/orders', [OrderController::class, 'storeOnlineOrder']);
    });
});