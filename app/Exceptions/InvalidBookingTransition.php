<?php

namespace App\Exceptions;

use RuntimeException;

/** Perubahan status pesanan tidak sah. Pesannya ditampilkan langsung ke pengguna. */
class InvalidBookingTransition extends RuntimeException {}
