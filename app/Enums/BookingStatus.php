<?php

namespace App\Enums;

enum BookingStatus: string
{
    case MenungguKonfirmasi = 'menunggu_konfirmasi';
    case Dikonfirmasi = 'dikonfirmasi';
    case Berjalan = 'berjalan';
    case MenungguKonfirmasiKembali = 'menunggu_konfirmasi_kembali';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';
    case Kedaluwarsa = 'kedaluwarsa';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 'Menunggu konfirmasi',
            self::Dikonfirmasi => 'Dikonfirmasi',
            self::Berjalan => 'Sedang disewa',
            self::MenungguKonfirmasiKembali => 'Menunggu konfirmasi pengembalian',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak rental',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function chipClass(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi, self::MenungguKonfirmasiKembali => 'chip-warn',
            self::Dikonfirmasi => 'chip-brand',
            self::Berjalan, self::Selesai => 'chip-ok',
            default => 'chip-bad',
        };
    }

    /** Status yang membuat tanggal kendaraan terpakai. */
    public static function blocking(): array
    {
        return [self::MenungguKonfirmasi, self::Dikonfirmasi, self::Berjalan, self::MenungguKonfirmasiKembali];
    }

    /** Status yang membuka kontak & alamat rental untuk pelanggan. */
    public static function contactUnlocked(): array
    {
        return [self::Dikonfirmasi, self::Berjalan, self::MenungguKonfirmasiKembali, self::Selesai];
    }

    /** Kendaraan masih di tangan penyewa / belum dikonfirmasi kembali: GPS tetap aktif. */
    public static function inRental(): array
    {
        return [self::Berjalan, self::MenungguKonfirmasiKembali];
    }
}
