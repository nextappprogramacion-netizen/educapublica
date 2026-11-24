<?php

namespace App\Modules\InstitutionalManagement\Actions;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Services\SchoolYearService;

class CreateSchoolYear
{
    public function __construct(
        protected SchoolYearService $service
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?User $user = null): SchoolYear
    {
        return $this->service->createYear($data, $user);
    }
}
