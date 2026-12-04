<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $operationalTables = [
        'school_years',
        'educational_levels',
        'grades',
        'school_shifts',
        'classrooms',
        'school_calendars',
        'school_calendar_events',
        'teachers',
        'teacher_import_batches',
        'institutional_audits',
        'students',
        'student_enrollments',
        'student_status_logs',
        'student_import_batches',
        'student_qr_codes',
        'qr_issuance_batches',
        'attendance_gates',
        'attendance_events',
        'attendance_event_adjustments',
        'attendance_incidents',
        'attendance_justifications',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $hasPendingRecords = false;

        foreach ($this->operationalTables as $tableName) {
            if (DB::table($tableName)->whereNull('institution_id')->exists()) {
                $hasPendingRecords = true;
                break;
            }
        }

        if (! $hasPendingRecords) {
            return;
        }

        $institutionIds = DB::table('institutions')->pluck('id');

        if ($institutionIds->count() !== 1) {
            throw new RuntimeException(
                sprintf(
                    'Cannot backfill institution_id: expected exactly 1 institution when pending records exist, found %d.',
                    $institutionIds->count()
                )
            );
        }

        $institutionId = (int) $institutionIds->first();

        foreach ($this->operationalTables as $tableName) {
            DB::table($tableName)
                ->whereNull('institution_id')
                ->update(['institution_id' => $institutionId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive data backfill: no automatic rollback to avoid clearing valid tenant assignments.
    }
};
