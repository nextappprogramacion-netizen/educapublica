<?php

namespace App\Modules\InstitutionalManagement\Enums;

enum EducationalLevelType: string
{
    case INITIAL = 'INI';
    case PRIMARY = 'PRI';
    case SECONDARY = 'SEC';

    public function label(): string
    {
        return match ($this) {
            self::INITIAL => 'Inicial',
            self::PRIMARY => 'Primaria',
            self::SECONDARY => 'Secundaria',
        };
    }
}
