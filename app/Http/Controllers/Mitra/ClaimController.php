<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransition;
use App\Exceptions\InvalidClaimAction;
use App\Http\Requests\Mitra\FileClaimRequest;
use App\Models\Booking;
use App\Services\DamageClaimService;
use App\Services\PhotoProcessor;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClaimController extends MitraController
{
    public function index(\App\Services\PartnerClaims $claims): View
    {
        return view('mitra.claims.index', ['claims' => $claims->forPartner($this->partner())]);
    }

    public function create(Booking $booking): View|RedirectResponse
    {
        $this->ensureOwns($booking->partner_id);

        if (! in_array($booking->status, BookingStatus::inRental(), true) || $booking->deposit <= 0 || $booking->claim()->exists()) {
            return redirect()->route('mitra.dashboard')->with('error', 'Klaim kerusakan tidak bisa diajukan untuk pesanan ini.');
        }

        return view('mitra.claims.create', ['booking' => $booking->load(['vehicle', 'user'])]);
    }

    public function store(FileClaimRequest $request, Booking $booking, DamageClaimService $claims, PhotoProcessor $processor): RedirectResponse
    {
        $this->ensureOwns($booking->partner_id);

        $paths = [];

        try {
            foreach ($request->file('photos') as $file) {
                $bytes = $processor->toJpeg($file);
                if ($bytes === null) {
                    continue;
                }
                $path = "claims/{$booking->id}/".Str::random(40).'.jpg';
                Storage::disk('local')->put($path, $bytes);
                $paths[] = $path;
            }

            if ($paths === []) {
                return back()->withInput()->with('error', 'Foto bukti tidak bisa dibaca. Coba foto lain.');
            }

            $claims->fileClaim($booking, (int) $request->input('amount'), $request->input('description'), $paths);
        } catch (UniqueConstraintViolationException) {
            Storage::disk('local')->delete($paths);

            return back()->withInput()->with('error', 'Pesanan ini sudah punya klaim kerusakan.');
        } catch (InvalidClaimAction|InvalidBookingTransition $e) {
            Storage::disk('local')->delete($paths);

            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($paths);

            throw $e;
        }

        return redirect()->route('mitra.claims.index')->with('success', 'Pengembalian dikonfirmasi dan klaim kerusakan dikirim. Dana sewa dicairkan; deposit ditahan sampai pelanggan menanggapi (paling lama '.(int) config('rodalokal.claim_response_hours').' jam).');
    }
}
