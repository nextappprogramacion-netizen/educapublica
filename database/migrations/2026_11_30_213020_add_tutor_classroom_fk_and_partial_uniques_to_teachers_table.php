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
        Schema::table('teachers', function (Blueprint $table) {
            if (! Schema::hasColumn('teachers', 'tutor_classroom_id')) {
                $table->foreignId('tutor_classroom_id')
                    ->nullable()
                    ->after('tutor_classroom')
                    ->constrained('classrooms')
                    ->nullOnDelete();
            }
        });

        $driver = Schema::getConnection()->getDriverName();

        if (in_array($driver, ['pgsql', 'sqlite'], true)) {
            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE teachers DROP CONSTRAINT IF EXISTS teachers_code_unique');
                DB::statement('ALTER TABLE teachers DROP CONSTRAINT IF EXISTS teachers_document_number_unique');
                DB::statement('DROP INDEX IF EXISTS teachers_code_unique');
                DB::statement('DROP INDEX IF EXISTS teachers_document_number_unique');
            } else {
                DB::statement('DROP INDEX IF EXISTS teachers_code_unique');
                DB::statement('DROP INDEX IF EXISTS teachers_document_number_unique');
            }

            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS teachers_code_active_unique ON teachers (code) WHERE deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS teachers_document_number_active_unique ON teachers (document_number) WHERE document_number IS NOT NULL AND deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS teachers_tutor_classroom_active_unique ON teachers (tutor_classroom_id) WHERE tutor_classroom_id IS NOT NULL AND deleted_at IS NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (in_array($driver, ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS teachers_code_active_unique');
            DB::statement('DROP INDEX IF EXISTS teachers_document_number_active_unique');
            DB::statement('DROP INDEX IF EXISTS teachers_tutor_classroom_active_unique');
        }

        Schema::table('teachers', function (Blueprint $table) {
            if (Schema::hasColumn('teachers', 'tutor_classroom_id')) {
                $table->dropConstrainedForeignId('tutor_classroom_id');
            }
        });
    }
};
