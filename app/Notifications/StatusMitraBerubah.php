<?php

namespace App\Notifications;

use App\Enums\PartnerStatus;
use App\Models\Partner;

/** Status dan alasan dibekukan saat dikirim karena antrean memuat ulang model. */
class StatusMitraBerubah extends RodalokalNotification
{
    public function __construct(public Partner $partner, public PartnerStatus $status, public ?string $reason) {}

    protected function subject(): string
    {
        return match ($this->status) {
            PartnerStatus::Active => 'Rentalmu aktif di Rodalokal',
            PartnerStatus::Rejected => 'Pendaftaran rental ditolak',
            PartnerStatus::Suspended => 'Akun rental ditangguhkan',
            PartnerStatus::Pending => 'Rentalmu sedang diverifikasi',
        };
    }

    protected function body(): string
    {
        $reason = $this->reason ? ' Alasan: '.rtrim($this->reason, '.').'.' : '';

        return match ($this->status) {
            PartnerStatus::Active => 'Kendaraanmu kini tampil di pencarian dan bisa dipesan pelanggan.',
            PartnerStatus::Rejected => 'Pendaftaran rentalmu belum bisa kami setujui.'.$reason,
            PartnerStatus::Suspended => 'Akun rentalmu ditangguhkan dan kendaraan tidak tampil di pencarian.'.$reason.' Hubungi admin Rodalokal untuk informasi lebih lanjut.',
            PartnerStatus::Pending => 'Data rentalmu sedang diperiksa admin.',
        };
    }

    protected function url(): string
    {
        return $this->status === PartnerStatus::Suspended ? route('home') : route('mitra.dashboard');
    }
}
