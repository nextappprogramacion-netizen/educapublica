<?php

namespace App\Modules\InstitutionalManagement\Actions;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Services\SchoolCalendarService;

class RegisterCalendarEvent
{
    public function __construct(
        protected SchoolCalendarService $service
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?User $user = null): SchoolCalendarEvent
    {
        return $this->service->createEvent($data, $user);
    }
}
