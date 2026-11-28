<?php

namespace App\Modules\QrIdentification\Jobs;

use App\Models\User;
use App\Modules\QrIdentification\Actions\GenerateStudentQr;
use App\Modules\QrIdentification\Enums\BatchStatus;
use App\Modules\QrIdentification\Models\QrIssuanceBatch;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateStudentCardsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  array<int>  $studentIds
     */
    public function __construct(
        public QrIssuanceBatch $batch,
        public array $studentIds,
        public ?int $userId = null
    ) {}

    public function handle(GenerateStudentQr $generateAction): void
    {
        $this->batch->update([
            'status' => BatchStatus::PROCESSING,
            'started_at' => now(),
        ]);

        $user = $this->userId ? User::find($this->userId) : null;
        $successCount = 0;
        $failedCount = 0;

        foreach ($this->studentIds as $studentId) {
            try {
                $student = Student::with('activeQrCode')->find($studentId);

                if (! $student || $student->status !== StudentStatus::Active || $student->hasActiveQr()) {
                    $failedCount++;

                    continue;
                }

                $generateAction->execute($student, $user);
                $successCount++;
            } catch (\Throwable $e) {
                Log::warning("Error generando QR para alumno {$studentId}: {$e->getMessage()}");
                $failedCount++;
            }
        }

        $finalStatus = ($failedCount > 0 && $successCount > 0)
            ? BatchStatus::COMPLETED_WITH_ERRORS
            : ($failedCount > 0 ? BatchStatus::FAILED : BatchStatus::COMPLETED);

        $this->batch->update([
            'status' => $finalStatus,
            'successful_count' => $successCount,
            'failed_count' => $failedCount,
            'completed_at' => now(),
        ]);
    }
}
