<?php

namespace App\Notifications;

use App\Models\DamageClaim;

/** Ke admin: klaim dibantah, perlu keputusan. */
class KlaimDibantah extends RodalokalNotification
{
    public function __construct(public DamageClaim $claim) {}

    protected function subject(): string
    {
        return "Klaim {$this->claim->booking->code} dibantah";
    }

    protected function body(): string
    {
        $c = $this->claim;

        return "{$c->booking->user->name} membantah klaim ".rupiah($c->amount)." dari {$c->booking->partner->name}. Periksa foto bukti dan putuskan potongan deposit.";
    }

    protected function url(): string
    {
        return route('admin.claims.show', $this->claim);
    }

    protected function actionText(): string
    {
        return 'Putuskan klaim';
    }
}
