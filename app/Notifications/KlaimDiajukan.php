<?php

namespace App\Notifications;

use App\Models\DamageClaim;

class KlaimDiajukan extends RodalokalNotification
{
    public function __construct(public DamageClaim $claim) {}

    protected function subject(): string
    {
        return "Klaim kerusakan untuk pesanan {$this->claim->booking->code}";
    }

    protected function body(): string
    {
        $c = $this->claim;

        return "{$c->booking->partner->name} mengajukan potongan deposit ".rupiah($c->amount).': '.rtrim($c->description, '.').'. Tanggapi sebelum '.$c->responseDeadline()->translatedFormat('j M H.i').'; bila tidak, potongan dianggap diterima.';
    }

    protected function url(): string
    {
        return route('bookings.show', $this->claim->booking);
    }

    protected function actionText(): string
    {
        return 'Tanggapi klaim';
    }
}
