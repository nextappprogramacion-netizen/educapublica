<?php

namespace App\Modules\QrIdentification\Enums;

enum BatchStatus: string
{
    case PENDING = 'PENDING';
    case PROCESSING = 'PROCESSING';
    case COMPLETED = 'COMPLETED';
    case COMPLETED_WITH_ERRORS = 'COMPLETED_WITH_ERRORS';
    case FAILED = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pendiente',
            self::PROCESSING => 'En Proceso',
            self::COMPLETED => 'Completado',
            self::COMPLETED_WITH_ERRORS => 'Completado con errores',
            self::FAILED => 'Fallido',
        };
    }
}
