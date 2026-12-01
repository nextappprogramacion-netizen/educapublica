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
        Schema::table('educational_levels', function (Blueprint $table): void {
            $table->foreignId('coordinator_teacher_id')
                ->nullable()
                ->after('description')
                ->constrained('teachers')
                ->nullOnDelete();
            $table->string('coordinator_name', 150)->nullable()->after('coordinator_teacher_id');
            $table->string('coordinator_email', 150)->nullable()->after('coordinator_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('educational_levels', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('coordinator_teacher_id');
            $table->dropColumn(['coordinator_name', 'coordinator_email']);
        });
    }
};
