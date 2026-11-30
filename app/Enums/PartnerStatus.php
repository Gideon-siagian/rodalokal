<?php

namespace App\Enums;

enum PartnerStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu verifikasi',
            self::Active => 'Aktif',
            self::Rejected => 'Ditolak',
            self::Suspended => 'Ditangguhkan',
        };
    }

    public function chipClass(): string
    {
        return match ($this) {
            self::Pending => 'chip-warn',
            self::Active => 'chip-ok',
            self::Rejected, self::Suspended => 'chip-bad',
        };
    }
}
