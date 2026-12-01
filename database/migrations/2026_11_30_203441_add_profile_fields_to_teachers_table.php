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
            if (! Schema::hasColumn('teachers', 'plaza_code')) {
                $table->string('plaza_code', 60)->nullable()->after('code');
            }
            if (! Schema::hasColumn('teachers', 'sub_specialty')) {
                $table->string('sub_specialty', 150)->nullable()->after('specialty');
            }
            if (! Schema::hasColumn('teachers', 'non_teaching_hours')) {
                $table->unsignedSmallInteger('non_teaching_hours')->default(6)->after('max_weekly_hours');
            }
            if (! Schema::hasColumn('teachers', 'cppe_number')) {
                $table->string('cppe_number', 40)->nullable()->after('contract_type');
            }
            if (! Schema::hasColumn('teachers', 'cppe_enabled')) {
                $table->boolean('cppe_enabled')->default(true)->after('cppe_number');
            }
            if (! Schema::hasColumn('teachers', 'photo_path')) {
                $table->string('photo_path', 255)->nullable()->after('email');
            }
            if (! Schema::hasColumn('teachers', 'workflow_stage')) {
                $table->string('workflow_stage', 30)->default('ACTIVE')->after('status');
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
                ['plaza_code', 'sub_specialty', 'non_teaching_hours', 'cppe_number', 'cppe_enabled', 'photo_path', 'workflow_stage'],
                fn (string $col): bool => Schema::hasColumn('teachers', $col),
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
