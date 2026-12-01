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
        if (! Schema::hasColumn('classrooms', 'status')) {
            Schema::table('classrooms', function (Blueprint $table) {
                $table->string('status', 20)->default('ACTIVE')->after('is_active')->index();
            });
        }

        DB::table('classrooms')
            ->where('is_active', false)
            ->update(['status' => 'CLOSED']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('classrooms', 'status')) {
            Schema::table('classrooms', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};
