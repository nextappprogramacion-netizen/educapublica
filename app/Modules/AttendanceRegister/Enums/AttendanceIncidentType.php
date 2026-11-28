<?php

namespace App\Modules\AttendanceRegister\Enums;

enum AttendanceIncidentType: string
{
    case ENTRY_WITHOUT_EXIT = 'ENTRY_WITHOUT_EXIT';
    case EXIT_WITHOUT_ENTRY = 'EXIT_WITHOUT_ENTRY';
    case DUPLICATE_RECORD = 'DUPLICATE_RECORD';
    case INVALID_QR = 'INVALID_QR';
    case PENDING_REVIEW = 'PENDING_REVIEW';
    case ADMIN_CORRECTION = 'ADMIN_CORRECTION';
    case OTHER = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::ENTRY_WITHOUT_EXIT => 'Ingreso sin salida',
            self::EXIT_WITHOUT_ENTRY => 'Salida sin ingreso',
            self::DUPLICATE_RECORD => 'Registro duplicado',
            self::INVALID_QR => 'QR inválido',
            self::PENDING_REVIEW => 'Registro pendiente',
            self::ADMIN_CORRECTION => 'Corrección administrativa',
            self::OTHER => 'Otro',
        };
    }
}
