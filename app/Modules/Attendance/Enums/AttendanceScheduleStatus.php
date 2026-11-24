<?php

namespace App\Modules\Attendance\Enums;

enum AttendanceScheduleStatus: string
{
    case ON_TIME = 'ON_TIME';
    case TARDY = 'TARDY';
    case EARLY_DEPARTURE = 'EARLY_DEPARTURE';
    case EXTRAORDINARY = 'EXTRAORDINARY';

    public function label(): string
    {
        return match ($this) {
            self::ON_TIME => 'Puntual',
            self::TARDY => 'Tardanza',
            self::EARLY_DEPARTURE => 'Salida Anticipada',
            self::EXTRAORDINARY => 'Día No Lectivo / Extraordinario',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::ON_TIME => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300 border-emerald-300 dark:border-emerald-700',
            self::TARDY => 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300 border-amber-300 dark:border-amber-700',
            self::EARLY_DEPARTURE => 'bg-orange-100 text-orange-800 dark:bg-orange-900/50 dark:text-orange-300 border-orange-300 dark:border-orange-700',
            self::EXTRAORDINARY => 'bg-purple-100 text-purple-800 dark:bg-purple-900/50 dark:text-purple-300 border-purple-300 dark:border-purple-700',
        };
    }
}
