<?php

namespace App\Exceptions;

use RuntimeException;

/** Posisi GPS dikirim saat kendaraan tidak dalam masa sewa. Posisi tidak disimpan. */
class NoActiveRental extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Kendaraan tidak sedang disewa. Posisi tidak disimpan.');
    }
}
