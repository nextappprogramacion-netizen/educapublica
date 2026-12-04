<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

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
        foreach ($this->operationalTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreign('institution_id')
                    ->references('id')
                    ->on('institutions')
                    ->restrictOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (array_reverse($this->operationalTables) as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['institution_id']);
            });
        }
    }
};
