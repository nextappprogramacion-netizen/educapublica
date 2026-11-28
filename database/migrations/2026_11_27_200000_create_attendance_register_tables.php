<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('attendance_event_id')->nullable()->constrained('attendance_events')->nullOnDelete();
            $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
            $table->date('incident_date');
            $table->string('incident_type', 40);
            $table->string('status', 20)->default('OPEN');
            $table->text('description');
            $table->text('resolution_notes')->nullable();
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampsTz();

            $table->index(['student_id', 'incident_date']);
            $table->index(['status', 'incident_date']);
            $table->index(['incident_type', 'status']);
            $table->index(['school_year_id', 'incident_date']);
        });

        Schema::create('attendance_justifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('justification_type', 40);
            $table->string('reason', 255);
            $table->text('description')->nullable();
            $table->string('document_path', 500)->nullable();
            $table->string('document_name', 255)->nullable();
            $table->string('document_mime', 100)->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestampsTz();

            $table->index(['student_id', 'start_date', 'end_date']);
            $table->index(['status', 'start_date']);
            $table->index(['school_year_id', 'status']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE attendance_incidents ADD CONSTRAINT chk_attendance_incident_status CHECK (status IN ('OPEN', 'UNDER_REVIEW', 'RESOLVED', 'DISMISSED'))");
            DB::statement("ALTER TABLE attendance_justifications ADD CONSTRAINT chk_attendance_justification_status CHECK (status IN ('PENDING', 'APPROVED', 'REJECTED'))");
            DB::statement('ALTER TABLE attendance_justifications ADD CONSTRAINT chk_attendance_justification_dates CHECK (end_date >= start_date)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_justifications');
        Schema::dropIfExists('attendance_incidents');
    }
};
