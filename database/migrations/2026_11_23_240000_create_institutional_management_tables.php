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
        // 1. Institutions table
        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('trade_name', 255)->nullable();
            $table->string('modular_code', 50)->nullable();
            $table->string('local_code', 50)->nullable();
            $table->string('ruc', 11)->nullable();
            $table->string('country', 100)->default('Perú');
            $table->string('department', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('address', 255);
            $table->text('reference')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
        });

        // 2. School shifts (Turnos)
        Schema::create('school_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('code', 20)->unique();
            $table->time('start_time');
            $table->time('end_time');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
        });

        // 3. Grades (Grados)
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_level_id')->constrained('educational_levels')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('code', 20);
            $table->integer('display_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();

            $table->unique(['educational_level_id', 'code'], 'grades_level_code_unique');
        });

        // 4. Update classrooms with grade_id, school_shift_id, code, capacity
        Schema::table('classrooms', function (Blueprint $table) {
            $table->foreignId('grade_id')->nullable()->after('educational_level_id')->constrained('grades')->nullOnDelete();
            $table->foreignId('school_shift_id')->nullable()->after('grade_id')->constrained('school_shifts')->nullOnDelete();
            $table->string('code', 20)->nullable()->after('section');
            $table->integer('capacity')->nullable()->after('code');
        });

        // 5. Update school_years with extra institutional management fields
        Schema::table('school_years', function (Blueprint $table) {
            $table->string('code', 20)->nullable()->after('name');
            $table->date('enrollment_start_date')->nullable()->after('ends_at');
            $table->date('enrollment_end_date')->nullable()->after('enrollment_start_date');
            $table->string('status', 20)->default('ACTIVE')->after('enrollment_end_date');
            $table->boolean('is_current')->default(false)->after('status')->index();
        });

        // Sync existing active school years to is_current
        DB::statement('UPDATE school_years SET is_current = is_active');

        // Partial unique index for is_current: only one current school year
        DB::statement('CREATE UNIQUE INDEX uq_school_year_current ON school_years (is_current) WHERE is_current = true');

        // 6. School Calendars
        Schema::create('school_calendars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_year_id')->constrained('school_years')->restrictOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->timestampsTz();

            $table->index('status');
        });

        // Partial unique index: one active calendar per school year
        DB::statement("CREATE UNIQUE INDEX uq_calendar_active_year ON school_calendars (school_year_id) WHERE status = 'ACTIVE'");

        // 7. School Calendar Events (Feriados, vacaciones, actividades)
        Schema::create('school_calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_calendar_id')->constrained('school_calendars')->cascadeOnDelete();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('event_type', 30);
            $table->string('scope', 30)->default('INSTITUTIONAL');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_all_day')->default(true);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('affects_attendance')->default(false);
            $table->string('status', 20)->default('ACTIVE');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['school_calendar_id', 'start_date', 'end_date'], 'idx_calendar_events_dates');
            $table->index('event_type');
            $table->index('affects_attendance');
        });

        // 8. Institutional Audits
        Schema::create('institutional_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('auditable_type', 100);
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index('action');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('institutional_audits');
        Schema::dropIfExists('school_calendar_events');
        DB::statement('DROP INDEX IF EXISTS uq_calendar_active_year');
        Schema::dropIfExists('school_calendars');

        DB::statement('DROP INDEX IF EXISTS uq_school_year_current');
        Schema::table('school_years', function (Blueprint $table) {
            $table->dropColumn([
                'code',
                'enrollment_start_date',
                'enrollment_end_date',
                'status',
                'is_current',
            ]);
        });

        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('grade_id');
            $table->dropConstrainedForeignId('school_shift_id');
            $table->dropColumn(['code', 'capacity']);
        });

        Schema::dropIfExists('grades');
        Schema::dropIfExists('school_shifts');
        Schema::dropIfExists('institutions');
    }
};
