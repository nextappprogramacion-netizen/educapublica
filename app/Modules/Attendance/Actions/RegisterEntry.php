<?php

namespace App\Modules\Attendance\Actions;

use App\Models\User;
use App\Modules\Attendance\DTOs\AttendanceScanResult;
use App\Modules\Attendance\Services\AttendanceService;
use Carbon\Carbon;

class RegisterEntry
{
    public function __construct(
        protected AttendanceService $attendanceService
    ) {}

    public function execute(
        string $qrToken,
        ?string $idempotencyKey,
        int $gateId,
        User $operator,
        string $source = 'SCANNER',
        ?string $notes = null,
        ?Carbon $occurredAt = null
    ): AttendanceScanResult {
        return $this->attendanceService->registerEntry(
            qrToken: $qrToken,
            idempotencyKey: $idempotencyKey,
            gateId: $gateId,
            operator: $operator,
            source: $source,
            notes: $notes,
            occurredAt: $occurredAt
        );
    }
}
