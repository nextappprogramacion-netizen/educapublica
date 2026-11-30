<?php

namespace App\Modules\Attendance\Enums;

enum AttendanceRejectReason: string
{
    case STUDENT_ALREADY_INSIDE = 'STUDENT_ALREADY_INSIDE';
    case STUDENT_NOT_INSIDE = 'STUDENT_NOT_INSIDE';
    case QR_INVALID = 'QR_INVALID';
    case QR_REVOKED = 'QR_REVOKED';
    case QR_EXPIRED = 'QR_EXPIRED';
    case STUDENT_INACTIVE = 'STUDENT_INACTIVE';
    case STUDENT_NOT_ENROLLED = 'STUDENT_NOT_ENROLLED';
    case GATE_INACTIVE = 'GATE_INACTIVE';
    case UNAUTHORIZED_OPERATOR = 'UNAUTHORIZED_OPERATOR';
    case IDEMPOTENCY_CONFLICT = 'IDEMPOTENCY_CONFLICT';
    case CONCURRENCY_ERROR = 'CONCURRENCY_ERROR';

    public function message(): string
    {
        return match ($this) {
            self::STUDENT_ALREADY_INSIDE => 'El alumno ya tiene un ingreso registrado y todavía no registra su salida.',
            self::STUDENT_NOT_INSIDE => 'El alumno no tiene un ingreso pendiente de salida.',
            self::QR_INVALID => 'El código QR no es válido o no está registrado en el sistema.',
            self::QR_REVOKED => 'La credencial QR del alumno ha sido revocada. Se requiere renovación.',
            self::QR_EXPIRED => 'La credencial QR del alumno ha expirado.',
            self::STUDENT_INACTIVE => 'El alumno no se encuentra en estado ACTIVO en la institución.',
            self::STUDENT_NOT_ENROLLED => 'El alumno no registra una matrícula activa en el año escolar vigente.',
            self::GATE_INACTIVE => 'El punto de control seleccionado se encuentra inactivo.',
            self::UNAUTHORIZED_OPERATOR => 'El usuario operador no tiene autorización para registrar este movimiento.',
            self::IDEMPOTENCY_CONFLICT => 'La clave de idempotencia ya fue utilizada con parámetros diferentes.',
            self::CONCURRENCY_ERROR => 'Conflicto de concurrencia al procesar la asistencia. Intente nuevamente.',
        };
    }
}
