<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\ProfileController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\JobController;
use App\Http\Controllers\API\ConsultationController;
use App\Http\Controllers\API\ContactController;
use App\Http\Controllers\API\AIController;
use App\Http\Controllers\API\ShopController;
use App\Http\Controllers\API\ReportController;
use App\Http\Controllers\API\ReserveController;
use App\Http\Controllers\API\PermissionController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ==================== Public Routes (لا تحتاج توثيق) ====================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// ==================== Protected Routes (تحتاج توثيق) ====================
Route::middleware('auth:sanctum')->group(function () {
    
    // -------------------- Auth --------------------
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    
    // -------------------- Users Management --------------------
    Route::prefix('/users')->group(function () {
        Route::get('/', [AuthController::class, 'index']);
        Route::get('/{id}', [AuthController::class, 'show']);
        Route::put('/{id}', [AuthController::class, 'update']);
        Route::delete('/{id}', [AuthController::class, 'destroy']);
    });
    
    // -------------------- Profile --------------------
    Route::prefix('/profile')->group(function () {
        Route::get('/', [ProfileController::class, 'show']);
        Route::put('/', [ProfileController::class, 'update']);
        Route::put('/details', [ProfileController::class, 'updateProfileDetails']);
        Route::post('/change-password', [ProfileController::class, 'changePassword']);
        Route::post('/upload-avatar', [ProfileController::class, 'uploadAvatar']);
        Route::delete('/avatar', [ProfileController::class, 'deleteAvatar']);
    });
    
    // -------------------- Products --------------------
    Route::prefix('/products')->group(function () {
        Route::get('/', [ProductController::class, 'index']);
        Route::get('/vendor', [ProductController::class, 'vendorProducts']);
        Route::post('/', [ProductController::class, 'store']);
        Route::get('/{id}', [ProductController::class, 'show']);
        Route::put('/{id}', [ProductController::class, 'update']);
        Route::delete('/{id}', [ProductController::class, 'destroy']);
        Route::post('/{id}/comment', [ProductController::class, 'addComment']);
    });
    
    // -------------------- Jobs --------------------
    Route::prefix('/jobs')->group(function () {
        Route::get('/', [JobController::class, 'index']);
        Route::get('/company', [JobController::class, 'companyJobs']);
        Route::post('/', [JobController::class, 'store']);
        Route::get('/{id}', [JobController::class, 'show']);
        Route::put('/{id}', [JobController::class, 'update']);
        Route::delete('/{id}', [JobController::class, 'destroy']);
        Route::post('/{id}/like', [JobController::class, 'like']);
        Route::post('/{id}/comment', [JobController::class, 'addComment']);
    });
    
    // -------------------- Consultations --------------------
    Route::prefix('/consultations')->group(function () {
        Route::get('/', [ConsultationController::class, 'index']);
        Route::post('/', [ConsultationController::class, 'store']);
        Route::get('/{id}', [ConsultationController::class, 'show']);
        Route::put('/{id}', [ConsultationController::class, 'update']);
        Route::delete('/{id}', [ConsultationController::class, 'destroy']);
        Route::post('/{id}/answer', [ConsultationController::class, 'answer']);
        Route::post('/{id}/close', [ConsultationController::class, 'close']);
    });
    
    // -------------------- Contacts --------------------
    Route::prefix('/contacts')->group(function () {
        Route::get('/', [ContactController::class, 'index']);
        Route::get('/favorites', [ContactController::class, 'favorites']);
        Route::get('/blocked', [ContactController::class, 'blocked']);
        Route::get('/missed-calls', [ContactController::class, 'missedCalls']);
        Route::get('/call-logs', [ContactController::class, 'getCallLogs']);
        Route::get('/search', [ContactController::class, 'search']);
        Route::post('/recognize', [ContactController::class, 'recognize']);
        Route::post('/log-call', [ContactController::class, 'logCall']);
        Route::post('/', [ContactController::class, 'store']);
        Route::put('/{id}', [ContactController::class, 'update']);
        Route::delete('/{id}', [ContactController::class, 'destroy']);
        Route::post('/{id}/block', [ContactController::class, 'block']);
        Route::post('/{id}/unblock', [ContactController::class, 'unblock']);
        Route::post('/{id}/favorite', [ContactController::class, 'favorite']);
    });
    
    // -------------------- AI (الذكاء الاصطناعي) --------------------
    Route::prefix('/ai')->group(function () {
        Route::get('/sessions', [AIController::class, 'getSessions']);
        Route::post('/sessions', [AIController::class, 'createSession']);
        Route::get('/sessions/{id}/messages', [AIController::class, 'getMessages']);
        Route::delete('/sessions/{id}', [AIController::class, 'deleteSession']);
        Route::post('/chat', [AIController::class, 'chat']);
        Route::post('/mock', [AIController::class, 'mockChat']);
        Route::get('/history', [AIController::class, 'history']);
        Route::post('/gemini', [AIController::class, 'geminiChat']);
    });
    
    // ==================== المتجر والدفع ====================
    
    // -------------------- سلة التسوق --------------------
    Route::prefix('/cart')->group(function () {
        Route::get('/', [ShopController::class, 'getCart']);
        Route::post('/add', [ShopController::class, 'addToCart']);
        Route::put('/item/{itemId}', [ShopController::class, 'updateCartItem']);
        Route::delete('/item/{itemId}', [ShopController::class, 'removeFromCart']);
        Route::delete('/clear', [ShopController::class, 'clearCart']);
    });
    
    // -------------------- الطلبات --------------------
    Route::prefix('/orders')->group(function () {
        Route::post('/create', [ShopController::class, 'createOrder']);
        Route::get('/', [ShopController::class, 'getOrders']);
        Route::get('/{orderId}', [ShopController::class, 'getOrder']);
        Route::post('/{orderId}/cancel', [ShopController::class, 'cancelOrder']);
    });
    
    // ==================== Routes الجديدة ====================
    
    // -------------------- Reports (التقارير) --------------------
    Route::apiResource('reports', ReportController::class);
    
    // -------------------- Reserves (الحجوزات) --------------------
    Route::apiResource('reserves', ReserveController::class);
    Route::post('/reserves/{id}/cancel', [ReserveController::class, 'cancel']);
    
    // -------------------- Permissions (الصلاحيات) --------------------
    Route::get('/permissions', [PermissionController::class, 'index']);
    Route::get('/permissions/{id}', [PermissionController::class, 'show']);
    Route::put('/users/{id}/permission', [PermissionController::class, 'update']);
});