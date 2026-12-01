<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\DamageClaimStatus;
use App\Exceptions\InvalidClaimAction;
use App\Models\Booking;
use App\Models\DamageClaim;
use App\Notifications\KlaimDiajukan;
use App\Notifications\KlaimDibantah;
use App\Notifications\KlaimDitanggapi;
use App\Notifications\KlaimSelesaiMitra;
use App\Notifications\KlaimSelesaiPelanggan;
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

        $created = DB::transaction(function () use ($booking, $amount, $description, $photos) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, BookingStatus::inRental(), true)) {
                throw new InvalidClaimAction('Klaim hanya bisa diajukan saat mengonfirmasi pengembalian kendaraan.');
            }
            if ($locked->claim()->exists()) {
                throw new InvalidClaimAction('Pesanan ini sudah punya klaim kerusakan.');
            }

            $this->bookings->confirmReturn($locked, 'mitra', notify: false);
            $locked->update(['deposit_deduction' => 0, 'deposit_settled_at' => null]);

            return $locked->claim()->create([
                'amount' => $amount,
                'description' => $description,
                'photos' => array_values($photos),
                'status' => DamageClaimStatus::Diajukan,
            ]);
        });

        $booking->refresh();

        $created->load('booking');
        $created->booking->user->notify(new KlaimDiajukan($created));

        return $created;
    }

    public function accept(DamageClaim $claim): void
    {
        DB::transaction(function () use ($claim) {
            $locked = $this->lock($claim);
            $this->ensure($locked, DamageClaimStatus::Diajukan);
            $this->approve($locked, DamageClaimStatus::DiterimaPelanggan);
        });
        $claim->refresh()->load('booking');

        $claim->booking->partner->notify(new KlaimDitanggapi($claim));
        $claim->booking->partner->notify(new KlaimSelesaiMitra($claim));
    }

    public function dispute(DamageClaim $claim, string $note): void
    {
        DB::transaction(function () use ($claim, $note) {
            $locked = $this->lock($claim);
            $this->ensure($locked, DamageClaimStatus::Diajukan);
            if (now()->greaterThan($locked->responseDeadline())) {
                throw new InvalidClaimAction('Batas waktu menanggapi klaim sudah lewat.');
            }
            $locked->update(['status' => DamageClaimStatus::Dibantah, 'customer_note' => $note, 'responded_at' => now()]);
        });
        $claim->refresh()->load('booking');

        $claim->booking->partner->notify(new KlaimDitanggapi($claim));
        AdminNotifier::send(new KlaimDibantah($claim));
    }

    public function decide(DamageClaim $claim, int $approvedAmount, string $note): void
    {
        DB::transaction(function () use ($claim, $approvedAmount, $note) {
            $locked = $this->lock($claim);
            $this->ensure($locked, DamageClaimStatus::Dibantah);
            if ($approvedAmount < 0 || $approvedAmount > $locked->amount) {
                throw new InvalidClaimAction('Potongan harus antara Rp0 dan nilai klaim '.rupiah($locked->amount).'.');
            }

            $locked->update([
                'status' => DamageClaimStatus::Diputuskan,
                'approved_amount' => $approvedAmount,
                'admin_note' => $note,
                'decided_at' => now(),
            ]);
            $this->settle($locked);
        });
        $claim->refresh()->load('booking');

        $claim->booking->user->notify(new KlaimSelesaiPelanggan($claim));
        $claim->booking->partner->notify(new KlaimSelesaiMitra($claim));
    }

    public function autoAcceptExpired(): int
    {
        $accepted = 0;

        DamageClaim::where('status', DamageClaimStatus::Diajukan)
            ->where('created_at', '<=', now()->subHours((int) config('rodalokal.claim_response_hours')))
            ->get()
            ->each(function (DamageClaim $claim) use (&$accepted) {
                $done = DB::transaction(function () use ($claim) {
                    $locked = $this->lock($claim);
                    if ($locked->status !== DamageClaimStatus::Diajukan) {
                        return false;
                    }

                    $this->approve($locked, DamageClaimStatus::DiterimaOtomatis);

                    return true;
                });
                if ($done) {
                    $accepted++;
                    $claim->refresh()->load('booking');
                    $claim->booking->user->notify(new KlaimSelesaiPelanggan($claim));
                    $claim->booking->partner->notify(new KlaimSelesaiMitra($claim));
                }
            });

        return $accepted;
    }

    private function lock(DamageClaim $claim): DamageClaim
    {
        return DamageClaim::whereKey($claim->id)->lockForUpdate()->firstOrFail();
    }

    private function approve(DamageClaim $claim, DamageClaimStatus $status): void
    {
        $claim->update(['status' => $status, 'approved_amount' => $claim->amount, 'responded_at' => now()]);
        $this->settle($claim);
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
