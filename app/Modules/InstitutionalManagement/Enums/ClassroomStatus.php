<?php

namespace App\Modules\InstitutionalManagement\Enums;

enum ClassroomStatus: string
{
    case Active = 'ACTIVE';
    case Enrolling = 'ENROLLING';
    case Closed = 'CLOSED';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activa',
            self::Enrolling => 'En Matrícula',
            self::Closed => 'Clausurada',
        };
    }
}
