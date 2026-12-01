<?php

namespace App\Notifications;

use App\Models\Booking;

class KendaraanDikembalikan extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return "{$this->booking->vehicle->model} ditandai sudah dikembalikan";
    }

    protected function body(): string
    {
        $b = $this->booking;
        $auto = $b->return_requested_at?->copy()->addHours((int) config('rodalokal.return_auto_confirm_hours'))->translatedFormat('j M H.i');

        return "{$b->user->name} menandai {$b->vehicle->model} ({$b->vehicle->plate}) sudah dikembalikan. Periksa kondisinya lalu konfirmasi; bila tidak, sistem mengonfirmasi otomatis {$auto}.";
    }

    protected function url(): string
    {
        return route('mitra.dashboard');
    }

    protected function actionText(): string
    {
        return 'Konfirmasi pengembalian';
    }
}
