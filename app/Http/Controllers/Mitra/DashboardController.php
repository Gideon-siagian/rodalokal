<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Partner;
use Illuminate\View\View;

class DashboardController extends MitraController
{
    public function index(): View
    {
        $partner = $this->partner();
        $bookings = $partner->bookings()->with(['vehicle', 'user'])->latest()->get();

        $pending = $bookings->where('status', BookingStatus::MenungguKonfirmasi)->sortBy('confirm_deadline');
        $running = $bookings->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan]);
        $history = $bookings->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::Selesai]);
        $thisMonth = $history->filter(fn (Booking $b) => $b->created_at->isCurrentMonth());

        $decided = $bookings->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::Selesai, BookingStatus::Ditolak, BookingStatus::Kedaluwarsa]);
        $accepted = $decided->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::Selesai])->count();

        return view('mitra.dashboard', [
            'partner' => $partner,
            'pending' => $pending,
            'running' => $running,
            'history' => $history,
            'stats' => [
                'count' => $thisMonth->count(),
                'gmv' => $thisMonth->sum(fn (Booking $b) => $b->subtotal + $b->delivery_fee),
                'net' => $thisMonth->sum('partner_payout'),
                'rating' => Partner::query()->withRatingStats()->find($partner->id)->ratingLabel(),
                'acceptance' => $decided->count() ? round($accepted / $decided->count() * 100).'%' : '–',
            ],
        ]);
    }
}
