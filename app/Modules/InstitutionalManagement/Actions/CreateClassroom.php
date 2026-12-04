<?php

namespace App\Modules\InstitutionalManagement\Actions;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Services\AcademicStructureService;

class CreateClassroom
{
    public function __construct(
        protected AcademicStructureService $service
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?User $user = null, ?int $institutionId = null): Classroom
    {
        return $this->service->createClassroom($data, $user, $institutionId);
    }
}
