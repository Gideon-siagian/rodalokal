<?php

namespace App\Notifications;

use App\Models\Booking;

class PesananDibatalkanPelanggan extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return "Pesanan {$this->booking->code} dibatalkan penyewa";
    }

    protected function body(): string
    {
        $b = $this->booking;

        return "{$b->user->name} membatalkan pesanan {$b->vehicle->model} untuk {$b->start_date->translatedFormat('j M')} – {$b->end_date->translatedFormat('j M Y')}. Tanggal itu kembali tersedia.";
    }

    protected function url(): string
    {
        return route('mitra.dashboard');
    }
}
