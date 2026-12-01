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
        if (! Schema::hasColumn('classrooms', 'schedule')) {
            Schema::table('classrooms', function (Blueprint $table) {
                $table->json('schedule')->nullable()->after('co_tutor');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('classrooms', 'schedule')) {
            Schema::table('classrooms', function (Blueprint $table) {
                $table->dropColumn('schedule');
            });
        }
    }
};
