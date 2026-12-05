<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Partner;
use Illuminate\Support\Collection;

/** Angka pendapatan & riwayat pencairan mitra (dipakai halaman Pesanan dan Pendapatan). */
class PartnerEarnings
{
    private const ACCEPTED = [
        BookingStatus::Dikonfirmasi, BookingStatus::Berjalan,
        BookingStatus::MenungguKonfirmasiKembali, BookingStatus::Selesai,
    ];

    /** Pesanan yang diterima mitra, terbaru dulu, dengan kendaraan & klaim. */
    public function history(Partner $partner): Collection
    {
        return $partner->bookings()
            ->whereIn('status', self::ACCEPTED)
            ->with(['vehicle', 'user', 'claim'])
            ->latest()
            ->get();
    }

    /** @return array{count:int, gmv:int, net:int, rating:string, acceptance:string} */
    public function stats(Partner $partner): array
    {
        $bookings = $partner->bookings()->get();
        $thisMonth = $bookings
            ->filter(fn (Booking $b) => in_array($b->status, self::ACCEPTED, true) && $b->created_at->isCurrentMonth());
        $decided = $bookings->filter(fn (Booking $b) => in_array($b->status, [...self::ACCEPTED, BookingStatus::Ditolak, BookingStatus::Kedaluwarsa], true));
        $accepted = $decided->filter(fn (Booking $b) => in_array($b->status, self::ACCEPTED, true))->count();

        return [
            'count' => $thisMonth->count(),
            'gmv' => (int) $thisMonth->sum(fn (Booking $b) => $b->subtotal + $b->delivery_fee),
            'net' => (int) $thisMonth->sum(fn (Booking $b) => $b->partner_payout + $b->deposit_deduction),
            'rating' => Partner::query()->withRatingStats()->find($partner->id)->ratingLabel(),
            'acceptance' => $decided->count() ? round($accepted / $decided->count() * 100).'%' : '–',
        ];
    }
}
