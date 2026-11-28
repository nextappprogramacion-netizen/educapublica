<?php

namespace App\Modules\AttendanceRegister\Enums;

enum AttendanceJustificationType: string
{
    case ILLNESS = 'ILLNESS';
    case MEDICAL_APPOINTMENT = 'MEDICAL_APPOINTMENT';
    case FAMILY_REASON = 'FAMILY_REASON';
    case INSTITUTIONAL_PERMISSION = 'INSTITUTIONAL_PERMISSION';
    case OTHER = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::ILLNESS => 'Enfermedad',
            self::MEDICAL_APPOINTMENT => 'Cita médica',
            self::FAMILY_REASON => 'Motivo familiar',
            self::INSTITUTIONAL_PERMISSION => 'Permiso institucional',
            self::OTHER => 'Otro',
        };
    }
}
