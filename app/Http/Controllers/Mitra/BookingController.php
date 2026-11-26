<?php

namespace App\Http\Controllers\Mitra;

use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;

class BookingController extends MitraController
{
    private const MESSAGES = [
        'terima' => 'Pesanan diterima. Kontak dan alamatmu kini terlihat oleh penyewa.',
        'tolak' => 'Pesanan ditolak. Penyewa mendapat uang kembali 100%.',
        'kembali' => 'Pengembalian dikonfirmasi. Dana dicairkan 1×24 jam.',
    ];

    public function update(Booking $booking, string $aksi, BookingService $service): RedirectResponse
    {
        $this->ensureOwns($booking->partner_id);

        try {
            match ($aksi) {
                'terima' => $service->accept($booking),
                'tolak' => $service->reject($booking),
                'kembali' => $service->confirmReturn($booking, 'mitra'),
            };
        } catch (InvalidBookingTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mitra.dashboard')->with('success', self::MESSAGES[$aksi]);
    }
}
