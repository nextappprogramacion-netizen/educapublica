<?php

namespace App\Modules\InstitutionalManagement\Enums;

enum SchoolShiftType: string
{
    case MORNING = 'MORNING';
    case AFTERNOON = 'AFTERNOON';
    case NIGHT = 'NIGHT';

    public function label(): string
    {
        return match ($this) {
            self::MORNING => 'Mañana',
            self::AFTERNOON => 'Tarde',
            self::NIGHT => 'Noche',
        };
    }
}
