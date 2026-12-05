<?php

use App\Http\Controllers\Admin\ClaimController as AdminClaimController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\KycController as AdminKycController;
use App\Http\Controllers\Admin\PartnerController as AdminPartnerController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ClaimPhotoController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\DevMailController;
use App\Http\Controllers\KycFileController;
use App\Http\Controllers\Mitra\AlertController as MitraAlertController;
use App\Http\Controllers\Mitra\AuthController as MitraAuthController;
use App\Http\Controllers\Mitra\BookingController as MitraBookingController;
use App\Http\Controllers\Mitra\ChatController as MitraChatController;
use App\Http\Controllers\Mitra\ClaimController as MitraClaimController;
use App\Http\Controllers\Mitra\DashboardController as MitraDashboardController;
use App\Http\Controllers\Mitra\EarningsController as MitraEarningsController;
use App\Http\Controllers\Mitra\MoreController as MitraMoreController;
use App\Http\Controllers\Mitra\NotificationController as MitraNotificationController;
use App\Http\Controllers\Mitra\ProfileController as MitraProfileController;
use App\Http\Controllers\Mitra\TrackingController as MitraTrackingController;
use App\Http\Controllers\Mitra\VehicleController as MitraVehicleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

// Pelanggan & tamu
Route::get('/', [SearchController::class, 'home'])->name('home');
Route::get('/cari', [SearchController::class, 'go'])->name('search.go');
Route::get('/sewa/{city:slug}', [SearchController::class, 'index'])->name('search');
Route::get('/kendaraan/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');
Route::get('/bandingkan', [CompareController::class, 'index'])->name('compare.index');
Route::post('/bandingkan/{vehicle}', [CompareController::class, 'store'])->name('compare.add');
Route::delete('/bandingkan/{vehicle}', [CompareController::class, 'destroy'])->name('compare.remove');
Route::view('/kredit-foto', 'photo-credits')->name('photo-credits');
Route::prefix('dev/surat')->name('dev.mails.')->group(function () {
    Route::get('/', [DevMailController::class, 'index'])->name('index');
    Route::post('/kosongkan', [DevMailController::class, 'clear'])->name('clear');
    Route::get('/{demoMail}', [DevMailController::class, 'show'])->name('show');
});
Route::get('/klaim/{claim}/foto/{index}', ClaimPhotoController::class)->whereNumber('index')->name('claims.photo');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('bookings.index'))->name('dashboard');
    Route::post('/kendaraan/{vehicle}/chat', [ChatController::class, 'store'])->middleware('throttle:20,1')->name('chat.store');
    Route::get('/pesan/{vehicle}', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/pesan/{vehicle}', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/pesanan', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/pesanan/{booking:code}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/pesanan/{booking:code}/klaim/{aksi}', [ClaimController::class, 'update'])
        ->whereIn('aksi', ['terima', 'bantah'])->name('claims.respond');
    Route::post('/pesanan/{booking:code}/{aksi}', [BookingController::class, 'action'])
        ->whereIn('aksi', ['batal', 'serah-terima', 'kembali', 'nilai'])
        ->name('bookings.action');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::get('/kyc/{user}/{jenis}', KycFileController::class)->whereIn('jenis', ['ktp', 'selfie'])->name('kyc.file');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Mitra rental
Route::prefix('mitra')->name('mitra.')->group(function () {
    Route::middleware('guest:partner')->group(function () {
        Route::get('/login', [MitraAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [MitraAuthController::class, 'login'])->name('login.attempt');
        Route::get('/register', [MitraAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [MitraAuthController::class, 'register'])->name('register.attempt');
    });

    Route::middleware(['auth:partner', 'partner.not-suspended'])->group(function () {
        Route::post('/logout', [MitraAuthController::class, 'logout'])->name('logout');
        Route::get('/', [MitraDashboardController::class, 'index'])->name('dashboard');
        Route::get('/pendapatan', [MitraEarningsController::class, 'index'])->name('earnings');
        Route::get('/klaim', [MitraClaimController::class, 'index'])->name('claims.index');
        Route::get('/lainnya', [MitraMoreController::class, 'index'])->name('more');
        Route::get('/notifikasi', [MitraNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifikasi/baca-semua', [MitraNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::get('/notifikasi/{id}', [MitraNotificationController::class, 'open'])->name('notifications.open');
        Route::get('/pesanan/{booking}/klaim', [MitraClaimController::class, 'create'])->name('claims.create');
        Route::post('/pesanan/{booking}/klaim', [MitraClaimController::class, 'store'])->name('claims.store');
        Route::post('/pesanan/{booking}/{aksi}', [MitraBookingController::class, 'update'])->whereIn('aksi', ['terima', 'tolak', 'kembali'])->name('bookings.update');
        Route::get('/profil', [MitraProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil', [MitraProfileController::class, 'update'])->name('profile.update');

        Route::get('/armada', [MitraVehicleController::class, 'index'])->name('vehicles.index');
        Route::get('/armada/baru', [MitraVehicleController::class, 'create'])->name('vehicles.create');
        Route::post('/armada', [MitraVehicleController::class, 'store'])->name('vehicles.store');
        Route::get('/armada/{vehicle}/ubah', [MitraVehicleController::class, 'edit'])->name('vehicles.edit');
        Route::put('/armada/{vehicle}', [MitraVehicleController::class, 'update'])->name('vehicles.update');
        Route::patch('/armada/{vehicle}/tersedia', [MitraVehicleController::class, 'toggle'])->name('vehicles.toggle');
        Route::post('/armada/{vehicle}/gps', [MitraVehicleController::class, 'issueGpsToken'])->name('vehicles.gps');

        Route::get('/chat', [MitraChatController::class, 'index'])->name('chat.index');
        Route::post('/chat/{vehicle}/{user}', [MitraChatController::class, 'store'])->middleware('throttle:20,1')->name('chat.store');

        Route::get('/lacak', [MitraTrackingController::class, 'index'])->name('tracking.index');
        Route::get('/lacak/data', [MitraTrackingController::class, 'data'])->name('tracking.data');
        Route::post('/peringatan/{alert}/{aksi}', [MitraAlertController::class, 'update'])->whereIn('aksi', ['hubungi', 'kunci', 'aman'])->name('alerts.update');
    });
});

// Admin
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/kyc', [AdminKycController::class, 'index'])->name('kyc.index');
    Route::get('/kyc/{user}', [AdminKycController::class, 'show'])->name('kyc.show');
    Route::post('/kyc/{user}/{aksi}', [AdminKycController::class, 'update'])->whereIn('aksi', ['setujui', 'tolak'])->name('kyc.update');
    Route::get('/mitra', [AdminPartnerController::class, 'index'])->name('partners.index');
    Route::get('/mitra/{partner}', [AdminPartnerController::class, 'show'])->name('partners.show');
    Route::post('/mitra/{partner}/{aksi}', [AdminPartnerController::class, 'update'])
        ->whereIn('aksi', ['setujui', 'tolak', 'tangguhkan', 'aktifkan'])->name('partners.update');
    Route::get('/klaim', [AdminClaimController::class, 'index'])->name('claims.index');
    Route::get('/klaim/{claim}', [AdminClaimController::class, 'show'])->name('claims.show');
    Route::post('/klaim/{claim}/putuskan', [AdminClaimController::class, 'decide'])->name('claims.decide');
});

require __DIR__.'/auth.php';
