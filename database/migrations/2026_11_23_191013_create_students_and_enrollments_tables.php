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
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('document_type', 10)->nullable();
            $table->string('document_number', 20)->nullable()->index();
            $table->string('first_name', 100);
            $table->string('last_name', 150);
            $table->date('birth_date')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('status', 20)->default('ACTIVE')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['last_name', 'first_name']);
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->foreignId('school_year_id')->constrained('school_years')->restrictOnDelete();
            $table->string('status', 20)->default('ACTIVE')->index();
            $table->date('enrolled_at');
            $table->date('withdrawn_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'school_year_id']);
            $table->index(['classroom_id', 'school_year_id']);
        });

        // Partial unique index in PostgreSQL for active enrollments
        DB::statement("CREATE UNIQUE INDEX unique_student_active_enrollment_per_year ON student_enrollments (student_id, school_year_id) WHERE status = 'ACTIVE'");

        Schema::create('student_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('previous_status', 20);
            $table->string('new_status', 20);
            $table->text('reason');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('student_import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('original_filename', 255);
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('rejected_rows')->default(0);
            $table->string('status', 30)->default('PENDING')->index();
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('errors_data')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_import_batches');
        Schema::dropIfExists('student_status_logs');
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS unique_student_active_enrollment_per_year');
        }
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('students');
    }
};
