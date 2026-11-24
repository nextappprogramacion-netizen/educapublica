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
        Schema::create('qr_issuance_batches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->integer('total_students')->default(0);
            $table->integer('successful_count')->default(0);
            $table->integer('failed_count')->default(0);
            $table->string('status', 30)->default('PENDING');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();

            $table->index('status');
            $table->index('created_at');
        });

        Schema::create('student_qr_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->string('status', 20)->default('ACTIVE');
            $table->timestampTz('issued_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('revocation_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['student_id', 'status']);
            $table->index('issued_at');
        });

        // Partial unique index in PostgreSQL: only one ACTIVE QR code per student
        DB::statement("CREATE UNIQUE INDEX uq_student_active_qr ON student_qr_codes (student_id) WHERE status = 'ACTIVE'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS uq_student_active_qr');
        Schema::dropIfExists('student_qr_codes');
        Schema::dropIfExists('qr_issuance_batches');
    }
};
