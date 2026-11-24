<?php

namespace App\Modules\InstitutionalManagement\Actions;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Services\SchoolYearService;

class ActivateSchoolYear
{
    public function __construct(
        protected SchoolYearService $service
    ) {}

    public function execute(SchoolYear $year, ?User $user = null, ?string $reason = null): SchoolYear
    {
        return $this->service->activateYear($year, $user, $reason);
    }
}
