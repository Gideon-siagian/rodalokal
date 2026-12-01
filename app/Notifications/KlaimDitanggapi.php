<?php

namespace App\Notifications;

use App\Enums\DamageClaimStatus;
use App\Models\DamageClaim;

/** Ke mitra: pelanggan menerima atau membantah klaim. */
class KlaimDitanggapi extends RodalokalNotification
{
    public function __construct(public DamageClaim $claim) {}

    private function disputed(): bool
    {
        return $this->claim->status === DamageClaimStatus::Dibantah;
    }

    protected function subject(): string
    {
        return "Klaim {$this->claim->booking->code} ".($this->disputed() ? 'dibantah penyewa' : 'diterima penyewa');
    }

    protected function body(): string
    {
        $c = $this->claim;

        return $this->disputed()
            ? "{$c->booking->user->name} membantah klaim ".rupiah($c->amount).': '.rtrim((string) $c->customer_note, '.').'. Admin Rodalokal akan memeriksa dan memutuskan.'
            : "{$c->booking->user->name} menerima potongan deposit ".rupiah($c->amount).'.';
    }

    protected function url(): string
    {
        return route('mitra.dashboard');
    }
}
