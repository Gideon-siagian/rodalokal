<?php

namespace App\Enums;

enum DamageClaimStatus: string
{
    case Diajukan = 'diajukan';
    case DiterimaPelanggan = 'diterima_pelanggan';
    case DiterimaOtomatis = 'diterima_otomatis';
    case Dibantah = 'dibantah';
    case Diputuskan = 'diputuskan';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Menunggu tanggapan pelanggan',
            self::DiterimaPelanggan => 'Diterima pelanggan',
            self::DiterimaOtomatis => 'Diterima otomatis',
            self::Dibantah => 'Dibantah, menunggu admin',
            self::Diputuskan => 'Diputuskan admin',
        };
    }

    public function chipClass(): string
    {
        return match ($this) {
            self::Diajukan => 'chip-warn',
            self::DiterimaPelanggan, self::DiterimaOtomatis => 'chip-ok',
            self::Dibantah => 'chip-bad',
            self::Diputuskan => 'chip-brand',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Diajukan, self::Dibantah], true);
    }
}
