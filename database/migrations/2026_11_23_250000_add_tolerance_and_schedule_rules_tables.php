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
        // 1. Add configurable tolerance and unclosed departure policy to institutions
        Schema::table('institutions', function (Blueprint $table) {
            $table->integer('entry_tolerance_minutes')->default(10)->after('website');
            $table->integer('early_exit_tolerance_minutes')->default(15)->after('entry_tolerance_minutes');
            $table->string('unclosed_departure_policy', 50)->default('AUTO_RESOLVE_NEXT_DAY_ENTRY')->after('early_exit_tolerance_minutes');
        });

        // 2. Add shift-level custom tolerance overrides
        Schema::table('school_shifts', function (Blueprint $table) {
            $table->integer('custom_tolerance_minutes')->nullable()->after('end_time');
            $table->integer('custom_early_exit_tolerance_minutes')->nullable()->after('custom_tolerance_minutes');
        });

        // 3. Add schedule status, tardy metrics, and unclosed departure tracking to attendance_events
        Schema::table('attendance_events', function (Blueprint $table) {
            $table->string('schedule_status', 30)->default('ON_TIME')->after('event_type');
            $table->integer('minutes_late')->default(0)->after('schedule_status');
            $table->boolean('is_unclosed')->default(false)->after('notes');
            $table->timestampTz('unclosed_resolved_at')->nullable()->after('is_unclosed');

            $table->index('schedule_status');
            $table->index('is_unclosed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_events', function (Blueprint $table) {
            $table->dropIndex(['is_unclosed']);
            $table->dropIndex(['schedule_status']);
            $table->dropColumn(['unclosed_resolved_at', 'is_unclosed', 'minutes_late', 'schedule_status']);
        });

        Schema::table('school_shifts', function (Blueprint $table) {
            $table->dropColumn(['custom_early_exit_tolerance_minutes', 'custom_tolerance_minutes']);
        });

        Schema::table('institutions', function (Blueprint $table) {
            $table->dropColumn(['unclosed_departure_policy', 'early_exit_tolerance_minutes', 'entry_tolerance_minutes']);
        });
    }
};
