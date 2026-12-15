<?php

use App\Http\Controllers\PortalController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortalController::class, 'home'])->name('home');
Route::get('/cam-nang', [PortalController::class, 'index'])->name('guides');
Route::get('/dien-dan', [PortalController::class, 'index'])->name('forum');
Route::get('/cam-nang/{slug}', [PortalController::class, 'show'])->name('guides.show');
Route::get('/su-kien/noel/bang-xep-hang', [PortalController::class, 'noelLeaderboard'])->name('events.noel.leaderboard');
Route::get('/hoi-dap', [PortalController::class, 'faq'])->name('faq');
Route::get('/tai-game', [PortalController::class, 'downloads'])->name('downloads');
Route::view('/thong-bao', 'portal.notices')->name('notices');
Route::view('/ho-tro', 'portal.support')->name('support');
Route::view('/chinh-sach', 'portal.policy')->name('policy');
Route::get('/sitemap.xml', [PortalController::class, 'sitemap'])->name('sitemap');

Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [AccountController::class, 'loginForm'])->name('login');
    Route::post('/dang-nhap', [AccountController::class, 'login'])->middleware('throttle:portal-login')->name('login.submit');
});
Route::middleware('auth')->group(function () {
    Route::get('/tai-khoan', [AccountController::class, 'dashboard'])->name('account');
    Route::get('/tai-khoan/lich-su', [AccountController::class, 'history'])->name('account.history');
    Route::get('/tai-khoan/donate', [PaymentController::class, 'page'])->name('account.donate');
    Route::get('/tai-khoan/giftcode', [AccountController::class, 'feature'])->name('account.giftcode');
    Route::post('/tai-khoan/donate', [PaymentController::class, 'create'])->middleware('throttle:5,1')->name('payments.create');
    Route::get('/tai-khoan/donate/{id}', [PaymentController::class, 'order'])->whereNumber('id')->middleware('throttle:30,1')->name('payments.order');
    Route::post('/tai-khoan/donate/{id}/huy', [PaymentController::class, 'cancel'])->whereNumber('id')->middleware('throttle:5,1')->name('payments.cancel');
    Route::post('/tai-khoan/doi-coin', [PaymentController::class, 'exchange'])->middleware('throttle:10,1')->name('payments.exchange');
    Route::post('/dang-xuat', [AccountController::class, 'logout'])->name('logout');
});
Route::get('/top-nap', [PaymentController::class, 'top'])->name('payments.top');
Route::post('/api/webhooks/sepay', [PaymentController::class, 'webhook'])->middleware('throttle:120,1')->name('payments.webhook');
