<?php

use App\Models\User;
use App\Services\BookingService;
use App\Services\DamageClaimService;
use App\Services\TrackingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('bookings:expire', function (BookingService $bookings) {
    $this->info($bookings->expireOverdue().' pesanan kedaluwarsa.');
    $this->info($bookings->expireStaleKycHolds().' pesanan tertahan KTP dibatalkan.');
})->purpose('Tandai pesanan yang tidak dijawab rental dalam 60 menit, atau yang KTP penyewanya tidak selesai diperiksa, sebagai kedaluwarsa (refund 100%).');

Artisan::command('tracking:detect-signal-loss', function (TrackingService $tracking) {
    $this->info($tracking->detectSignalLoss().' peringatan sinyal hilang dibuat.');
})->purpose('Buat peringatan untuk sewa berjalan yang tidak mengirim posisi GPS.');

Artisan::command('bookings:auto-confirm-returns', function (BookingService $bookings) {
    $this->info($bookings->autoConfirmReturns().' pengembalian dikonfirmasi otomatis.');
})->purpose('Konfirmasi otomatis pengembalian yang tidak dijawab mitra dalam batas waktu (default 24 jam).');

Artisan::command('claims:auto-accept', function (DamageClaimService $claims) {
    $this->info($claims->autoAcceptExpired().' klaim kerusakan diterima otomatis.');
})->purpose('Terima otomatis klaim kerusakan yang tidak ditanggapi pelanggan dalam batas waktu.');

Artisan::command('rodalokal:jadikan-admin {email}', function (string $email) {
    $user = User::where('email', Str::lower($email))->first();

    if (! $user) {
        $this->error("Pengguna {$email} tidak ditemukan. Daftarkan akun pelanggan dulu.");

        return 1;
    }

    $user->forceFill(['is_admin' => true])->save();
    $this->info("{$user->name} ({$user->email}) sekarang admin.");

    return 0;
})->purpose('Jadikan akun pelanggan sebagai admin Rodalokal');

Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
Schedule::command('tracking:detect-signal-loss')->everyMinute()->withoutOverlapping();
Schedule::command('bookings:auto-confirm-returns')->everyMinute()->withoutOverlapping();
Schedule::command('claims:auto-accept')->everyMinute()->withoutOverlapping();
