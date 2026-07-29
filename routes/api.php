<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\ServicePricingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\DashboardController;

// --- PUBLIC ROUTES ---
Route::get('/services', [ServicePricingController::class, 'index']);
Route::post('/mpesa/callback', [MpesaController::class, 'callback']);

// --- ADMIN ROUTES (For the Next.js Dashboard) ---
// Note: We are keeping these outside middleware just for now so you can test 
// the UI instantly. We will lock them down later.
Route::prefix('admin')->group(function () {
    Route::get('/services', [ServicePricingController::class, 'index']);
    Route::post('/services', [ServicePricingController::class, 'storeService']);
    Route::post('/services/{id}/pricing', [ServicePricingController::class, 'storePricing']);
});

// --- STAFF ROUTES (POS & App) ---
Route::prefix('staff')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        
        // Dashboard Analytics
        Route::get('/dashboard', [DashboardController::class, 'index']);
        
        // Manage Services & Pricing (Kept here in case your POS app needs them)
        Route::post('/services', [ServicePricingController::class, 'storeService']);
        Route::post('/services/{id}/pricing', [ServicePricingController::class, 'storePricing']);
        
        // POS Orders & Tracking
        Route::post('/pos/orders', [OrderController::class, 'storePOSOrder']);
        Route::get('/pos/orders/scan/{barcode}', [OrderController::class, 'scanBarcode']);
        Route::put('/pos/orders/{id}/status', [OrderController::class, 'updateStatus']);
        
        // Payments
        Route::post('/mpesa/pay', [MpesaController::class, 'initiatePayment']);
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
        
        // Payments
        Route::post('/mpesa/pay', [MpesaController::class, 'initiatePayment']);
    });
});