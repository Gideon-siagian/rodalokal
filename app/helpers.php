<?php

if (! function_exists('rupiah')) {
    function rupiah(int|float|null $amount): string
    {
        return 'Rp'.number_format((int) round($amount ?? 0), 0, ',', '.');
    }
}

if (! function_exists('rupiah_singkat')) {
    function rupiah_singkat(int $amount): string
    {
        if ($amount >= 1_000_000) {
            $value = rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', ''), '0'), ',');

            return $value.'jt';
        }

        return intdiv($amount, 1000).'rb';
    }
}

if (! function_exists('sisa_waktu')) {
    /** Sisa waktu menuju $until dalam bahasa Indonesia ("1 hari 6 jam", "31 jam", "25 menit"); null bila sudah lewat. */
    function sisa_waktu(\DateTimeInterface $until, bool $hariJam = true): ?string
    {
        $menit = (int) floor(now()->diffInMinutes($until, false));
        if ($menit <= 0) {
            return null;
        }
        $hari = intdiv($menit, 1440);
        $jam = intdiv($menit % 1440, 60);

        if ($hariJam && $hari > 0) {
            return $hari.' hari'.($jam > 0 ? ' '.$jam.' jam' : '');
        }
        if ($menit >= 60) {
            return intdiv($menit, 60).' jam';
        }

        return $menit.' menit';
    }
}

if (! function_exists('km')) {
    function km(float $value): string
    {
        return number_format($value, 1, ',', '.').' km';
    }
}
