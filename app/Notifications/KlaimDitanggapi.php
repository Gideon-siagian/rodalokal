<?php

namespace App\Notifications;

use App\Models\DamageClaim;

/** Ke mitra: pelanggan menerima atau membantah klaim. Status dibekukan saat dikirim karena antrean memuat ulang model. */
class KlaimDitanggapi extends RodalokalNotification
{
    public function __construct(public DamageClaim $claim, public bool $disputed, public ?string $note = null) {}

    protected function subject(): string
    {
        return "Klaim {$this->claim->booking->code} ".($this->disputed ? 'dibantah penyewa' : 'diterima penyewa');
    }

    protected function body(): string
    {
        $c = $this->claim;

        return $this->disputed
            ? "{$c->booking->user->name} membantah klaim ".rupiah($c->amount).': '.rtrim((string) $this->note, '.').'. Admin Rodalokal akan memeriksa dan memutuskan.'
            : "{$c->booking->user->name} menerima potongan deposit ".rupiah($c->amount).'. Potongan itu masuk ke pendapatanmu, dicairkan 1×24 jam.';
    }

    protected function url(): string
    {
        return route('mitra.claims.index');
    }
}
