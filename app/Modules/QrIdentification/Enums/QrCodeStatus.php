<?php

namespace App\Modules\QrIdentification\Enums;

enum QrCodeStatus: string
{
    case ACTIVE = 'ACTIVE';
    case REVOKED = 'REVOKED';
    case EXPIRED = 'EXPIRED';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Activo',
            self::REVOKED => 'Revocado',
            self::EXPIRED => 'Expirado',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::ACTIVE => 'success',
            self::REVOKED => 'destructive',
            self::EXPIRED => 'secondary',
        };
    }
}
