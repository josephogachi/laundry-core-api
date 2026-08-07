<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\ServicePricingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\StaffController;

Route::middleware('auth:sanctum')->group(function () {

    // 🔴 SUPER ADMIN ONLY (System Controller - You)
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/admin/branches', [BranchController::class, 'index']);
        Route::post('/admin/branches', [BranchController::class, 'store']);
        Route::put('/admin/branches/{id}', [BranchController::class, 'update']);
        Route::delete('/admin/branches/{id}', [BranchController::class, 'destroy']);
    });

    // 🟡 SUPER ADMIN & BRANCH ADMIN (Store Owners & You)
    Route::middleware('role:super_admin,admin')->group(function () {
        Route::get('/admin/staff', [StaffController::class, 'index']);
        Route::post('/admin/staff', [StaffController::class, 'store']);
        Route::delete('/admin/staff/{id}', [StaffController::class, 'destroy']);
    });

});

// ==========================================
// 1. PUBLIC ROUTES (No Login Required)
// ==========================================
Route::get('/services', [ServicePricingController::class, 'index']);
Route::post('/contact', [ContactMessageController::class, 'store']);
Route::post('/mpesa/callback', [MpesaController::class, 'callback']);
Route::get('/settings', [SettingController::class, 'index']);
Route::post('/contact-messages', [ContactMessageController::class, 'store']);

// --- Authentication (Login/Register) ---
Route::post('/staff/login', [AuthController::class, 'login']);
Route::post('/customer/register', [CustomerAuthController::class, 'register']);
Route::post('/customer/login', [CustomerAuthController::class, 'login']);


// ==========================================
// 2. PROTECTED ROUTES (Requires Login Token)
// ==========================================
Route::middleware('auth:sanctum')->group(function () {

    // --- ADMIN ROUTES (For Next.js Admin Panel) ---
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::post('/settings', [SettingController::class, 'update']); // Cleanly maps to /api/admin/settings
        
        // Services & Pricing Management
        Route::get('/services', [ServicePricingController::class, 'index']);
        Route::post('/services', [ServicePricingController::class, 'storeService']);
        Route::post('/services/{id}/pricing', [ServicePricingController::class, 'storePricing']);
    });

    // --- STAFF ROUTES (For POS & In-Store App) ---
    Route::prefix('staff')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        
        // POS Orders & Tracking
        Route::get('/pos/orders', [OrderController::class, 'index']);
        Route::post('/pos/orders', [OrderController::class, 'storePOSOrder']);
        Route::get('/pos/orders/scan/{barcode}', [OrderController::class, 'scanBarcode']);
        Route::put('/pos/orders/{id}/status', [OrderController::class, 'updateStatus']);
        
        // Payments
        Route::post('/mpesa/pay', [MpesaController::class, 'initiatePayment']);
        Route::get('/customers/lookup', [OrderController::class, 'lookupCustomer']);
    });

    // --- CUSTOMER ROUTES (For Next.js Client Portal) ---
    Route::prefix('customer')->group(function () {
        Route::post('/logout', [CustomerAuthController::class, 'logout']);
        Route::get('/me', [CustomerAuthController::class, 'me']);
        
        // Customer Orders
        Route::get('/orders', [OrderController::class, 'customerOrders']);
        Route::post('/orders', [OrderController::class, 'storeOnlineOrder']);
        
        // Payments
        Route::post('/mpesa/pay', [MpesaController::class, 'initiatePayment']);
    });

    // Protected admin routes for viewing and managing messages
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/admin/contact-messages', [ContactMessageController::class, 'index']);
    Route::put('/admin/contact-messages/{id}/read', [ContactMessageController::class, 'markAsRead']);
    Route::delete('/admin/contact-messages/{id}', [ContactMessageController::class, 'destroy']);
});

});