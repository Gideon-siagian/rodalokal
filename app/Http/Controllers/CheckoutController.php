<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingNotAllowed;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Vehicle;
use App\Notifications\KtpMenunggu;
use App\Services\AdminNotifier;
use App\Services\BookingService;
use App\Services\PricingService;
use App\Support\SearchFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, Vehicle $vehicle, PricingService $pricing): View
    {
        // Rating partner hanya untuk tampilan ringkasan (sama seperti halaman kendaraan).
        $vehicle->load(['city', 'partner' => fn ($q) => $q->withRatingStats()]);
        abort_unless($vehicle->partner->isActive(), 404);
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
        abort_unless($vehicle->loadMissing('partner')->partner->isActive(), 404);

        $user = $request->user();
        $user->fill(['name' => $request->input('name'), 'phone' => $request->input('phone')]);

        $oldFiles = [];
        $uploadedKyc = false;
        if ($user->needsKycUpload() && $request->hasFile('ktp') && $request->hasFile('selfie')) {
            if ($user->isKycRejected()) {
                $oldFiles = array_filter([$user->ktp_path, $user->selfie_path]);
            }
            $user->forceFill([
                'ktp_path' => $request->file('ktp')->store("kyc/{$user->id}", 'local'),
                'selfie_path' => $request->file('selfie')->store("kyc/{$user->id}", 'local'),
                'kyc_status' => 'pending',
                'kyc_rejection_reason' => null,
                'kyc_reviewed_at' => null,
            ]);
            $uploadedKyc = true;
        }
        $user->save();

        if ($uploadedKyc) {
            AdminNotifier::send(new KtpMenunggu($user));
        }

        // Foto KTP/selfie yang ditolak tidak perlu disimpan lagi setelah yang baru tersimpan.
        $obsolete = array_diff($oldFiles, [$user->ktp_path, $user->selfie_path]);
        if ($obsolete !== []) {
            Storage::disk('local')->delete(array_values($obsolete));
        }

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
