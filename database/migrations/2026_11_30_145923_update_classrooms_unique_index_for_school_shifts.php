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
        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropUnique('classrooms_level_grade_section_unique');
        });

        DB::statement('CREATE UNIQUE INDEX classrooms_level_grade_section_shift_unique ON classrooms (educational_level_id, grade, section, school_shift_id) WHERE school_shift_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX classrooms_level_grade_section_noshift_unique ON classrooms (educational_level_id, grade, section) WHERE school_shift_id IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS classrooms_level_grade_section_shift_unique');
        DB::statement('DROP INDEX IF EXISTS classrooms_level_grade_section_noshift_unique');

        Schema::table('classrooms', function (Blueprint $table) {
            $table->unique(['educational_level_id', 'grade', 'section'], 'classrooms_level_grade_section_unique');
        });
    }
};
