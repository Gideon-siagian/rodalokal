<?php

namespace App\Notifications;

use App\Enums\BookingStatus;
use App\Models\Booking;

/** Pesanan ditutup oleh rental/sistem: ditolak, kedaluwarsa, atau batal otomatis. */
class PesananDitutup extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return match ($this->booking->status) {
            BookingStatus::Ditolak => "Pesanan {$this->booking->code} ditolak rental",
            BookingStatus::Kedaluwarsa => "Pesanan {$this->booking->code} kedaluwarsa",
            default => "Pesanan {$this->booking->code} dibatalkan",
        };
    }

    protected function body(): string
    {
        $b = $this->booking;
        $reason = $b->cancel_reason
            ? rtrim($b->cancel_reason, '.').'.'
            : match ($b->status) {
                BookingStatus::Ditolak => "{$b->partner->name} tidak bisa melayani tanggal ini.",
                BookingStatus::Kedaluwarsa => 'Rental tidak menjawab dalam batas waktu.',
                default => 'Pesanan dibatalkan.',
            };
        $refund = $b->refund_amount > 0 ? ' Uang '.rupiah($b->refund_amount)." ({$b->refund_percent}%) dikembalikan ke metode pembayaranmu dalam 1×24 jam." : '';

        return $reason.$refund;
    }

    protected function url(): string
    {
        return route('bookings.show', $this->booking);
    }

    protected function actionText(): string
    {
        return 'Cari kendaraan lain';
    }
}
