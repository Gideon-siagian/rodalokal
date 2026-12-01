<?php

namespace App\Notifications;

use App\Models\Booking;

class PesananDiterima extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return "Pesanan {$this->booking->code} diterima rental";
    }

    protected function body(): string
    {
        $b = $this->booking;

        return "{$b->partner->name} menerima pesanan {$b->vehicle->model} untuk {$b->start_date->translatedFormat('j M')} – {$b->end_date->translatedFormat('j M Y')}. Kontak dan alamat rental sekarang terbuka di halaman pesanan.";
    }

    protected function url(): string
    {
        return route('bookings.show', $this->booking);
    }

    protected function actionText(): string
    {
        return 'Lihat pesanan';
    }
}
