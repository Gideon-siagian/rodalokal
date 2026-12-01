<?php

namespace App\Notifications;

use App\Models\Partner;

class MitraBaru extends RodalokalNotification
{
    public function __construct(public Partner $partner) {}

    protected function subject(): string
    {
        return "Rental baru mendaftar: {$this->partner->name}";
    }

    protected function body(): string
    {
        return "{$this->partner->name} ({$this->partner->area}) mendaftar sebagai mitra dan menunggu verifikasi.";
    }

    protected function url(): string
    {
        return route('admin.partners.show', $this->partner);
    }

    protected function actionText(): string
    {
        return 'Periksa mitra';
    }
}
