<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidReviewAction;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\KtpDisetujui;
use App\Notifications\KtpDitolak;
use App\Notifications\PesananBaru;
use Illuminate\Support\Facades\DB;

class KycReview
{
    public function __construct(private BookingService $bookings) {}

    public function approve(User $user): void
    {
        $this->ensurePending($user);

        $held = collect();

        DB::transaction(function () use ($user, &$held) {
            // Pesanan yang tertahan KTP: rental baru diberi tahu setelah KTP disetujui.
            $held = $user->bookings()->where('status', BookingStatus::MenungguKonfirmasi)->whereNull('confirm_deadline')->get();

            $user->forceFill([
                'kyc_status' => 'verified',
                'kyc_verified_at' => now(),
                'kyc_reviewed_at' => now(),
                'kyc_rejection_reason' => null,
            ])->save();

            // Batas jawab rental untuk pesanan yang tertahan KTP dimulai sekarang.
            $user->bookings()
                ->where('status', BookingStatus::MenungguKonfirmasi)
                ->whereNull('confirm_deadline')
                ->update(['confirm_deadline' => now()->addMinutes((int) config('rodalokal.confirm_minutes'))]);
        });

        $user->notify(new KtpDisetujui);

        foreach ($held as $booking) {
            $booking->refresh();
            $booking->partner->notify(new PesananBaru($booking));
        }
    }

    /** @return int jumlah pesanan menunggu yang dibatalkan */
    public function reject(User $user, string $reason): int
    {
        $this->ensurePending($user);

        $cancelled = DB::transaction(function () use ($user, $reason) {
            $user->forceFill([
                'kyc_status' => 'rejected',
                'kyc_rejection_reason' => $reason,
                'kyc_reviewed_at' => now(),
            ])->save();

            $waiting = $user->bookings()->where('status', BookingStatus::MenungguKonfirmasi)->get();
            $waiting->each(fn (Booking $booking) => $this->bookings->cancelForRejectedKyc($booking, $reason));

            return $waiting->count();
        });

        $user->notify(new KtpDitolak($reason, $cancelled));

        return $cancelled;
    }

    private function ensurePending(User $user): void
    {
        if (! $user->isKycPending()) {
            throw new InvalidReviewAction('KTP ini tidak sedang menunggu pemeriksaan.');
        }
    }
}
