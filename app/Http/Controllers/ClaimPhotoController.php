<?php

namespace App\Http\Controllers;

use App\Models\DamageClaim;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClaimPhotoController extends Controller
{
    public function __invoke(DamageClaim $claim, int $index): StreamedResponse
    {
        $booking = $claim->booking;
        $user = Auth::guard('web')->user();
        $partner = Auth::guard('partner')->user();

        $allowed = ($user && ((int) $user->id === (int) $booking->user_id || $user->is_admin))
            || ($partner && (int) $partner->id === (int) $booking->partner_id);
        abort_unless($allowed, 403);

        $path = $claim->photos[$index] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
