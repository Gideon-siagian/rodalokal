<?php

namespace App\Notifications;

use App\Models\DamageClaim;

class KlaimSelesaiMitra extends RodalokalNotification
{
    public function __construct(public DamageClaim $claim) {}

    protected function subject(): string
    {
        return "Klaim {$this->claim->booking->code} selesai";
    }

    protected function body(): string
    {
        $c = $this->claim;
        $note = $c->admin_note ? ' Catatan admin: '.rtrim($c->admin_note, '.').'.' : '';

        return 'Potongan deposit '.rupiah((int) $c->approved_amount).' masuk ke pendapatanmu, dicairkan 1×24 jam.'.$note;
    }

    protected function url(): string
    {
        return route('mitra.claims.index');
    }
}
