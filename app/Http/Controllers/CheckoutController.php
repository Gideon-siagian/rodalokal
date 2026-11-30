<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingNotAllowed;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Vehicle;
use App\Services\BookingService;
use App\Services\PricingService;
use App\Support\SearchFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, Vehicle $vehicle, PricingService $pricing): View
    {
        $vehicle->load(['city', 'partner']);
        $filters = SearchFilters::fromRequest($request);

        return view('checkout.create', [
            'vehicle' => $vehicle,
            'filters' => $filters,
            'deliver' => $request->boolean('antar') && $vehicle->delivery_fee !== null,
            // Total tanpa antar; biaya antar ditambahkan di layar (Alpine) bila dicentang.
            'quote' => $pricing->quote($vehicle, $filters->start, $filters->end, false),
            'user' => $request->user(),
        ]);
    }

    public function store(StoreBookingRequest $request, Vehicle $vehicle, BookingService $bookings): RedirectResponse
    {
        $user = $request->user();
        $user->fill(['name' => $request->input('name'), 'phone' => $request->input('phone')]);

        if ($user->needsKycUpload() && $request->hasFile('ktp') && $request->hasFile('selfie')) {
            $user->fill([
                'ktp_path' => $request->file('ktp')->store("kyc/{$user->id}", 'local'),
                'selfie_path' => $request->file('selfie')->store("kyc/{$user->id}", 'local'),
                'kyc_status' => 'pending',
                'kyc_rejection_reason' => null,
                'kyc_reviewed_at' => null,
            ]);
        }
        $user->save();

        try {
            $booking = $bookings->create($user, $vehicle, [
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
                'deliver' => $request->boolean('deliver'),
                'delivery_address' => $request->input('delivery_address'),
                'note' => $request->input('note'),
                'payment_method' => $request->input('payment_method'),
                'gps_consent' => $request->boolean('gps_consent'),
            ]);
        } catch (BookingNotAllowed $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)->with('success', $user->isKycPending()
            ? 'Pembayaran diterima (simulasi). KTP-mu sedang diperiksa admin; rental bisa menerima pesanan setelah KTP disetujui.'
            : 'Pembayaran diterima (simulasi). Menunggu konfirmasi rental, paling lama 60 menit.');
    }
}
