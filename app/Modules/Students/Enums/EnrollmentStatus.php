<?php

namespace App\Modules\Students\Enums;

enum EnrollmentStatus: string
{
    case Active = 'ACTIVE';
    case Withdrawn = 'WITHDRAWN';
    case Transferred = 'TRANSFERRED';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Withdrawn => 'Retirado',
            self::Transferred => 'Trasladado',
        };
    }
}
