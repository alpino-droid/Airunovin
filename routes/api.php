<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\EventApiController;
use App\Http\Controllers\Api\ClubApiController;
use App\Http\Controllers\Api\MarketplaceApiController;
use App\Http\Controllers\Api\NotificationApiController;
use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\SearchApiController;
use App\Http\Controllers\Api\ForumApiController;

// Rute Publik (Bisa diakses tanpa login)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/midtrans/callback', [\App\Http\Controllers\PaymentCallbackController::class, 'handle'])->name('midtrans.callback');
Route::get('/home', [HomeController::class, 'index']);
Route::get('/events', [EventApiController::class, 'index']);
Route::get('/events/{id}', [EventApiController::class, 'show'])->whereNumber('id');
Route::get('/clubs', [ClubApiController::class, 'index']);
Route::get('/clubs/{id}', [ClubApiController::class, 'show'])->whereNumber('id');
Route::get('/marketplace', [MarketplaceApiController::class, 'index']);
Route::get('/marketplace/{id}', [MarketplaceApiController::class, 'show'])->whereNumber('id');
Route::get('/forum', [ForumApiController::class, 'index']);
Route::get('/forum/{id}', [ForumApiController::class, 'show'])->whereNumber('id');
Route::post('/forum/{id}/like', [ForumApiController::class, 'toggleLike'])->whereNumber('id');
Route::get('/search', [SearchApiController::class, 'globalSearch']);
Route::get('/search/suggest', [SearchApiController::class, 'searchSuggest']);

// Rute Terproteksi (Wajib membawa Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Dashboard & Profile
    Route::get('/dashboard', [DashboardApiController::class, 'index']);
    Route::get('/dashboard/events', [DashboardApiController::class, 'events']);
    Route::get('/dashboard/purchases', [DashboardApiController::class, 'purchases']);
    Route::post('/dashboard/profile', [DashboardApiController::class, 'updateProfile']);
    Route::get('/dashboard/club', [DashboardApiController::class, 'club']);
    Route::post('/dashboard/club', [DashboardApiController::class, 'saveClub']);
    Route::delete('/dashboard/club', [DashboardApiController::class, 'destroyClub']);
    Route::get('/dashboard/marketplace', [DashboardApiController::class, 'marketplace']);
    Route::post('/dashboard/marketplace', [DashboardApiController::class, 'saveMarketplace']);
    Route::delete('/dashboard/marketplace', [DashboardApiController::class, 'destroyMarketplace']);
    Route::get('/dashboard/order/{id}', [DashboardApiController::class, 'getOrderDetail'])->whereNumber('id');
    Route::patch('/dashboard/order/{id}/status', [DashboardApiController::class, 'updateOrderStatus'])->whereNumber('id');
    Route::patch('/dashboard/marketplace/order/{id}/status', [DashboardApiController::class, 'updateOrderStatus'])->whereNumber('id');
    Route::post('/dashboard/order/{id}/pay', [DashboardApiController::class, 'continuePayment'])->whereNumber('id');

    // Events
    Route::post('/events', [EventApiController::class, 'store']);
    Route::post('/events/{id}', [EventApiController::class, 'update'])->whereNumber('id');
    Route::put('/events/{id}', [EventApiController::class, 'update'])->whereNumber('id');
    Route::delete('/events/{id}', [EventApiController::class, 'destroy'])->whereNumber('id');

    // Marketplace Products & Buy
    Route::get('/my-marketplaces', [DashboardApiController::class, 'myMarketplaces']);
    Route::post('/products', [DashboardApiController::class, 'storeProduct']);
    Route::post('/products/{id}', [DashboardApiController::class, 'updateProduct']);
    Route::put('/products/{id}', [DashboardApiController::class, 'updateProduct']);
    Route::delete('/products/{id}', [DashboardApiController::class, 'destroyProduct']);
    Route::post('/marketplace/{id}/buy', [MarketplaceApiController::class, 'buy']);

    // Forum
    Route::post('/forum', [ForumApiController::class, 'store']);
    Route::post('/forum/{id}', [ForumApiController::class, 'update']);
    Route::put('/forum/{id}', [ForumApiController::class, 'update']);
    Route::delete('/forum/{id}', [ForumApiController::class, 'destroy']);
    Route::post('/forum/{id}/comments', [ForumApiController::class, 'storeComment']);
    Route::delete('/forum/{id}/comments/{commentId}', [ForumApiController::class, 'destroyComment']);

    // Notifikasi
    Route::get('/notifications', [NotificationApiController::class, 'index']);
    Route::get('/notifications/{id}', [NotificationApiController::class, 'show']);
    Route::post('/notifications/mark-all-read', [NotificationApiController::class, 'markAllAsRead']);
    Route::post('/notifications/{id}/mark-read', [NotificationApiController::class, 'markAsRead']);
    Route::delete('/notifications/{id}', [NotificationApiController::class, 'destroy']);
});