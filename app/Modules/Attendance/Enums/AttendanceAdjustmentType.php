<?php

namespace App\Modules\Attendance\Enums;

enum AttendanceAdjustmentType: string
{
    case VOID = 'VOID';

    public function label(): string
    {
        return match ($this) {
            self::VOID => 'Anulación',
        };
    }
}
