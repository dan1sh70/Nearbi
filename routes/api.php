<?php

use App\Http\Controllers\Api\Admin\BrandController;
use App\Http\Controllers\Api\Admin\CatalogueController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\Admin\ShopVerificationController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Customer\AddressController;
use App\Http\Controllers\Api\Customer\CartController;
use App\Http\Controllers\Api\Customer\OrderController;
use App\Http\Controllers\Api\Shared\DiscoveryController;
use App\Http\Controllers\Api\Shared\NotificationController;
use App\Http\Controllers\Api\Shared\SearchController;
use App\Http\Controllers\Api\Shopkeeper\ListingController;
use App\Http\Controllers\Api\Shopkeeper\OrderManagementController;
use App\Http\Controllers\Api\Shopkeeper\ShopController;
use App\Http\Controllers\Api\Shopkeeper\UploadController;
use Illuminate\Support\Facades\Route;

// Public discovery & search (rate-limited: 60/min per IP)
Route::middleware('throttle:public-search')->group(function () {
    Route::get('/search', [SearchController::class, 'search']);
    Route::get('/search/suggest', [SearchController::class, 'suggest']);
    Route::get('/map/markers', [SearchController::class, 'markers']);
});

Route::get('/products/{product}', [DiscoveryController::class, 'showProduct']);
Route::get('/products/{product}/shops', [DiscoveryController::class, 'productShops']);

Route::get('/shops/nearby', [DiscoveryController::class, 'nearbyShops']);
Route::get('/shops/{shop}', [DiscoveryController::class, 'showShop']);
Route::get('/shops/{shop}/listings', [DiscoveryController::class, 'shopListings']);

Route::get('/categories', [DiscoveryController::class, 'categories']);
Route::get('/brands', [DiscoveryController::class, 'brands']);

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/me', [AuthController::class, 'updateProfile']);
        Route::post('/fcm-token', [AuthController::class, 'storeFcmToken']);
    });
});

Route::prefix('shopkeeper')
    ->middleware(['auth:sanctum', 'role:shopkeeper'])
    ->group(function () {
        Route::post('/shop', [ShopController::class, 'store']);
        Route::get('/shop', [ShopController::class, 'show']);
        Route::put('/shop', [ShopController::class, 'update']);
        Route::patch('/shop/hours', [ShopController::class, 'updateHours']);

        Route::middleware('shop.verified')->group(function () {
            Route::get('/listings', [ListingController::class, 'index']);
            Route::post('/listings', [ListingController::class, 'store']);
            Route::get('/listings/{listing}', [ListingController::class, 'show']);
            Route::put('/listings/{listing}', [ListingController::class, 'update']);
            Route::delete('/listings/{listing}', [ListingController::class, 'destroy']);
            Route::patch('/listings/{listing}/toggle', [ListingController::class, 'toggle']);
            Route::patch('/listings/{listing}/confirm-stock', [ListingController::class, 'confirmStock']);

            Route::post('/upload/barcode', [UploadController::class, 'barcode']);
            Route::post('/upload/barcode/confirm', [UploadController::class, 'confirmBarcode']);
            Route::post('/upload/csv', [UploadController::class, 'csv']);
            Route::post('/upload/image-scan', [UploadController::class, 'imageScan']);
            Route::get('/upload/jobs', [UploadController::class, 'jobs']);
            Route::get('/upload/jobs/{job}', [UploadController::class, 'showJob']);

            Route::get('/catalogue/search', [UploadController::class, 'catalogueSearch']);
            Route::post('/catalogue/propose', [UploadController::class, 'proposeProduct']);

            Route::get('/orders', [OrderManagementController::class, 'index']);
            Route::get('/orders/{order}', [OrderManagementController::class, 'show']);
            Route::patch('/orders/{order}/status', [OrderManagementController::class, 'updateStatus']);
            Route::patch('/orders/{order}/reject', [OrderManagementController::class, 'reject']);
        });
    });

Route::prefix('customer')
    ->middleware(['auth:sanctum', 'role:customer'])
    ->group(function () {
        Route::get('/cart', [CartController::class, 'index']);
        Route::post('/cart', [CartController::class, 'store']);
        Route::put('/cart/{cartItem}', [CartController::class, 'update']);
        Route::delete('/cart/{cartItem}', [CartController::class, 'destroy']);
        Route::delete('/cart', [CartController::class, 'clear']);

        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
        Route::delete('/orders/{order}', [OrderController::class, 'cancel']);

        Route::get('/addresses', [AddressController::class, 'index']);
        Route::post('/addresses', [AddressController::class, 'store']);
        Route::put('/addresses/{address}', [AddressController::class, 'update']);
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy']);
        Route::patch('/addresses/{address}/default', [AddressController::class, 'setDefault']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    });

Route::prefix('admin')
    ->middleware(['auth:sanctum', 'role:admin'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/search-insights', [DashboardController::class, 'searchInsights']);

        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);

        Route::get('/shops', [ShopVerificationController::class, 'index']);
        Route::get('/shops/{shop}', [ShopVerificationController::class, 'show']);
        Route::patch('/shops/{shop}/approve', [ShopVerificationController::class, 'approve']);
        Route::patch('/shops/{shop}/reject', [ShopVerificationController::class, 'reject']);
        Route::patch('/shops/{shop}/toggle-active', [ShopVerificationController::class, 'toggleActive']);

        Route::get('/products', [CatalogueController::class, 'index']);
        Route::post('/products', [CatalogueController::class, 'store']);
        Route::get('/products/{product}', [CatalogueController::class, 'show']);
        Route::put('/products/{product}', [CatalogueController::class, 'update']);
        Route::delete('/products/{product}', [CatalogueController::class, 'destroy']);
        Route::patch('/products/{product}/verify', [CatalogueController::class, 'verify']);
        Route::post('/products/{source}/merge', [CatalogueController::class, 'merge']);

        Route::get('/categories', [CategoryController::class, 'index']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

        Route::get('/brands', [BrandController::class, 'index']);
        Route::post('/brands', [BrandController::class, 'store']);
        Route::put('/brands/{brand}', [BrandController::class, 'update']);
        Route::delete('/brands/{brand}', [BrandController::class, 'destroy']);

        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
    });
