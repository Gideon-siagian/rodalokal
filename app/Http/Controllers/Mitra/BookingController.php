<?php

namespace App\Http\Controllers\Mitra;

use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;

class BookingController extends MitraController
{
    public function update(Booking $booking, string $aksi, BookingService $service): RedirectResponse
    {
        $this->ensureOwns($booking->partner_id);

        try {
            $aksi === 'terima' ? $service->accept($booking) : $service->reject($booking);
        } catch (InvalidBookingTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mitra.dashboard')->with('success', $aksi === 'terima'
            ? 'Pesanan diterima. Kontak dan alamatmu kini terlihat oleh penyewa.'
            : 'Pesanan ditolak. Penyewa mendapat uang kembali 100%.');
    }
}
