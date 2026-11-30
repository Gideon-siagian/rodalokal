<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'kyc_pending' => User::where('kyc_status', 'pending')->count(),
                'held_bookings' => Booking::where('status', BookingStatus::MenungguKonfirmasi)
                    ->whereHas('user', fn ($q) => $q->where('kyc_status', 'pending'))->count(),
            ],
            'kycQueue' => User::where('kyc_status', 'pending')->oldest('updated_at')->limit(5)->get(),
        ]);
    }
}
