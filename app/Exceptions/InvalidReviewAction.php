<?php

namespace App\Exceptions;

use RuntimeException;

/** Aksi pemeriksaan admin yang tidak sah untuk status saat ini. */
class InvalidReviewAction extends RuntimeException {}
