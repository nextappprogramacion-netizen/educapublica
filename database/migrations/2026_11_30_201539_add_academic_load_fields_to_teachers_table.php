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
        Schema::table('teachers', function (Blueprint $table) {
            if (! Schema::hasColumn('teachers', 'title')) {
                $table->string('title', 20)->nullable()->after('document_number');
            }
            if (! Schema::hasColumn('teachers', 'tutor_classroom')) {
                $table->string('tutor_classroom', 60)->nullable()->after('specialty');
            }
            if (! Schema::hasColumn('teachers', 'assigned_sections')) {
                $table->json('assigned_sections')->nullable()->after('tutor_classroom');
            }
            if (! Schema::hasColumn('teachers', 'weekly_hours')) {
                $table->unsignedSmallInteger('weekly_hours')->default(0)->after('assigned_sections');
            }
            if (! Schema::hasColumn('teachers', 'max_weekly_hours')) {
                $table->unsignedSmallInteger('max_weekly_hours')->default(30)->after('weekly_hours');
            }
            if (! Schema::hasColumn('teachers', 'siagie_status')) {
                $table->string('siagie_status', 30)->default('VALIDATED')->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['title', 'tutor_classroom', 'assigned_sections', 'weekly_hours', 'max_weekly_hours', 'siagie_status'],
                fn (string $col): bool => Schema::hasColumn('teachers', $col),
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
