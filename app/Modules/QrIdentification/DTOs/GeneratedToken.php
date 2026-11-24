<?php

namespace App\Modules\QrIdentification\DTOs;

readonly class GeneratedToken
{
    public function __construct(
        public string $plainToken,
        public string $tokenHash,
    ) {}
}
