<?php

namespace App\Modules\AttendanceRegister\Enums;

enum AttendanceIncidentStatus: string
{
    case OPEN = 'OPEN';
    case UNDER_REVIEW = 'UNDER_REVIEW';
    case RESOLVED = 'RESOLVED';
    case DISMISSED = 'DISMISSED';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Abierta',
            self::UNDER_REVIEW => 'En Revisión',
            self::RESOLVED => 'Resuelta',
            self::DISMISSED => 'Descartada',
        };
    }
}
