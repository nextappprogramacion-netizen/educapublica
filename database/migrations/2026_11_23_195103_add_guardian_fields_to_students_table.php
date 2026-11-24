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
        Schema::table('students', function (Blueprint $table) {
            $table->string('guardian_name', 150)->nullable()->after('email');
            $table->string('guardian_relationship', 50)->nullable()->after('guardian_name');
            $table->string('guardian_phone', 30)->nullable()->after('guardian_relationship');
            $table->string('guardian_document_number', 20)->nullable()->after('guardian_phone');
            $table->string('guardian_email', 150)->nullable()->after('guardian_document_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'guardian_name',
                'guardian_relationship',
                'guardian_phone',
                'guardian_document_number',
                'guardian_email',
            ]);
        });
    }
};
