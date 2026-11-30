<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidClaimAction;
use App\Models\Booking;
use App\Services\DamageClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClaimController extends Controller
{
    public function update(Request $request, Booking $booking, string $aksi, DamageClaimService $claims): RedirectResponse
    {
        abort_unless((int) $request->user()->id === (int) $booking->user_id, 403);
        $claim = $booking->claim;
        abort_if($claim === null, 404);

        try {
            if ($aksi === 'terima') {
                $claims->accept($claim);
                $refund = $booking->fresh()->depositRefund();
                $message = $refund > 0
                    ? 'Potongan diterima. Sisa deposit '.rupiah($refund).' dikembalikan ke metode pembayaranmu dalam 1×24 jam.'
                    : 'Potongan diterima. Seluruh deposit dipakai untuk klaim kerusakan.';
            } else {
                $note = $request->validate(
                    ['note' => ['required', 'string', 'min:10', 'max:500']],
                    ['note.required' => 'Tulis alasan bantahanmu.', 'note.min' => 'Alasan minimal 10 karakter.']
                )['note'];
                $claims->dispute($claim, $note);
                $message = 'Bantahan dikirim. Admin Rodalokal akan memeriksa dan memutuskan.';
            }
        } catch (InvalidClaimAction $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('bookings.show', $booking)->with('success', $message);
    }
}
