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
        // Checkpoints / Gates
        Schema::create('attendance_gates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->string('location', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index('is_active');
        });

        // Attendance Events (Immutable movements log)
        Schema::create('attendance_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_qr_code_id')->constrained('student_qr_codes')->restrictOnDelete();
            $table->foreignId('attendance_gate_id')->constrained('attendance_gates')->restrictOnDelete();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type', 10);
            $table->timestampTz('occurred_at');
            $table->uuid('idempotency_key')->unique();
            $table->string('source', 30)->default('SCANNER');
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->index(['student_id', 'occurred_at']);
            $table->index(['event_type', 'occurred_at']);
            $table->index(['attendance_gate_id', 'occurred_at']);
        });

        // Add check constraint for event_type in PostgreSQL
        DB::statement("ALTER TABLE attendance_events ADD CONSTRAINT chk_attendance_event_type CHECK (event_type IN ('ENTRY', 'EXIT'))");

        // Attendance Event Adjustments (Audited administrative corrections/voids)
        Schema::create('attendance_event_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_event_id')->constrained('attendance_events')->cascadeOnDelete();
            $table->string('adjustment_type', 20)->default('VOID');
            $table->text('reason');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index('created_at');
        });

        // Add check constraint for adjustment_type
        DB::statement("ALTER TABLE attendance_event_adjustments ADD CONSTRAINT chk_adjustment_type CHECK (adjustment_type IN ('VOID'))");

        // Partial unique index: an event can only be voided once
        DB::statement("CREATE UNIQUE INDEX uq_attendance_event_void ON attendance_event_adjustments (attendance_event_id) WHERE adjustment_type = 'VOID'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS uq_attendance_event_void');
        Schema::dropIfExists('attendance_event_adjustments');
        Schema::dropIfExists('attendance_events');
        Schema::dropIfExists('attendance_gates');
    }
};
