<?php

namespace App\Modules\InstitutionalManagement\Actions;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Services\InstitutionService;
use Illuminate\Http\UploadedFile;

class UpdateInstitution
{
    public function __construct(
        protected InstitutionService $service
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(
        array $data,
        ?UploadedFile $logo = null,
        ?User $user = null,
        ?string $reason = null
    ): Institution {
        return $this->service->updateInstitution($data, $logo, $user, $reason);
    }
}
