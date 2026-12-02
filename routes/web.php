<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HalamanController;
use App\Http\Controllers\ClubController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ForumController;

// ============ ROUTE HALAMAN PUBLIK ============
Route::get('/', [EventController::class, 'home'])->name('home');
Route::get('/event', [EventController::class, 'event'])->name('event');
Route::middleware('auth')->get('/event/create', [EventController::class, 'eventCreate'])->name('event.create');
Route::get('/event/{event}', [EventController::class, 'isiEvent'])->whereNumber('event')->name('isiEvent');
Route::get('/marketplace', [HalamanController::class, 'marketplace'])->name('marketplace');
Route::get('/marketplace/toko/{marketplace?}', [MarketplaceController::class, 'market'])->name('market');
Route::get('/marketplace/nama/{marketplace?}', [MarketplaceController::class, 'market']);
Route::get('/market/{marketplace?}', [MarketplaceController::class, 'market']);
Route::get('/marketplace/{product}', [ProductController::class, 'isiMarketplace'])->whereNumber('product')->name('isiMarketplace');
Route::get('/club', [ClubController::class, 'home'])->name('club');
Route::get('/club/{club}', [ClubController::class, 'isiClub'])->name('isiClub');
Route::get('/club/{club}/forum', [ClubController::class, 'clubForum'])->name('club.forum');
Route::get('/search', [HalamanController::class, 'globalSearch'])->name('global.search');
Route::get('/search/suggest', [HalamanController::class, 'searchSuggest'])->name('search.suggest');
Route::view('/tentang', 'pages.about')->name('about');
Route::view('/kebijakan-privasi', 'pages.privacy')->name('privacy');
Route::get('/forum', [ForumController::class, 'index'])->name('forum');
Route::middleware('auth')->group(function () {
    Route::post('/forum', [ForumController::class, 'store'])->name('forum.store');
    Route::put('/forum/{forum}', [ForumController::class, 'update'])->name('forum.update');
    Route::delete('/forum/{forum}', [ForumController::class, 'destroy'])->name('forum.destroy');
    Route::post('/forum/{forum}/like', [ForumController::class, 'toggleLike'])->name('forum.like');
    Route::post('/forum/{forum}/comments', [ForumController::class, 'storeComment'])->name('forum.comments.store');
    Route::delete('/forum/{forum}/comments/{comment}', [ForumController::class, 'destroyComment'])->name('forum.comments.destroy');
});

// ============ ROUTE AUTH KHUSUS ADMIN ============
Route::get('/admin/login', [App\Http\Controllers\AdminController::class, 'login'])->name('admin.login');
Route::post('/admin/login', [App\Http\Controllers\AdminController::class, 'prosesLogin'])->name('admin.login.proses');
Route::post('/admin/logout', [App\Http\Controllers\AdminController::class, 'logout'])->name('admin.logout');

// ============ ROUTE ADMIN (PROTECTED) ============
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/dashboard', [App\Http\Controllers\AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/admin/club', [App\Http\Controllers\AdminController::class, 'club'])->name('admin.club');
    Route::get('/admin/event', [App\Http\Controllers\AdminController::class, 'event'])->name('admin.event');
    Route::get('/admin/marketplace', [App\Http\Controllers\AdminController::class, 'marketplace'])->name('admin.marketplace');
    Route::get('/admin/product', [App\Http\Controllers\AdminController::class, 'product'])->name('admin.product');
    Route::get('/admin/registrasi', [App\Http\Controllers\AdminController::class, 'registrasi'])->name('admin.registrasi');
    Route::get('/admin/settings', [App\Http\Controllers\AdminController::class, 'settings'])->name('admin.settings');
    Route::get('/admin/search', [App\Http\Controllers\AdminController::class, 'adminSearch'])->name('admin.search');
    Route::get('/admin/search/suggest', [App\Http\Controllers\AdminController::class, 'searchSuggest'])->name('admin.search.suggest');

    // Admin Event CRUD & Status
    Route::post('/admin/event', [App\Http\Controllers\AdminController::class, 'eventStore'])->name('admin.event.store');
    Route::put('/admin/event/{id}', [App\Http\Controllers\AdminController::class, 'eventUpdate'])->name('admin.event.update');
    Route::delete('/admin/event/{id}', [App\Http\Controllers\AdminController::class, 'eventDestroy'])->name('admin.event.destroy');
    Route::match(['post', 'patch'], '/admin/event/{id}/status', [App\Http\Controllers\AdminController::class, 'eventStatus'])->name('admin.event.status');

    // Admin Club CRUD & Status
    Route::post('/admin/club', [App\Http\Controllers\AdminController::class, 'clubStore'])->name('admin.club.store');
    Route::put('/admin/club/{id}', [App\Http\Controllers\AdminController::class, 'clubUpdate'])->name('admin.club.update');
    Route::delete('/admin/club/{id}', [App\Http\Controllers\AdminController::class, 'clubDestroy'])->name('admin.club.destroy');
    Route::match(['post', 'patch'], '/admin/club/{id}/status', [App\Http\Controllers\AdminController::class, 'clubStatus'])->name('admin.club.status');

    // Admin Marketplace (Toko) CRUD & Status
    Route::post('/admin/marketplace', [App\Http\Controllers\AdminController::class, 'marketplaceStore'])->name('admin.marketplace.store');
    Route::put('/admin/marketplace/{id}', [App\Http\Controllers\AdminController::class, 'marketplaceUpdate'])->name('admin.marketplace.update');
    Route::delete('/admin/marketplace/{id}', [App\Http\Controllers\AdminController::class, 'marketplaceDestroy'])->name('admin.marketplace.destroy');
    Route::match(['post', 'patch'], '/admin/marketplace/{id}/status', [App\Http\Controllers\AdminController::class, 'marketplaceStatus'])->name('admin.marketplace.status');

    // Admin Product CRUD & Status
    Route::post('/admin/product', [App\Http\Controllers\AdminController::class, 'productStore'])->name('admin.product.store');
    Route::put('/admin/product/{id}', [App\Http\Controllers\AdminController::class, 'productUpdate'])->name('admin.product.update');
    Route::delete('/admin/product/{id}', [App\Http\Controllers\AdminController::class, 'productDestroy'])->name('admin.product.destroy');
    Route::match(['post', 'patch'], '/admin/product/{id}/status', [App\Http\Controllers\AdminController::class, 'productStatus'])->name('admin.product.status');

    // Admin User Status & Delete
    Route::match(['post', 'patch'], '/admin/user/{id}/status', [App\Http\Controllers\AdminController::class, 'userStatus'])->name('admin.user.status');
    Route::delete('/admin/user/{id}', [App\Http\Controllers\AdminController::class, 'userDestroy'])->name('admin.user.destroy');
});

Route::get('/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['id', 'en'], true), 404);

    session()->put('locale', $locale);
    cookie()->queue(cookie()->forever('locale', $locale));
    app()->setLocale($locale);

    $previousUrl = url()->previous();
    if (!$previousUrl || str_contains($previousUrl, '/language/')) {
        $previousUrl = route('home');
    }

    return redirect()->to($previousUrl);
})->name('language.switch');

// ============ ROUTE NOTIFIKASI ============
Route::get('/notifikasi', [NotificationController::class, 'index'])->defaults('mode', 'all')->name('notifications');
Route::get('/notifikasi/penjual', [NotificationController::class, 'index'])->defaults('mode', 'seller')->name('notifications.seller');
Route::get('/notifikasi/pembeli', [NotificationController::class, 'index'])->defaults('mode', 'buyer')->name('notifications.buyer');
Route::post('/notifikasi/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');
Route::post('/notifikasi/{id}/mark-read', [NotificationController::class, 'markAsRead'])->whereNumber('id')->name('notifications.markRead');
Route::delete('/notifikasi/{id}', [NotificationController::class, 'destroy'])->whereNumber('id')->name('notifications.destroy');
Route::get('/notifikasi/{id}', [NotificationController::class, 'show'])->whereNumber('id')->name('notifications.detail');

// ============ WEBHOOK MIDTRANS PAYMENT GATEWAY ============
Route::post('/midtrans/callback', [\App\Http\Controllers\PaymentCallbackController::class, 'handle'])->name('midtrans.callback.web');

// ============ LARAVEL BREEZE AUTHENTICATION ============
require __DIR__.'/auth.php';

// ============ ROUTE YANG BUTUH LOGIN ============
Route::middleware('auth')->group(function () {
    
    // Profile (Laravel Breeze)
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [\App\Http\Controllers\ProfileController::class, 'destroy'])->name('profile.destroy');

    // Dashboard
    Route::get('/dashboard', [UserController::class, 'dashboard'])->name('dashboard');
    Route::get('/event-saya', [UserController::class, 'myEvents'])->name('dashboard.events');
    Route::get('/dashboard/events', [UserController::class, 'myEvents']);
    Route::get('/pesanan-saya', [UserController::class, 'myOrders'])->name('buyer.orders');
    Route::get('/dashboard/pesanan', [UserController::class, 'myOrders']);
    Route::get('/dashboardMarketplace', [HalamanController::class, 'DM'])->name('dashboardMarketplace');
    Route::get('/dashboardMarketplace/create', [MarketplaceController::class, 'create'])->name('marketplace.create');
    Route::post('/dashboardMarketplace', [MarketplaceController::class, 'store'])->name('marketplace.store');
    Route::get('/dashboardMarketplace/{marketplace}/edit', [MarketplaceController::class, 'edit'])->name('marketplace.edit');
    Route::put('/dashboardMarketplace/{marketplace}', [MarketplaceController::class, 'update'])->name('marketplace.update');
    Route::delete('/dashboardMarketplace/{marketplace}', [MarketplaceController::class, 'destroy'])->name('marketplace.destroy');
    Route::get('/dashboardMarketplace/product/create', [ProductController::class, 'create'])->name('product.create');
    Route::post('/dashboardMarketplace/product', [ProductController::class, 'store'])->name('product.store');
    Route::get('/dashboardMarketplace/product/{product}/edit', [ProductController::class, 'edit'])->name('product.edit');
    Route::put('/dashboardMarketplace/product/{product}', [ProductController::class, 'update'])->name('product.update');
    Route::delete('/dashboardMarketplace/product/{product}', [ProductController::class, 'destroy'])->name('product.destroy');
    Route::post('/marketplace/{product}/buy', [ProductController::class, 'buy'])->whereNumber('product')->name('product.buy');
    Route::get('/dashboardMarketplace/pesanan', [MarketplaceController::class, 'orders'])->name('marketplace.orders');
    Route::match(['post', 'patch'], '/dashboardMarketplace/order/{purchase}/status', [ProductController::class, 'updateOrderStatus'])->whereNumber('purchase')->name('marketplace.order.status');
    Route::match(['post', 'patch'], '/dashboardMarketplace/order/{purchase}/update-info', [ProductController::class, 'updateOrderStatus'])->whereNumber('purchase')->name('marketplace.order.update_info');
    Route::post('/order/{purchase}/pay', [ProductController::class, 'continuePayment'])->whereNumber('purchase')->name('order.pay');
    Route::post('/order/{purchase}/sync-status', [ProductController::class, 'syncPaymentStatus'])->whereNumber('purchase')->name('order.sync_status');
    
    // Route Club
    Route::get('/dashboardClub', [ClubController::class, 'clubCreate'])->name('dashboardClub');
    Route::post('/dashboardClub', [ClubController::class, 'clubStore'])->name('dashboardClub.store');
    Route::get('/dashboardClub/{id}', [ClubController::class, 'clubShow'])->name('dashboardClub.show');
    Route::get('/dashboardClub/{id}/edit', [ClubController::class, 'clubEdit'])->name('dashboardClub.edit');
    Route::put('/dashboardClub/{id}', [ClubController::class, 'clubUpdate'])->name('dashboardClub.update');
    Route::delete('/dashboardClub/{id}', [ClubController::class, 'clubDestroy'])->name('dashboardClub.destroy');
    Route::post('/club/{club}/join', [ClubController::class, 'joinClub'])->name('club.join');
    Route::post('/club/{club}/cancel-join', [ClubController::class, 'cancelJoin'])->name('club.cancelJoin');
    Route::post('/club/{club}/member/{user}/approve', [ClubController::class, 'approveMember'])->name('club.member.approve');
    Route::post('/club/{club}/member/{user}/reject', [ClubController::class, 'rejectMember'])->name('club.member.reject');
    Route::post('/club/leave', [ClubController::class, 'leaveClub'])->name('club.leave');
    Route::delete('/club/{club}/member/{user}', [ClubController::class, 'kickMember'])->name('club.kick');

    // Forum Club (Hanya anggota resmi & pemilik club)
    Route::post('/club/{club}/forum', [ClubController::class, 'storeForumTopic'])->name('club.forum.store');
    Route::put('/club/{club}/forum/{forum}', [ClubController::class, 'updateForumTopic'])->name('club.forum.update');
    Route::post('/club/{club}/forum/{forum}/like', [ClubController::class, 'toggleForumLike'])->name('club.forum.like');
    Route::post('/club/{club}/forum/{forum}/comment', [ClubController::class, 'storeForumComment'])->name('club.forum.comment');
    Route::delete('/club/{club}/forum/{forum}', [ClubController::class, 'destroyForumTopic'])->name('club.forum.destroy');
    Route::delete('/club/{club}/forum/comment/{comment}', [ClubController::class, 'destroyForumComment'])->name('club.forum.comment.destroy');
    
    // Event & Profil
    Route::get('/event/{event}/edit', [EventController::class, 'eventEdit'])->whereNumber('event')->name('event.edit');
    Route::post('/event/store', [EventController::class, 'eventStore'])->name('event.store');
    Route::put('/event/{event}', [EventController::class, 'eventUpdate'])->whereNumber('event')->name('event.update');
    Route::delete('/event/{event}', [EventController::class, 'eventDestroy'])->whereNumber('event')->name('event.destroy');
    Route::get('/profil', [UserController::class, 'profil'])->name('profil');
    Route::put('/profil/update', [UserController::class, 'updateProfil'])->name('profil.update');
});