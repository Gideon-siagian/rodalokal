<?php

namespace App\Notifications;

use App\Enums\AlertType;
use App\Models\TrackingAlert;

class PeringatanLacak extends RodalokalNotification
{
    public function __construct(public TrackingAlert $alert) {}

    private function label(): string
    {
        return match ($this->alert->type) {
            AlertType::KeluarZona => 'Kendaraan keluar zona sewa',
            AlertType::SinyalHilang => 'Sinyal GPS kendaraan hilang',
        };
    }

    protected function subject(): string
    {
        return 'Peringatan: '.$this->label().' — '.$this->alert->vehicle->model;
    }

    protected function body(): string
    {
        $a = $this->alert;

        return $this->label()." pada {$a->vehicle->model} ({$a->vehicle->plate}) yang disewa {$a->booking->user->name}. Periksa posisinya di peta dan hubungi penyewa bila perlu.";
    }

    protected function url(): string
    {
        return route('mitra.tracking.index');
    }

    protected function actionText(): string
    {
        return 'Buka peta lacak';
    }
}
