<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PartnerStatus;
use App\Exceptions\InvalidReviewAction;
use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Services\PartnerReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PartnerController extends Controller
{
    private const MESSAGES = [
        'setujui' => 'disetujui dan kini tampil di pencarian.',
        'tolak' => 'ditolak.',
        'tangguhkan' => 'ditangguhkan dan tidak bisa masuk panel mitra.',
        'aktifkan' => 'diaktifkan kembali.',
    ];

    public function index(Request $request): View
    {
        $status = PartnerStatus::tryFrom((string) $request->query('status')) ?? PartnerStatus::Pending;

        return view('admin.partners.index', [
            'status' => $status,
            'counts' => DB::table('partners')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'partners' => Partner::where('status', $status)->with('city')->withCount('vehicles')->oldest()->get(),
        ]);
    }

    public function show(Partner $partner): View
    {
        $partner->load(['city', 'vehicles' => fn ($q) => $q->orderBy('id')]);

        return view('admin.partners.show', ['partner' => $partner, 'actions' => self::actionsFor($partner->status)]);
    }

    public function update(Request $request, Partner $partner, string $aksi, PartnerReview $review): RedirectResponse
    {
        $reason = in_array($aksi, ['tolak', 'tangguhkan'], true)
            ? $request->validate(
                ['reason' => ['required', 'string', 'min:5', 'max:300']],
                ['reason.required' => 'Tulis alasannya.', 'reason.min' => 'Alasan minimal 5 karakter.']
            )['reason']
            : null;

        try {
            match ($aksi) {
                'setujui' => $review->approve($partner),
                'tolak' => $review->reject($partner, $reason),
                'tangguhkan' => $review->suspend($partner, $reason),
                'aktifkan' => $review->reactivate($partner),
            };
        } catch (InvalidReviewAction $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.partners.show', $partner)->with('success', "{$partner->name} ".self::MESSAGES[$aksi]);
    }

    /** @return string[] */
    private static function actionsFor(PartnerStatus $status): array
    {
        return match ($status) {
            PartnerStatus::Pending => ['setujui', 'tolak'],
            PartnerStatus::Active => ['tangguhkan'],
            PartnerStatus::Suspended => ['aktifkan'],
            PartnerStatus::Rejected => ['setujui'],
        };
    }
}
