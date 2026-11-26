<?php

namespace App\Exceptions;

use RuntimeException;

/** Pesanan tidak bisa dibuat. Pesannya ditampilkan langsung ke pengguna. */
class BookingNotAllowed extends RuntimeException {}
