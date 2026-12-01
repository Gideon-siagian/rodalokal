<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Str;

trait ResolvesNotificationUrl
{
    /** Tujuan tersimpan hanya dipakai bila relatif atau satu host dengan aplikasi; selain itu pakai $fallback. */
    private function safeUrl(mixed $url, string $fallback): string
    {
        if (! is_string($url) || $url === '' || str_contains($url, '\\') || preg_match('/[\x00-\x20\x7F]/', $url)) {
            return $fallback;
        }

        $relative = Str::startsWith($url, '/') && ! Str::startsWith($url, '//');
        $base = rtrim(url('/'), '/');
        $sameHost = $url === $base || Str::startsWith($url, $base.'/') || Str::startsWith($url, $base.'?');

        return $relative || $sameHost ? $url : $fallback;
    }
}
