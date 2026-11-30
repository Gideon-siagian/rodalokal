<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'kyc_pending' => User::where('kyc_status', 'pending')->count(),
                'partner_pending' => Partner::where('status', 'pending')->count(),
                'partner_suspended' => Partner::where('status', 'suspended')->count(),
                'held_bookings' => Booking::where('status', BookingStatus::MenungguKonfirmasi)
                    ->whereHas('user', fn ($q) => $q->where('kyc_status', 'pending'))->count(),
                'claims_disputed' => \App\Models\DamageClaim::where('status', \App\Enums\DamageClaimStatus::Dibantah)->count(),
            ],
            'kycQueue' => User::where('kyc_status', 'pending')->oldest('updated_at')->limit(5)->get(),
            'partnerQueue' => Partner::where('status', 'pending')->with('city')->oldest()->limit(5)->get(),
        ]);
    }
}
