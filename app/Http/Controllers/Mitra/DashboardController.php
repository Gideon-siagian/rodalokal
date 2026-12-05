<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\TrackingAlert;
use App\Services\PartnerClaims;
use App\Services\PartnerEarnings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends MitraController
{
    public function index(Request $request, PartnerEarnings $earnings, PartnerClaims $claims): View
    {
        $partner = $this->partner();
        $tab = $request->query('tab');
        $bookings = $partner->bookings()->with(['vehicle', 'user', 'claim'])->latest()->get();

        return view('mitra.dashboard', [
            'partner' => $partner,
            'requestedTab' => in_array($tab, ['klaim', 'kembali', 'berjalan'], true) ? $tab : null,
            'pending' => $bookings->where('status', BookingStatus::MenungguKonfirmasi)
                ->sortBy(fn (Booking $b) => [$b->confirm_deadline === null ? 1 : 0, $b->confirm_deadline?->timestamp ?? 0]),
            'returning' => $bookings->where('status', BookingStatus::MenungguKonfirmasiKembali)->sortBy('return_requested_at'),
            'running' => $bookings->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan]),
            'claims' => $claims->forPartner($partner),
            'stats' => $earnings->stats($partner),
            'alertCount' => TrackingAlert::open()->whereHas('vehicle', fn ($q) => $q->where('partner_id', $partner->id))->count(),
        ]);
    }
}
