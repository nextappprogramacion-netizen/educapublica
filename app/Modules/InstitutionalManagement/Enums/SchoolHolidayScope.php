<?php

namespace App\Modules\InstitutionalManagement\Enums;

enum SchoolHolidayScope: string
{
    case NATIONAL = 'NATIONAL';
    case REGIONAL = 'REGIONAL';
    case LOCAL = 'LOCAL';
    case INSTITUTIONAL = 'INSTITUTIONAL';

    public function label(): string
    {
        return match ($this) {
            self::NATIONAL => 'Nacional',
            self::REGIONAL => 'Regional',
            self::LOCAL => 'Local',
            self::INSTITUTIONAL => 'Institucional',
        };
    }
}
