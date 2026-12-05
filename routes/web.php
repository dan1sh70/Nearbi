<?php

use App\Http\Controllers\Web\Admin\AuthController;
use App\Http\Controllers\Web\Admin\CategoryBrandController;
use App\Http\Controllers\Web\Admin\DashboardController;
use App\Http\Controllers\Web\Admin\ProductController;
use App\Http\Controllers\Web\Admin\ShopController;
use App\Http\Controllers\Web\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware(['auth', 'role:admin'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/search-insights', [DashboardController::class, 'searchInsights'])->name('search-insights');

        Route::get('/shops', [ShopController::class, 'index'])->name('shops.index');
        Route::patch('/shops/{shop}/approve', [ShopController::class, 'approve'])->name('shops.approve');
        Route::patch('/shops/{shop}/reject', [ShopController::class, 'reject'])->name('shops.reject');
        Route::patch('/shops/{shop}/toggle-active', [ShopController::class, 'toggleActive'])->name('shops.toggle-active');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::patch('/products/{product}/verify', [ProductController::class, 'verify'])->name('products.verify');
        Route::post('/products/{source}/merge', [ProductController::class, 'merge'])->name('products.merge');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/categories', [CategoryBrandController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryBrandController::class, 'storeCategory'])->name('categories.store');
        Route::delete('/categories/{category}', [CategoryBrandController::class, 'destroyCategory'])->name('categories.destroy');
        Route::post('/brands', [CategoryBrandController::class, 'storeBrand'])->name('brands.store');
        Route::delete('/brands/{brand}', [CategoryBrandController::class, 'destroyBrand'])->name('brands.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    });
});
