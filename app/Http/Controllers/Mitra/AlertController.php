<?php

namespace App\Http\Controllers\Mitra;

use App\Models\TrackingAlert;
use App\Services\TrackingService;
use DomainException;
use Illuminate\Http\RedirectResponse;

class AlertController extends MitraController
{
    private const MESSAGES = [
        'hubungi' => 'Nomor penyewa ditampilkan di peringatan.',
        'kunci' => 'Perintah kunci mesin dikirim. Mesin mati saat kendaraan berhenti.',
        'aman' => 'Peringatan ditandai aman.',
    ];

    public function update(TrackingAlert $alert, string $aksi, TrackingService $tracking): RedirectResponse
    {
        $this->ensureOwns($alert->vehicle->partner_id);
        abort_unless($alert->status === 'open', 404);

        try {
            match ($aksi) {
                'hubungi' => $tracking->revealContact($alert),
                'kunci' => $tracking->requestImmobilize($alert),
                'aman' => $tracking->resolve($alert),
            };
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mitra.tracking.index')->with('success', self::MESSAGES[$aksi]);
    }
}
