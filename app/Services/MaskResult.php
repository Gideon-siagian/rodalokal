<?php

namespace App\Services;

final class MaskResult
{
    public function __construct(
        public readonly string $text,
        public readonly bool $masked,
    ) {}
}
