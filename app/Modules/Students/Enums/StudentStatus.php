<?php

namespace App\Modules\Students\Enums;

enum StudentStatus: string
{
    case Active = 'ACTIVE';
    case Inactive = 'INACTIVE';
    case Withdrawn = 'WITHDRAWN';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Inactive => 'Inactivo',
            self::Withdrawn => 'Retirado',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'warning',
            self::Withdrawn => 'destructive',
        };
    }
}
