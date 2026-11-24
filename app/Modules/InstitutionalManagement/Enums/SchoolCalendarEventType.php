<?php

namespace App\Modules\InstitutionalManagement\Enums;

enum SchoolCalendarEventType: string
{
    case SCHOOL_START = 'SCHOOL_START';
    case SCHOOL_END = 'SCHOOL_END';
    case HOLIDAY = 'HOLIDAY';
    case NON_WORKING_DAY = 'NON_WORKING_DAY';
    case VACATION = 'VACATION';
    case SUSPENSION = 'SUSPENSION';
    case INSTITUTIONAL_EVENT = 'INSTITUTIONAL_EVENT';
    case OTHER = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::SCHOOL_START => 'Inicio de Clases',
            self::SCHOOL_END => 'Fin de Clases',
            self::HOLIDAY => 'Feriado',
            self::NON_WORKING_DAY => 'Día No Laborable',
            self::VACATION => 'Vacaciones',
            self::SUSPENSION => 'Suspensión de Actividades',
            self::INSTITUTIONAL_EVENT => 'Actividad Institucional',
            self::OTHER => 'Otro Evento',
        };
    }

    public function defaultAffectsAttendance(): bool
    {
        return match ($this) {
            self::HOLIDAY,
            self::NON_WORKING_DAY,
            self::VACATION,
            self::SUSPENSION => true,
            default => false,
        };
    }

    public function colorClass(): string
    {
        return match ($this) {
            self::SCHOOL_START => 'bg-emerald-500 text-white',
            self::SCHOOL_END => 'bg-neutral-800 text-white',
            self::HOLIDAY => 'bg-rose-600 text-white',
            self::NON_WORKING_DAY => 'bg-amber-500 text-white',
            self::VACATION => 'bg-sky-500 text-white',
            self::SUSPENSION => 'bg-purple-600 text-white',
            self::INSTITUTIONAL_EVENT => 'bg-indigo-600 text-white',
            self::OTHER => 'bg-neutral-500 text-white',
        };
    }
}
