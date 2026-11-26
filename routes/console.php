<?php

use App\Services\BookingService;
use App\Services\TrackingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('bookings:expire', function (BookingService $bookings) {
    $this->info($bookings->expireOverdue().' pesanan kedaluwarsa.');
})->purpose('Tandai pesanan yang tidak dijawab rental dalam 60 menit sebagai kedaluwarsa (refund 100%).');

Artisan::command('tracking:detect-signal-loss', function (TrackingService $tracking) {
    $this->info($tracking->detectSignalLoss().' peringatan sinyal hilang dibuat.');
})->purpose('Buat peringatan untuk sewa berjalan yang tidak mengirim posisi GPS.');

Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
Schedule::command('tracking:detect-signal-loss')->everyMinute()->withoutOverlapping();
