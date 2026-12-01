<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('teachers')) {
            Schema::create('teachers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('document_type', 20)->default('DNI');
                $table->string('document_number', 30)->nullable()->unique();
                $table->string('first_name', 100);
                $table->string('last_name', 100);
                $table->string('specialty', 120)->nullable();
                $table->foreignId('educational_level_id')->nullable()->constrained('educational_levels')->nullOnDelete();
                $table->foreignId('school_shift_id')->nullable()->constrained('school_shifts')->nullOnDelete();
                $table->string('contract_type', 30)->default('CONTRATADO');
                $table->string('phone', 30)->nullable();
                $table->string('email', 150)->nullable();
                $table->date('hire_date')->nullable();
                $table->string('status', 20)->default('ACTIVE')->index();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['last_name', 'first_name']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
