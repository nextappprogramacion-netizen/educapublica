<?php

namespace App\Modules\Attendance\Enums;

enum StudentAttendanceState: string
{
    case INSIDE = 'INSIDE';
    case OUTSIDE = 'OUTSIDE';

    public function label(): string
    {
        return match ($this) {
            self::INSIDE => 'Dentro de la institución',
            self::OUTSIDE => 'Fuera de la institución',
        };
    }
}
