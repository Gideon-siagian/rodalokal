<?php

namespace App\Exceptions;

use RuntimeException;

/** Aksi klaim kerusakan yang tidak sah untuk status saat ini. */
class InvalidClaimAction extends RuntimeException {}
