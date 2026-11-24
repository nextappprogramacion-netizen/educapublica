<?php

namespace App\Modules\Attendance\Enums;

enum AttendanceEventType: string
{
    case ENTRY = 'ENTRY';
    case EXIT = 'EXIT';

    public function label(): string
    {
        return match ($this) {
            self::ENTRY => 'Ingreso',
            self::EXIT => 'Salida',
        };
    }

    public function actionLabel(): string
    {
        return match ($this) {
            self::ENTRY => 'Registrar Ingreso',
            self::EXIT => 'Registrar Salida',
        };
    }
}
