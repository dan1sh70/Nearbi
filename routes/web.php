<?php

use App\Http\Controllers\Web\Admin\AuthController;
use App\Http\Controllers\Web\Admin\BannerAdController;
use App\Http\Controllers\Web\Admin\CategoryBrandController;
use App\Http\Controllers\Web\Admin\DashboardController;
use App\Http\Controllers\Web\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Web\Admin\ProductController;
use App\Http\Controllers\Web\Admin\ShopController;
use App\Http\Controllers\Web\Admin\UserController;
use App\Http\Controllers\Web\Admin\UtmController;
use App\Http\Controllers\Web\CustomerWebController;
use App\Http\Controllers\Web\Shopkeeper\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CustomerWebController::class, 'home'])->name('web.home');
Route::get('/categories', [CustomerWebController::class, 'categories'])->name('web.categories');
Route::get('/search', [CustomerWebController::class, 'search'])->name('web.search');
Route::get('/products/{product}', [CustomerWebController::class, 'product'])->name('web.product');
Route::get('/shops/{shop}', [CustomerWebController::class, 'shop'])->name('web.shop');
Route::post('/shops/{shop}/rate', [CustomerWebController::class, 'rateShop'])
    ->middleware('throttle:10,1')
    ->name('web.shop.rate');
Route::post('/location', [CustomerWebController::class, 'setLocation'])
    ->middleware('throttle:30,1')
    ->name('web.location.update');
Route::get('/ads/{ad}/visit', [CustomerWebController::class, 'visitAd'])->name('web.ad.visit');
Route::get('/my-orders', [CustomerWebController::class, 'orders'])->name('web.orders');
Route::get('/profile', [CustomerWebController::class, 'profile'])->name('web.profile');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware(['auth', 'role:admin'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/search-insights', [DashboardController::class, 'searchInsights'])->name('search-insights');

        Route::get('/shops', [ShopController::class, 'index'])->name('shops.index');
        Route::get('/shops/{shop}', [ShopController::class, 'show'])->name('shops.show');
        Route::patch('/shops/{shop}/approve', [ShopController::class, 'approve'])->name('shops.approve');
        Route::patch('/shops/{shop}/reject', [ShopController::class, 'reject'])->name('shops.reject');
        Route::patch('/shops/{shop}/toggle-active', [ShopController::class, 'toggleActive'])->name('shops.toggle-active');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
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
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');

        Route::get('/marketing', [BannerAdController::class, 'index'])->name('marketing.index');
        Route::post('/banners', [BannerAdController::class, 'storeBanner'])->name('banners.store');
        Route::patch('/banners/{banner}/toggle', [BannerAdController::class, 'toggleBanner'])->name('banners.toggle');
        Route::delete('/banners/{banner}', [BannerAdController::class, 'destroyBanner'])->name('banners.destroy');
        Route::post('/ads', [BannerAdController::class, 'storeAd'])->name('ads.store');
        Route::patch('/ads/{ad}/toggle', [BannerAdController::class, 'toggleAd'])->name('ads.toggle');
        Route::delete('/ads/{ad}', [BannerAdController::class, 'destroyAd'])->name('ads.destroy');

        Route::get('/utm', [UtmController::class, 'index'])->name('utm.index');
        Route::post('/utm', [UtmController::class, 'store'])->name('utm.store');
        Route::patch('/utm/{utmLink}/toggle', [UtmController::class, 'toggle'])->name('utm.toggle');
        Route::delete('/utm/{utmLink}', [UtmController::class, 'destroy'])->name('utm.destroy');
    });
});

Route::prefix('shopkeeper')->name('shopkeeper.')->group(function () {
    Route::get('/login', [PortalController::class, 'showLogin'])->name('login');
    Route::post('/login', [PortalController::class, 'login'])->name('login.submit');
    Route::get('/register', [PortalController::class, 'showRegister'])->name('register');
    Route::post('/register', [PortalController::class, 'register'])->name('register.submit');

    Route::middleware(['auth', 'role:shopkeeper'])->group(function () {
        Route::post('/logout', [PortalController::class, 'logout'])->name('logout');
        Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
        Route::post('/shop', [PortalController::class, 'saveShop'])->name('shop.save');
        Route::post('/notifications/read', [PortalController::class, 'markNotificationsRead'])->name('notifications.read');

        Route::get('/listings', [PortalController::class, 'listings'])->name('listings');
        Route::post('/listings', [PortalController::class, 'storeListing'])->name('listings.store');
        Route::post('/listings/barcode-lookup', [PortalController::class, 'barcodeLookup'])->name('listings.barcode-lookup');
        Route::post('/listings/barcode-save', [PortalController::class, 'barcodeSave'])->name('listings.barcode-save');
        Route::patch('/listings/barcode-settings', [PortalController::class, 'saveBarcodeSettings'])->name('listings.barcode-settings');
        Route::patch('/listings/{listing}/publish', [PortalController::class, 'publishDraftListing'])->name('listings.publish');
        Route::patch('/listings/{listing}/confirm', [PortalController::class, 'confirmStock'])->name('listings.confirm');
        Route::delete('/listings/{listing}', [PortalController::class, 'destroyListing'])->name('listings.destroy');
        Route::get('/upload', [PortalController::class, 'upload'])->name('upload');
        Route::post('/upload/csv', [PortalController::class, 'uploadCsv'])->name('upload.csv');

        Route::get('/ads', [PortalController::class, 'ads'])->name('ads');
        Route::post('/ads', [PortalController::class, 'storeAd'])->name('ads.store');
        Route::patch('/ads/{ad}/toggle', [PortalController::class, 'toggleAd'])->name('ads.toggle');
        Route::delete('/ads/{ad}', [PortalController::class, 'destroyAd'])->name('ads.destroy');

        Route::get('/orders', [PortalController::class, 'orders'])->name('orders');
        Route::get('/orders/poll', [PortalController::class, 'ordersPoll'])->name('orders.poll');
        Route::patch('/orders/{order}/status', [PortalController::class, 'updateOrderStatus'])->name('orders.status');
        Route::patch('/orders/{order}/reject', [PortalController::class, 'rejectOrder'])->name('orders.reject');

        Route::get('/subscribe', [PortalController::class, 'subscribe'])->name('subscribe');
        Route::post('/subscribe', [PortalController::class, 'activateSubscription'])->name('subscribe.activate');
        Route::post('/subscribe/cancel', [PortalController::class, 'cancelSubscription'])->name('subscribe.cancel');
    });
});
