<?php

namespace App\Notifications;

use App\Models\Booking;

class SewaSelesai extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return "Sewa {$this->booking->code} selesai";
    }

    protected function body(): string
    {
        $b = $this->booking;
        $deposit = $b->deposit ? ' Deposit '.rupiah($b->deposit).' dikembalikan dalam 1×24 jam.' : '';

        return "{$b->partner->name} mengonfirmasi {$b->vehicle->model} sudah kembali. Terima kasih sudah menyewa lewat Rodalokal.".$deposit;
    }

    protected function url(): string
    {
        return route('bookings.show', $this->booking);
    }

    protected function actionText(): string
    {
        return 'Beri nilai rental';
    }
}
