<?php

namespace App\Notifications;

use App\Models\DamageClaim;

class KlaimSelesaiPelanggan extends RodalokalNotification
{
    public function __construct(public DamageClaim $claim) {}

    protected function subject(): string
    {
        return "Klaim kerusakan {$this->claim->booking->code} selesai";
    }

    protected function body(): string
    {
        $c = $this->claim;
        $refund = $c->booking->depositRefund();
        $rest = $refund > 0 ? ' Sisa deposit '.rupiah($refund).' dikembalikan dalam 1×24 jam.' : ' Seluruh deposit dipakai untuk klaim kerusakan.';
        $note = $c->admin_note ? ' Catatan admin: '.rtrim($c->admin_note, '.').'.' : '';

        return 'Potongan deposit '.rupiah((int) $c->approved_amount).'.'.$rest.$note;
    }

    protected function url(): string
    {
        return route('bookings.show', $this->claim->booking);
    }
}
