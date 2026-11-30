<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransition;
use App\Exceptions\InvalidReviewAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\KycReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KycController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'menunggu';

        $users = $tab === 'menunggu'
            ? User::where('kyc_status', 'pending')
                ->withCount(['bookings as held_count' => fn ($q) => $q->where('status', BookingStatus::MenungguKonfirmasi)])
                ->oldest('updated_at')->get()
            : User::whereIn('kyc_status', ['verified', 'rejected'])->whereNotNull('ktp_path')
                ->latest('kyc_reviewed_at')->paginate(20)->withQueryString();

        return view('admin.kyc.index', ['tab' => $tab, 'users' => $users]);
    }

    public function show(User $user): View
    {
        abort_if($user->ktp_path === null, 404);

        return view('admin.kyc.show', [
            'user' => $user,
            'held' => $user->bookings()->where('status', BookingStatus::MenungguKonfirmasi)->with('vehicle.partner')->get(),
        ]);
    }

    public function update(Request $request, User $user, string $aksi, KycReview $review): RedirectResponse
    {
        $reason = $aksi === 'tolak'
            ? $request->validate(
                ['reason' => ['required', 'string', 'min:5', 'max:250']],
                ['reason.required' => 'Tulis alasan penolakan.', 'reason.min' => 'Alasan minimal 5 karakter.']
            )['reason']
            : null;

        try {
            if ($aksi === 'setujui') {
                $review->approve($user);
                $message = "KTP {$user->name} disetujui.";
            } else {
                $cancelled = $review->reject($user, $reason);
                $message = "KTP {$user->name} ditolak.".($cancelled ? " {$cancelled} pesanan menunggu dibatalkan dengan uang kembali 100%." : '');
            }
        } catch (InvalidReviewAction|InvalidBookingTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.kyc.index')->with('success', $message);
    }
}
