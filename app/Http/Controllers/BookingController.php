<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    private const MESSAGES = [
        'batal' => 'Pesanan dibatalkan. Refund diproses ke metode pembayaranmu dalam 1×24 jam.',
        'serah-terima' => 'Serah terima tercatat. Selamat jalan! GPS aktif selama masa sewa.',
        'kembali' => 'Pengembalian dicatat. Menunggu rental mengonfirmasi.',
        'nilai' => 'Terima kasih atas ulasanmu.',
    ];

    public function index(Request $request): View
    {
        return view('bookings.index', [
            'bookings' => $request->user()->bookings()->with(['vehicle', 'partner'])->latest()->get(),
        ]);
    }

    public function show(Request $request, Booking $booking, BookingService $service): View
    {
        $this->ensureOwner($request, $booking);
        $booking->load(['vehicle.city', 'partner.city', 'user']);

        return view('bookings.show', [
            'booking' => $booking,
            'refundIfCancel' => $booking->status === BookingStatus::Dikonfirmasi ? $service->refundPercent($booking, now()) : 100,
        ]);
    }

    public function action(Request $request, Booking $booking, string $aksi, BookingService $service): RedirectResponse
    {
        $this->ensureOwner($request, $booking);

        try {
            match ($aksi) {
                'batal' => $service->cancelByCustomer($booking),
                'serah-terima' => $service->handOver($booking),
                'kembali' => $service->requestReturn($booking),
                'nilai' => $service->rate($booking, ...$this->ratingInput($request)),
            };
        } catch (InvalidBookingTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = self::MESSAGES[$aksi];
        if ($aksi === 'batal' && $booking->fresh()->refund_percent === 0) {
            $message = 'Pesanan dibatalkan. Tidak ada pengembalian dana sesuai kebijakan pembatalan.';
        }

        return redirect()->route('bookings.show', $booking)->with('success', $message);
    }

    /** @return array{0:int,1:?string} */
    private function ratingInput(Request $request): array
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'max:500'],
        ]);

        return [(int) $data['rating'], $data['review'] ?? null];
    }

    private function ensureOwner(Request $request, Booking $booking): void
    {
        abort_unless((int) $booking->user_id === $request->user()->id, 403);
    }
}
