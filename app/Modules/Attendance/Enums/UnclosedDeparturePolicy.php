<?php

namespace App\Modules\Attendance\Enums;

enum UnclosedDeparturePolicy: string
{
    case AUTO_CLOSE_END_OF_SHIFT = 'AUTO_CLOSE_END_OF_SHIFT';
    case FLAG_OMITTED_FOR_INSPECTION = 'FLAG_OMITTED_FOR_INSPECTION';
    case AUTO_RESOLVE_NEXT_DAY_ENTRY = 'AUTO_RESOLVE_NEXT_DAY_ENTRY';

    public function label(): string
    {
        return match ($this) {
            self::AUTO_CLOSE_END_OF_SHIFT => 'Cierre automático al fin del turno escolar',
            self::FLAG_OMITTED_FOR_INSPECTION => 'Marcar como salida omitida para revisión de Inspectoría',
            self::AUTO_RESOLVE_NEXT_DAY_ENTRY => 'Auto-resolver al registrar nuevo ingreso al día siguiente',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::AUTO_CLOSE_END_OF_SHIFT => 'Cierra automáticamente los movimientos abiertos al final de la jornada escolar asignando la hora de término del turno.',
            self::FLAG_OMITTED_FOR_INSPECTION => 'Mantiene la alerta de salida omitida para que los auxiliares o inspectoría regularicen manualmente.',
            self::AUTO_RESOLVE_NEXT_DAY_ENTRY => 'Permite el ingreso del estudiante al día siguiente archivando la salida no registrada sin bloquear el ingreso.',
        };
    }
}
