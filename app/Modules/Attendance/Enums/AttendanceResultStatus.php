<?php

namespace App\Modules\Attendance\Enums;

enum AttendanceResultStatus: string
{
    case SUCCESS = 'SUCCESS';
    case REJECTED = 'REJECTED';
    case DUPLICATE = 'DUPLICATE';
}
