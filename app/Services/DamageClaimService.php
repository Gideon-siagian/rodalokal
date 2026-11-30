<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\DamageClaimStatus;
use App\Exceptions\InvalidClaimAction;
use App\Models\Booking;
use App\Models\DamageClaim;
use Illuminate\Support\Facades\DB;

class DamageClaimService
{
    public function __construct(private BookingService $bookings) {}

    /** @param string[] $photos path foto di disk "local" */
    public function fileClaim(Booking $booking, int $amount, string $description, array $photos): DamageClaim
    {
        if (! in_array($booking->status, BookingStatus::inRental(), true)) {
            throw new InvalidClaimAction('Klaim hanya bisa diajukan saat mengonfirmasi pengembalian kendaraan.');
        }
        if ($booking->deposit <= 0) {
            throw new InvalidClaimAction('Pesanan ini tanpa deposit, jadi kerusakan tidak bisa diklaim lewat aplikasi. Hubungi admin Rodalokal.');
        }
        if ($amount < 1000 || $amount > $booking->deposit) {
            throw new InvalidClaimAction('Nilai klaim harus antara Rp1.000 dan deposit '.rupiah($booking->deposit).'.');
        }
        if ($booking->claim()->exists()) {
            throw new InvalidClaimAction('Pesanan ini sudah punya klaim kerusakan.');
        }

        return DB::transaction(function () use ($booking, $amount, $description, $photos) {
            $this->bookings->confirmReturn($booking, 'mitra');
            $booking->update(['deposit_deduction' => 0, 'deposit_settled_at' => null]);

            return $booking->claim()->create([
                'amount' => $amount,
                'description' => $description,
                'photos' => array_values($photos),
                'status' => DamageClaimStatus::Diajukan,
            ]);
        });
    }

    public function accept(DamageClaim $claim): void
    {
        $this->ensure($claim, DamageClaimStatus::Diajukan);
        $this->approve($claim, DamageClaimStatus::DiterimaPelanggan);
    }

    public function dispute(DamageClaim $claim, string $note): void
    {
        $this->ensure($claim, DamageClaimStatus::Diajukan);
        $claim->update(['status' => DamageClaimStatus::Dibantah, 'customer_note' => $note, 'responded_at' => now()]);
    }

    public function decide(DamageClaim $claim, int $approvedAmount, string $note): void
    {
        $this->ensure($claim, DamageClaimStatus::Dibantah);
        if ($approvedAmount < 0 || $approvedAmount > $claim->amount) {
            throw new InvalidClaimAction('Potongan harus antara Rp0 dan nilai klaim '.rupiah($claim->amount).'.');
        }

        DB::transaction(function () use ($claim, $approvedAmount, $note) {
            $claim->update([
                'status' => DamageClaimStatus::Diputuskan,
                'approved_amount' => $approvedAmount,
                'admin_note' => $note,
                'decided_at' => now(),
            ]);
            $this->settle($claim);
        });
    }

    public function autoAcceptExpired(): int
    {
        $accepted = 0;

        DamageClaim::where('status', DamageClaimStatus::Diajukan)
            ->where('created_at', '<=', now()->subHours((int) config('rodalokal.claim_response_hours')))
            ->get()
            ->each(function (DamageClaim $claim) use (&$accepted) {
                $claim->refresh();
                if ($claim->status !== DamageClaimStatus::Diajukan) {
                    return;
                }

                $this->approve($claim, DamageClaimStatus::DiterimaOtomatis);
                $accepted++;
            });

        return $accepted;
    }

    private function approve(DamageClaim $claim, DamageClaimStatus $status): void
    {
        DB::transaction(function () use ($claim, $status) {
            $claim->update(['status' => $status, 'approved_amount' => $claim->amount, 'responded_at' => now()]);
            $this->settle($claim);
        });
    }

    private function settle(DamageClaim $claim): void
    {
        $claim->booking->update(['deposit_deduction' => $claim->approved_amount, 'deposit_settled_at' => now()]);
    }

    private function ensure(DamageClaim $claim, DamageClaimStatus $expected): void
    {
        if ($claim->status !== $expected) {
            throw new InvalidClaimAction("Klaim berstatus \"{$claim->status->label()}\" tidak bisa diubah dengan cara ini.");
        }
    }
}
