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

if (! function_exists('km')) {
    function km(float $value): string
    {
        return number_format($value, 1, ',', '.').' km';
    }
}
