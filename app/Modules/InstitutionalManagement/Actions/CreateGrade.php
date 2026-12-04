<?php

namespace App\Modules\InstitutionalManagement\Actions;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Grade;
use App\Modules\InstitutionalManagement\Services\AcademicStructureService;

class CreateGrade
{
    public function __construct(
        protected AcademicStructureService $service
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?User $user = null, ?int $institutionId = null): Grade
    {
        return $this->service->createGrade($data, $user, $institutionId);
    }
}
