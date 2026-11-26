<?php

namespace App\Services;

class ContactMasker
{
    private const MASK = '••••';

    // Nomor diawali 0 / 62 / +62, minimal 8 karakter angka/pemisah lagi, tidak didahului angka atau titik
    // (supaya nominal seperti 1.500.000 tidak ikut tersensor).
    private const PHONE = '/(?<![\d.])(?:\+?62|0)[\d\s.\-]{7,}\d/u';

    private const WORDS = [
        'transfer langsung', 'tf langsung', 'alamat lengkap',
        'whatsapp', 'w\.a', 'wa', 'telepon', 'telp', 'instagram', 'ig', 'dm',
    ];

    public function mask(string $text): MaskResult
    {
        $masked = false;
        $replace = function () use (&$masked) {
            $masked = true;

            return self::MASK;
        };

        $out = preg_replace_callback(self::PHONE, $replace, $text);
        $words = '/(?<![\p{L}\d])(?:'.implode('|', self::WORDS).')(?![\p{L}\d])/iu';
        $out = preg_replace_callback($words, $replace, $out);

        return new MaskResult($out, $masked);
    }
}
