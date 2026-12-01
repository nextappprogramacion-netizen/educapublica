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
            if (! Schema::hasColumn('teachers', 'teaching_assignments')) {
                $table->json('teaching_assignments')->nullable()->after('assigned_sections');
            }
            if (! Schema::hasColumn('teachers', 'profile_data')) {
                $table->json('profile_data')->nullable()->after('notes');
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
                ['teaching_assignments', 'profile_data'],
                fn (string $col): bool => Schema::hasColumn('teachers', $col),
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
