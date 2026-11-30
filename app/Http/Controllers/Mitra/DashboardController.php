<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\BookingStatus;
use App\Enums\DamageClaimStatus;
use App\Models\Booking;
use App\Models\DamageClaim;
use App\Models\Partner;
use Illuminate\View\View;

class DashboardController extends MitraController
{
    public function index(): View
    {
        $partner = $this->partner();
        $bookings = $partner->bookings()->with(['vehicle', 'user', 'claim'])->latest()->get();

        $pending = $bookings->where('status', BookingStatus::MenungguKonfirmasi)->sortBy(fn (Booking $b) => [$b->confirm_deadline === null ? 1 : 0, $b->confirm_deadline?->timestamp ?? 0]);
        $returning = $bookings->where('status', BookingStatus::MenungguKonfirmasiKembali)->sortBy('return_requested_at');
        $running = $bookings->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan]);
        $history = $bookings->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::MenungguKonfirmasiKembali, BookingStatus::Selesai]);
        $thisMonth = $history->filter(fn (Booking $b) => $b->created_at->isCurrentMonth());

        $acceptedStatuses = [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::MenungguKonfirmasiKembali, BookingStatus::Selesai];
        $decided = $bookings->whereIn('status', [...$acceptedStatuses, BookingStatus::Ditolak, BookingStatus::Kedaluwarsa]);
        $accepted = $decided->whereIn('status', $acceptedStatuses)->count();

        return view('mitra.dashboard', [
            'partner' => $partner,
            'pending' => $pending,
            'returning' => $returning,
            'running' => $running,
            'history' => $history,
            'claims' => DamageClaim::whereHas('booking', fn ($q) => $q->where('partner_id', $partner->id))
                ->where(fn ($q) => $q
                    ->whereIn('status', [DamageClaimStatus::Diajukan, DamageClaimStatus::Dibantah])
                    ->orWhere('updated_at', '>=', now()->subDays(30)))
                ->with(['booking.vehicle', 'booking.user'])->latest()->get()
                ->sortBy(fn (DamageClaim $c) => $c->status->isOpen() ? 0 : 1)->values(),
            'stats' => [
                'count' => $thisMonth->count(),
                'gmv' => $thisMonth->sum(fn (Booking $b) => $b->subtotal + $b->delivery_fee),
                'net' => $thisMonth->sum(fn (Booking $b) => $b->partner_payout + $b->deposit_deduction),
                'rating' => Partner::query()->withRatingStats()->find($partner->id)->ratingLabel(),
                'acceptance' => $decided->count() ? round($accepted / $decided->count() * 100).'%' : '–',
            ],
        ]);
    }
}
