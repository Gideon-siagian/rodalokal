<?php

namespace Tests\Unit;

use App\Services\ContactMasker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ContactMaskerTest extends TestCase
{
    public static function maskedCases(): array
    {
        return [
            'nomor 08 dengan spasi' => ['hubungi 0812 3456 7890 ya', 'hubungi •••• ya'],
            'nomor +62 dengan strip' => ['+62 812-3456-7890', '••••'],
            'nomor 62 rapat' => ['62812345678 kak', '•••• kak'],
            'kata WA' => ['minta WA dong', 'minta •••• dong'],
            'kata whatsapp' => ['chat whatsapp aja', 'chat •••• aja'],
            'kata IG' => ['Kirim ke IG saya', 'Kirim ke •••• saya'],
            'transfer langsung' => ['bisa transfer langsung?', 'bisa ••••?'],
            'nomor dalam kurung' => ['nomor (0812) 3456 7890', 'nomor (••••'],
            'nomor +62 dengan kurung' => ['+62 (812) 3456-7890', '••••'],
            'nomor dengan titik' => ['hubungi 0812.3456.7890', 'hubungi ••••'],
            'tautan wa.me' => ['wa.me/6281234567890', '••••.me/••••'],
            'kata instagram' => ['kontak di instagram', 'kontak di ••••'],
        ];
    }

    #[DataProvider('maskedCases')]
    public function test_masks_contact_attempts(string $input, string $expected): void
    {
        $result = (new ContactMasker)->mask($input);

        $this->assertSame($expected, $result->text);
        $this->assertTrue($result->masked);
    }

    public static function cleanCases(): array
    {
        return [
            'harga' => ['Harga Rp1.500.000 untuk 3 hari'],
            'jam' => ['jam ambil 09.00 sampai 17.00'],
            'kata yang mengandung wa' => ['wajib bawa helm dan jas hujan'],
            'tahun' => ['motornya keluaran 2024 kan?'],
            'rentang jam' => ['jam buka 08.00-17.00'],
            'jam dengan titik dua' => ['ambil 08:30 ya'],
            'kata admin' => ['tanya admin dulu'],
        ];
    }

    #[DataProvider('cleanCases')]
    public function test_leaves_normal_text_alone(string $input): void
    {
        $result = (new ContactMasker)->mask($input);

        $this->assertSame($input, $result->text);
        $this->assertFalse($result->masked);
    }
}
