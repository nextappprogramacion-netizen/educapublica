<?php

namespace App\Modules\AttendanceRegister\Enums;

enum DailyAttendanceStatus: string
{
    case PRESENT = 'PRESENT';
    case INSIDE = 'INSIDE';
    case LEFT = 'LEFT';
    case TARDY = 'TARDY';
    case ABSENT = 'ABSENT';
    case JUSTIFIED = 'JUSTIFIED';
    case PENDING_REVIEW = 'PENDING_REVIEW';
    case NON_SCHOOL_DAY = 'NON_SCHOOL_DAY';

    public function label(): string
    {
        return match ($this) {
            self::PRESENT => 'Presente',
            self::INSIDE => 'Dentro',
            self::LEFT => 'Salió',
            self::TARDY => 'Tardanza',
            self::ABSENT => 'Ausente',
            self::JUSTIFIED => 'Justificado',
            self::PENDING_REVIEW => 'Pendiente de Revisión',
            self::NON_SCHOOL_DAY => 'Día No Lectivo',
        };
    }
}
