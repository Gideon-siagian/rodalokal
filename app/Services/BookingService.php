<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BookingNotAllowed;
use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\KendaraanDikembalikan;
use App\Notifications\PesananBaru;
use App\Notifications\PesananDibatalkanPelanggan;
use App\Notifications\PesananDiterima;
use App\Notifications\PesananDitutup;
use App\Notifications\SewaSelesai;
use DateTimeInterface;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(private PricingService $pricing) {}

    /**
     * @param  array{start_date:string,end_date:string,deliver:bool,delivery_address:?string,note:?string,payment_method:string,gps_consent:bool}  $data
     */
    public function create(User $user, Vehicle $vehicle, array $data): Booking
    {
        if (! $vehicle->partner->isActive()) {
            throw new BookingNotAllowed('Rental ini sedang tidak menerima pesanan.');
        }
        if (! $vehicle->is_available) {
            throw new BookingNotAllowed('Kendaraan ini sedang tidak tersedia.');
        }
        if ($user->needsKycUpload()) {
            throw new BookingNotAllowed('Verifikasi identitas (foto KTP dan selfie) dulu sebelum memesan.');
        }
        if (empty($data['gps_consent'])) {
            throw new BookingNotAllowed('Setujui pelacakan GPS selama masa sewa untuk melanjutkan.');
        }

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();
        $deliver = (bool) ($data['deliver'] ?? false) && $vehicle->delivery_fee !== null;

        try {
            $booking = Cache::lock("pesan-kendaraan:{$vehicle->id}", 10)->block(
                (int) config('rodalokal.booking_lock_wait_seconds'),
                fn () => DB::transaction(function () use ($user, $vehicle, $data, $start, $end, $deliver) {
                    // Di MySQL mengunci baris kendaraan; di SQLite diabaikan (penulisan sudah berurutan).
                    Vehicle::whereKey($vehicle->id)->lockForUpdate()->first();

                    if ($vehicle->isBookedBetween($start, $end)) {
                        throw new BookingNotAllowed('Kendaraan sudah dipesan di tanggal itu. Pilih tanggal lain.');
                    }

                    $quote = $this->pricing->quote($vehicle, $start, $end, $deliver);

                    return Booking::create([
                        'code' => Booking::newCode(),
                        'user_id' => $user->id,
                        'vehicle_id' => $vehicle->id,
                        'partner_id' => $vehicle->partner_id,
                        'start_date' => $start,
                        'end_date' => $end,
                        'deliver' => $deliver,
                        'delivery_address' => $deliver ? ($data['delivery_address'] ?? null) : null,
                        'note' => $data['note'] ?? null,
                        ...$quote->toBookingAttributes(),
                        'status' => BookingStatus::MenungguKonfirmasi,
                        'payment_method' => $data['payment_method'],
                        'paid_at' => now(),
                        // KTP masih diperiksa: batas jawab baru dimulai saat admin menyetujui KTP.
                        'confirm_deadline' => $user->isKycVerified() ? now()->addMinutes((int) config('rodalokal.confirm_minutes')) : null,
                        'gps_consent_at' => now(),
                    ]);
                })
            );
        } catch (LockTimeoutException) {
            throw new BookingNotAllowed('Kendaraan ini sedang dipesan orang lain. Coba lagi sebentar.');
        }

        // Pesanan tertahan KTP baru diberitahukan ke rental saat KTP disetujui (lihat KycReview::approve).
        if ($user->isKycVerified()) {
            $booking->partner->notify(new PesananBaru($booking));
        }

        return $booking;
    }

    public function accept(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::MenungguKonfirmasi]);
        if (! $booking->partner->isActive()) {
            throw new InvalidBookingTransition('Rentalmu belum aktif. Pesanan bisa diterima setelah diverifikasi admin.');
        }
        if (! $booking->user->isKycVerified()) {
            throw new InvalidBookingTransition('KTP penyewa masih diperiksa admin. Pesanan bisa diterima setelah KTP disetujui.');
        }
        if ($booking->confirm_deadline?->isPast()) {
            throw new InvalidBookingTransition('Batas waktu konfirmasi sudah lewat. Pesanan akan kedaluwarsa otomatis.');
        }
        $booking->update(['status' => BookingStatus::Dikonfirmasi, 'confirmed_at' => now()]);
        $booking->user->notify(new PesananDiterima($booking));
    }

    public function reject(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::MenungguKonfirmasi]);
        $this->closeWithRefund($booking, BookingStatus::Ditolak, 100);
        $booking->user->notify(new PesananDitutup($booking));
    }

    public function expire(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::MenungguKonfirmasi]);
        $this->closeWithRefund($booking, BookingStatus::Kedaluwarsa, 100);
        $booking->user->notify(new PesananDitutup($booking));
    }

    public function cancelByCustomer(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::MenungguKonfirmasi, BookingStatus::Dikonfirmasi]);
        $percent = $booking->status === BookingStatus::MenungguKonfirmasi ? 100 : $this->refundPercent($booking, now());
        $this->closeWithRefund($booking, BookingStatus::Dibatalkan, $percent);
        $booking->partner->notify(new PesananDibatalkanPelanggan($booking));
    }

    /** Dipakai KycReview saat admin menolak KTP penyewa. */
    public function cancelForRejectedKyc(Booking $booking, string $reason): void
    {
        $this->guard($booking, [BookingStatus::MenungguKonfirmasi]);
        $this->closeWithRefund($booking, BookingStatus::Dibatalkan, 100, 'Verifikasi KTP ditolak: '.$reason);
    }

    public function handOver(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::Dikonfirmasi]);

        if ($booking->start_date->isAfter(today())) {
            throw new InvalidBookingTransition('Belum waktunya serah terima. Kendaraan bisa diserahkan mulai '.$booking->start_date->translatedFormat('j M Y').'.');
        }

        $booking->update(['status' => BookingStatus::Berjalan, 'handed_over_at' => now()]);
    }

    /** Pelanggan menandai kendaraan sudah dikembalikan. Dana tetap ditahan sampai mitra mengonfirmasi. */
    public function requestReturn(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::Berjalan]);
        $booking->update(['status' => BookingStatus::MenungguKonfirmasiKembali, 'return_requested_at' => now()]);
        $booking->partner->notify(new KendaraanDikembalikan($booking));
    }

    /** @param  'mitra'|'otomatis'  $by */
    public function confirmReturn(Booking $booking, string $by, bool $notify = true): void
    {
        if (! in_array($by, ['mitra', 'otomatis'], true)) {
            throw new \InvalidArgumentException("Nilai return_confirmed_by tidak dikenal: {$by}");
        }

        DB::transaction(function () use ($booking, $by) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $this->guard($locked, BookingStatus::inRental());
            $locked->update([
                'status' => BookingStatus::Selesai,
                'returned_at' => now(),
                'payout_status' => 'released',
                'return_confirmed_by' => $by,
                'deposit_deduction' => 0,
                'deposit_settled_at' => now(),
            ]);
            $locked->alerts()->open()->update(['status' => 'resolved', 'resolved_at' => now()]);
        });

        $booking->refresh();

        if ($notify) {
            $booking->user->notify(new SewaSelesai($booking));
        }
    }

    public function autoConfirmReturns(): int
    {
        $confirmed = 0;

        Booking::where('status', BookingStatus::MenungguKonfirmasiKembali)
            ->where('return_requested_at', '<=', now()->subHours((int) config('rodalokal.return_auto_confirm_hours')))
            ->get()
            ->each(function (Booking $b) use (&$confirmed) {
                $b->refresh();
                if ($b->status !== BookingStatus::MenungguKonfirmasiKembali) {
                    return;
                }

                try {
                    $this->confirmReturn($b, 'otomatis');
                    $confirmed++;
                } catch (InvalidBookingTransition) {
                    // dikonfirmasi mitra bersamaan; lewati
                }
            });

        return $confirmed;
    }

    public function rate(Booking $booking, int $rating, ?string $review): void
    {
        $this->guard($booking, [BookingStatus::Selesai]);
        if ($booking->rating !== null) {
            throw new InvalidBookingTransition('Pesanan ini sudah diberi nilai.');
        }
        $booking->update(['rating' => $rating, 'review' => $review]);
    }

    /** 100% bila > 48 jam sebelum ambil (09.00), 50% bila > 24 jam, selain itu 0%. */
    public function refundPercent(Booking $booking, DateTimeInterface $now): int
    {
        $pickup = $booking->start_date->copy()->setTime(9, 0);
        $hours = Carbon::instance($now)->diffInHours($pickup, false);

        return $hours > 48 ? 100 : ($hours > 24 ? 50 : 0);
    }

    public function expireOverdue(): int
    {
        $expired = 0;

        Booking::where('status', BookingStatus::MenungguKonfirmasi)
            ->where('confirm_deadline', '<', now())
            ->get()
            ->each(function (Booking $b) use (&$expired) {
                $b->refresh();
                if ($b->status !== BookingStatus::MenungguKonfirmasi) {
                    return;
                }

                try {
                    $this->expire($b);
                    $expired++;
                } catch (InvalidBookingTransition) {
                    // diterima/dibatalkan bersamaan; lewati
                }
            });

        return $expired;
    }

    /** Tutup pesanan tertahan KTP yang terlalu lama (lewat batas jam, atau tanggal ambil sudah tiba). */
    public function expireStaleKycHolds(): int
    {
        $expired = 0;

        Booking::where('status', BookingStatus::MenungguKonfirmasi)
            ->whereNull('confirm_deadline')
            ->whereHas('user', fn ($q) => $q->where('kyc_status', 'pending'))
            ->where(fn ($q) => $q
                ->where('created_at', '<=', now()->subHours((int) config('rodalokal.kyc_hold_hours')))
                ->orWhereDate('start_date', '<=', today()->toDateString()))
            ->get()
            ->each(function (Booking $b) use (&$expired) {
                $b->refresh();
                if (! $b->isAwaitingKyc()) {
                    return;
                }

                $this->closeWithRefund($b, BookingStatus::Kedaluwarsa, 100, 'Verifikasi KTP belum selesai sebelum batas waktu');
                $b->user->notify(new PesananDitutup($b));
                $expired++;
            });

        return $expired;
    }

    /** @param  BookingStatus[]  $allowed */
    private function guard(Booking $booking, array $allowed): void
    {
        if (! in_array($booking->status, $allowed, true)) {
            throw new InvalidBookingTransition("Pesanan berstatus \"{$booking->status->label()}\" tidak bisa diubah dengan cara ini.");
        }
    }

    private function closeWithRefund(Booking $booking, BookingStatus $status, int $percent, ?string $reason = null): void
    {
        $booking->update([
            'status' => $status,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
            'refund_percent' => $percent,
            'refund_amount' => (int) round($booking->total * $percent / 100),
        ]);
    }
}
