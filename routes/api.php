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
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\CustomerPasswordResetController;
use App\Http\Controllers\GoogleAuthController;


// ==========================================
// 1. PUBLIC ROUTES (No Login Required)
// ==========================================

// Web & CMS Data
Route::get('/services', [ServicePricingController::class, 'index']);
Route::get('/settings', [SettingController::class, 'index']);

// Forms & Callbacks
Route::post('/contact', [ContactMessageController::class, 'store']);
Route::post('/contact-messages', [ContactMessageController::class, 'store']);
Route::post('/mpesa/callback', [MpesaController::class, 'callback']);


// Google OAuth Routes
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);


// Staff Authentication & Password Recovery
Route::post('/staff/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink']);
Route::post('/reset-password', [PasswordResetController::class, 'resetPassword']);

// Customer Authentication & Password Recovery
Route::post('/customer/register', [CustomerAuthController::class, 'register']);
Route::post('/customer/login', [CustomerAuthController::class, 'login']);
Route::post('/customer/forgot-password', [CustomerPasswordResetController::class, 'sendResetLink']);
Route::post('/customer/reset-password', [CustomerPasswordResetController::class, 'resetPassword']);

// Customer Email Verification (Hit directly from Inbox link)
Route::get('/customer/email/verify/{id}/{hash}', [CustomerPasswordResetController::class, 'verifyEmail'])->name('verification.verify');


// ==========================================
// 2. PROTECTED ROUTES (Requires Login Token)
// ==========================================
Route::middleware('auth:sanctum')->group(function () {

    // ----------------------------------------------------
    // 🟡 BUSINESS OWNER & DEVELOPER (Admin & Super Admin)
    // ----------------------------------------------------
    Route::middleware('role:super_admin,admin')->group(function () {
        
        // Branch Management
        Route::get('/admin/branches', [BranchController::class, 'index']);
        Route::post('/admin/branches', [BranchController::class, 'store']);
        Route::put('/admin/branches/{id}', [BranchController::class, 'update']);
        Route::delete('/admin/branches/{id}', [BranchController::class, 'destroy']);

        // Staff Management
        Route::get('/admin/staff', [StaffController::class, 'index']);
        Route::post('/admin/staff', [StaffController::class, 'store']);
        Route::put('/admin/staff/{id}', [StaffController::class, 'update']);
        Route::delete('/admin/staff/{id}', [StaffController::class, 'destroy']);

        // Services & CMS Settings
        Route::post('/admin/services', [ServicePricingController::class, 'storeService']);
        Route::post('/admin/services/{id}/pricing', [ServicePricingController::class, 'storePricing']);
        Route::post('/admin/settings', [SettingController::class, 'update']);
    });

    // ----------------------------------------------------
    // 🟢 DAILY OPERATIONS (All Admins, Frontdesk & Staff)
    // ----------------------------------------------------
    
    // Overview & Read-only Services
    Route::get('/admin/dashboard', [DashboardController::class, 'index']);
    Route::get('/admin/services', [ServicePricingController::class, 'index']);

    // Notifications
    Route::get('/admin/notifications', [NotificationController::class, 'index']);
    Route::post('/admin/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/admin/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // Contact Messages
    Route::get('/admin/contact-messages', [ContactMessageController::class, 'index']);
    Route::put('/admin/contact-messages/{id}/read', [ContactMessageController::class, 'markAsRead']);
    Route::delete('/admin/contact-messages/{id}', [ContactMessageController::class, 'destroy']);

    // Staff Profile & POS Engine
    Route::prefix('staff')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        
        // POS Orders
        Route::get('/pos/orders', [OrderController::class, 'index']);
        Route::post('/pos/orders', [OrderController::class, 'storePOSOrder']);
        Route::get('/pos/orders/scan/{barcode}', [OrderController::class, 'scanBarcode']);
        Route::put('/pos/orders/{id}/status', [OrderController::class, 'updateStatus']);
        
        // POS Payments & Customers
        Route::post('/mpesa/pay', [MpesaController::class, 'initiatePayment']);
        Route::get('/customers/lookup', [OrderController::class, 'lookupCustomer']);
    });

    // ----------------------------------------------------
    // 🔵 CUSTOMER PORTAL
    // ----------------------------------------------------
    Route::prefix('customer')->group(function () {
        Route::post('/logout', [CustomerAuthController::class, 'logout']);
        Route::get('/me', [CustomerAuthController::class, 'me']);
        
        // Online Orders
        Route::get('/orders', [OrderController::class, 'customerOrders']);
        Route::post('/orders', [OrderController::class, 'storeOnlineOrder']);
        
        // Online Payments
        Route::post('/mpesa/pay', [MpesaController::class, 'initiatePayment']);

        // Account Verification
        Route::post('/email/resend', [CustomerPasswordResetController::class, 'resendVerification']);
    });

});