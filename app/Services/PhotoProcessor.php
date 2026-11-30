<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

/**
 * Menyandikan ulang foto unggahan sebagai JPEG: metadata (EXIF/GPS) hilang,
 * lebar dibatasi, dan transparansi diganti latar putih.
 */
class PhotoProcessor
{
    /** @return string|null byte JPEG, atau null bila berkas tidak bisa dibaca sebagai gambar */
    public function toJpeg(UploadedFile $file, int $maxWidth = 1600): ?string
    {
        $contents = @file_get_contents($file->getRealPath());
        $source = $contents === false ? false : @imagecreatefromstring($contents);

        if ($source === false) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);

        if ($width > $maxWidth) {
            $scaled = imagescale($source, $maxWidth, max(1, (int) round($height * $maxWidth / $width)));
            if ($scaled !== false) {
                $source = $scaled;
                $width = imagesx($source);
                $height = imagesy($source);
            }
        }

        // Latar putih supaya area transparan (PNG/WebP) tidak menjadi hitam.
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 82);

        return ob_get_clean();
    }
}
