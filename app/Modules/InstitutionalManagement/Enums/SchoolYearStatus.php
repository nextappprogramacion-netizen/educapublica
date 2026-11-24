<?php

namespace App\Modules\InstitutionalManagement\Enums;

enum SchoolYearStatus: string
{
    case DRAFT = 'DRAFT';
    case ACTIVE = 'ACTIVE';
    case CLOSED = 'CLOSED';
    case ARCHIVED = 'ARCHIVED';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Borrador',
            self::ACTIVE => 'Activo',
            self::CLOSED => 'Cerrado',
            self::ARCHIVED => 'Archivado',
        };
    }
}
