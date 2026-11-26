<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\KycFileController;
use App\Http\Controllers\Mitra\AuthController as MitraAuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SearchController::class, 'home'])->name('home');
Route::get('/cari', [SearchController::class, 'go'])->name('search.go');
Route::get('/sewa/{city:slug}', [SearchController::class, 'index'])->name('search');
Route::get('/kendaraan/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');
Route::get('/bandingkan', [CompareController::class, 'index'])->name('compare.index');
Route::post('/bandingkan/{vehicle}', [CompareController::class, 'store'])->name('compare.add');
Route::delete('/bandingkan/{vehicle}', [CompareController::class, 'destroy'])->name('compare.remove');

Route::middleware('auth')->group(function () {
    Route::post('/kendaraan/{vehicle}/chat', [ChatController::class, 'store'])->name('chat.store');
    Route::get('/pesan/{vehicle}', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/pesan/{vehicle}', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/kyc/{user}/{jenis}', KycFileController::class)->whereIn('jenis', ['ktp', 'selfie'])->name('kyc.file');
    Route::get('/dashboard', fn () => redirect()->route('bookings.index'))->name('dashboard');
    Route::get('/pesanan', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/pesanan/{booking:code}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/pesanan/{booking:code}/{aksi}', [BookingController::class, 'action'])
        ->whereIn('aksi', ['batal', 'serah-terima', 'kembali', 'nilai'])
        ->name('bookings.action');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('mitra')->name('mitra.')->group(function () {
    Route::middleware('guest:partner')->group(function () {
        Route::get('/login', [MitraAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [MitraAuthController::class, 'login']);
        Route::get('/register', [MitraAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [MitraAuthController::class, 'register']);
    });

    Route::middleware('auth:partner')->group(function () {
        Route::post('/logout', [MitraAuthController::class, 'logout'])->name('logout');
        Route::get('/', fn () => 'Dashboard mitra')->name('dashboard');
    });
});

// SEMENTARA (Task 10): dihapus bertahap di Task 11–19.
Route::prefix('mitra')->name('mitra.')->middleware('auth:partner')->group(function () {
    Route::get('/armada', fn () => abort(404))->name('vehicles.index');
    Route::get('/chat', fn () => abort(404))->name('chat.index');
    Route::get('/lacak', fn () => abort(404))->name('tracking.index');
});

require __DIR__.'/auth.php';
