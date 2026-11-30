<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DamageClaimStatus;
use App\Exceptions\InvalidBookingTransition;
use App\Exceptions\InvalidClaimAction;
use App\Http\Controllers\Controller;
use App\Models\DamageClaim;
use App\Services\DamageClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClaimController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'menunggu';
        $query = DamageClaim::with(['booking.vehicle', 'booking.partner', 'booking.user']);

        $claims = $tab === 'menunggu'
            ? $query->where('status', DamageClaimStatus::Dibantah)->oldest('responded_at')->get()
            : $query->where('status', DamageClaimStatus::Diputuskan)->latest('decided_at')->paginate(20)->withQueryString();

        return view('admin.claims.index', ['tab' => $tab, 'claims' => $claims]);
    }

    public function show(DamageClaim $claim): View
    {
        return view('admin.claims.show', ['claim' => $claim->load(['booking.vehicle', 'booking.partner', 'booking.user'])]);
    }

    public function decide(Request $request, DamageClaim $claim, DamageClaimService $claims): RedirectResponse
    {
        if ($request->boolean('tolak')) {
            $request->merge(['approved_amount' => 0]);
        }

        $data = $request->validate([
            'approved_amount' => ['required', 'integer', 'min:0', 'max:'.$claim->amount],
            'note' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'approved_amount.max' => 'Potongan tidak boleh melebihi nilai klaim.',
            'note.required' => 'Tulis catatan keputusan.',
            'note.min' => 'Catatan minimal 10 karakter.',
        ]);

        try {
            $claims->decide($claim, (int) $data['approved_amount'], $data['note']);
        } catch (InvalidClaimAction|InvalidBookingTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.claims.index')
            ->with('success', "Klaim {$claim->booking->code} diputuskan: potongan ".rupiah((int) $data['approved_amount']).'.');
    }
}
