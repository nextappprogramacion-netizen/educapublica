<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Restores the WHERE predicates of two partial unique indexes on SQLite.
 *
 * SQLite rebuilds tables when foreign keys are added (2026_12_04_125500) and
 * Laravel recreates the indexes without their partial predicates. PostgreSQL
 * keeps the original definitions, so this migration does not change its schema.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS unique_student_active_enrollment_per_year');
        DB::statement(
            "CREATE UNIQUE INDEX unique_student_active_enrollment_per_year ON student_enrollments (student_id, school_year_id) WHERE status = 'ACTIVE'"
        );

        DB::statement('DROP INDEX IF EXISTS uq_student_active_qr');
        DB::statement(
            "CREATE UNIQUE INDEX uq_student_active_qr ON student_qr_codes (student_id) WHERE status = 'ACTIVE'"
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS uq_student_active_qr');
        DB::statement('CREATE UNIQUE INDEX uq_student_active_qr ON student_qr_codes (student_id)');

        DB::statement('DROP INDEX IF EXISTS unique_student_active_enrollment_per_year');
        DB::statement(
            'CREATE UNIQUE INDEX unique_student_active_enrollment_per_year ON student_enrollments (student_id, school_year_id)'
        );
    }
};
