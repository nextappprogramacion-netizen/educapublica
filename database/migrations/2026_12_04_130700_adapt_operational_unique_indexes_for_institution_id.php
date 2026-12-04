<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. school_years
        Schema::table('school_years', function (Blueprint $table): void {
            $table->dropUnique('school_years_name_unique');
            $table->unique(['institution_id', 'name'], 'school_years_institution_name_unique');
        });
        DB::statement('DROP INDEX IF EXISTS uq_school_year_current');
        DB::statement('CREATE UNIQUE INDEX uq_school_year_current ON school_years (institution_id, is_current) WHERE is_current = true');

        // 2. educational_levels
        Schema::table('educational_levels', function (Blueprint $table): void {
            $table->dropUnique('educational_levels_code_unique');
            $table->unique(['institution_id', 'code'], 'educational_levels_institution_code_unique');
        });

        // 3. grades
        Schema::table('grades', function (Blueprint $table): void {
            $table->dropUnique('grades_level_code_unique');
            $table->unique(['institution_id', 'educational_level_id', 'code'], 'grades_institution_level_code_unique');
        });

        // 4. school_shifts
        Schema::table('school_shifts', function (Blueprint $table): void {
            $table->dropUnique('school_shifts_code_unique');
            $table->unique(['institution_id', 'code'], 'school_shifts_institution_code_unique');
        });

        // 5. classrooms (partial unique indexes)
        DB::statement('DROP INDEX IF EXISTS classrooms_level_grade_section_noshift_unique');
        DB::statement('DROP INDEX IF EXISTS classrooms_level_grade_section_shift_unique');
        DB::statement(
            'CREATE UNIQUE INDEX classrooms_level_grade_section_noshift_unique ON classrooms (institution_id, educational_level_id, grade, section) WHERE school_shift_id IS NULL'
        );
        DB::statement(
            'CREATE UNIQUE INDEX classrooms_level_grade_section_shift_unique ON classrooms (institution_id, educational_level_id, grade, section, school_shift_id) WHERE school_shift_id IS NOT NULL'
        );

        // 6. school_calendars (partial unique index)
        DB::statement('DROP INDEX IF EXISTS uq_calendar_active_year');
        DB::statement(
            "CREATE UNIQUE INDEX uq_calendar_active_year ON school_calendars (institution_id, school_year_id) WHERE status = 'ACTIVE'"
        );

        // 7. teachers (partial unique indexes)
        DB::statement('DROP INDEX IF EXISTS teachers_code_active_unique');
        DB::statement('DROP INDEX IF EXISTS teachers_document_number_active_unique');
        DB::statement('DROP INDEX IF EXISTS teachers_tutor_classroom_active_unique');
        DB::statement(
            'CREATE UNIQUE INDEX teachers_code_active_unique ON teachers (institution_id, code) WHERE deleted_at IS NULL'
        );
        DB::statement(
            'CREATE UNIQUE INDEX teachers_document_number_active_unique ON teachers (institution_id, document_number) WHERE document_number IS NOT NULL AND deleted_at IS NULL'
        );
        DB::statement(
            'CREATE UNIQUE INDEX teachers_tutor_classroom_active_unique ON teachers (institution_id, tutor_classroom_id) WHERE tutor_classroom_id IS NOT NULL AND deleted_at IS NULL'
        );

        // 8. students
        Schema::table('students', function (Blueprint $table): void {
            $table->dropUnique('students_code_unique');
            $table->unique(['institution_id', 'code'], 'students_institution_code_unique');
        });

        // 9. attendance_gates
        Schema::table('attendance_gates', function (Blueprint $table): void {
            $table->dropUnique('attendance_gates_code_unique');
            $table->unique(['institution_id', 'code'], 'attendance_gates_institution_code_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 9. attendance_gates
        Schema::table('attendance_gates', function (Blueprint $table): void {
            $table->dropUnique('attendance_gates_institution_code_unique');
            $table->unique('code', 'attendance_gates_code_unique');
        });

        // 8. students
        Schema::table('students', function (Blueprint $table): void {
            $table->dropUnique('students_institution_code_unique');
            $table->unique('code', 'students_code_unique');
        });

        // 7. teachers
        DB::statement('DROP INDEX IF EXISTS teachers_code_active_unique');
        DB::statement('DROP INDEX IF EXISTS teachers_document_number_active_unique');
        DB::statement('DROP INDEX IF EXISTS teachers_tutor_classroom_active_unique');
        DB::statement('CREATE UNIQUE INDEX teachers_code_active_unique ON teachers (code) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX teachers_document_number_active_unique ON teachers (document_number) WHERE document_number IS NOT NULL AND deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX teachers_tutor_classroom_active_unique ON teachers (tutor_classroom_id) WHERE tutor_classroom_id IS NOT NULL AND deleted_at IS NULL');

        // 6. school_calendars
        DB::statement('DROP INDEX IF EXISTS uq_calendar_active_year');
        DB::statement("CREATE UNIQUE INDEX uq_calendar_active_year ON school_calendars (school_year_id) WHERE status = 'ACTIVE'");

        // 5. classrooms
        DB::statement('DROP INDEX IF EXISTS classrooms_level_grade_section_noshift_unique');
        DB::statement('DROP INDEX IF EXISTS classrooms_level_grade_section_shift_unique');
        DB::statement('CREATE UNIQUE INDEX classrooms_level_grade_section_noshift_unique ON classrooms (educational_level_id, grade, section) WHERE school_shift_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX classrooms_level_grade_section_shift_unique ON classrooms (educational_level_id, grade, section, school_shift_id) WHERE school_shift_id IS NOT NULL');

        // 4. school_shifts
        Schema::table('school_shifts', function (Blueprint $table): void {
            $table->dropUnique('school_shifts_institution_code_unique');
            $table->unique('code', 'school_shifts_code_unique');
        });

        // 3. grades
        Schema::table('grades', function (Blueprint $table): void {
            $table->dropUnique('grades_institution_level_code_unique');
            $table->unique(['educational_level_id', 'code'], 'grades_level_code_unique');
        });

        // 2. educational_levels
        Schema::table('educational_levels', function (Blueprint $table): void {
            $table->dropUnique('educational_levels_institution_code_unique');
            $table->unique('code', 'educational_levels_code_unique');
        });

        // 1. school_years
        DB::statement('DROP INDEX IF EXISTS uq_school_year_current');
        DB::statement('CREATE UNIQUE INDEX uq_school_year_current ON school_years (is_current) WHERE is_current = true');
        Schema::table('school_years', function (Blueprint $table): void {
            $table->dropUnique('school_years_institution_name_unique');
            $table->unique('name', 'school_years_name_unique');
        });
    }
};
