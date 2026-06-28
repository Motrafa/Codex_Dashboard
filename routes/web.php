<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminController;

Route::get('/', function () {
    return view('welcome');
});

// ========== هذا الـ route مطلوب من قبل Sanctum ==========
Route::get('/login', function() {
    return redirect('/admin/login');
})->name('login');

Route::prefix('admin')->name('admin.')->group(function () {
    
    // ========== Authentication ==========
    Route::get('/login', [AdminController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AdminController::class, 'logout'])->name('logout');
    
    // ========== Main Pages ==========
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/companies', [AdminController::class, 'companies'])->name('companies');
    Route::get('/products', [AdminController::class, 'products'])->name('products');
    Route::get('/jobs', [AdminController::class, 'jobs'])->name('jobs');
    Route::get('/consultations', [AdminController::class, 'consultations'])->name('consultations');
    Route::get('/ai', [AdminController::class, 'ai'])->name('ai');
    Route::get('/orders', [AdminController::class, 'orders'])->name('orders'); // ✅ تمت الإضافة
    
    // ========== API Routes for AJAX (تعديل وحذف) ==========
    Route::get('/api/user/{id}', [AdminController::class, 'getUser'])->name('api.user');
    Route::put('/api/user/{id}', [AdminController::class, 'updateUser'])->name('api.user.update');
    Route::delete('/api/user/{id}', [AdminController::class, 'deleteUser'])->name('api.user.delete');
    
    Route::get('/api/product/{id}', [AdminController::class, 'getProduct'])->name('api.product');
    Route::put('/api/product/{id}', [AdminController::class, 'updateProduct'])->name('api.product.update');
    Route::delete('/api/product/{id}', [AdminController::class, 'deleteProduct'])->name('api.product.delete');
    
    Route::get('/api/job/{id}', [AdminController::class, 'getJob'])->name('api.job');
    Route::put('/api/job/{id}', [AdminController::class, 'updateJob'])->name('api.job.update');
    Route::delete('/api/job/{id}', [AdminController::class, 'deleteJob'])->name('api.job.delete');
    
    Route::get('/api/company/{id}', [AdminController::class, 'getCompany'])->name('api.company');
    Route::put('/api/company/{id}', [AdminController::class, 'updateCompany'])->name('api.company.update');
    Route::delete('/api/company/{id}', [AdminController::class, 'deleteCompany'])->name('api.company.delete');
});