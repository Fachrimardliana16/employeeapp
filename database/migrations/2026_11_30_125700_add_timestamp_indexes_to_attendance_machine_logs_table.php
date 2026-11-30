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
        Schema::table('attendance_machine_logs', function (Blueprint $table) {
            $table->index('timestamp', 'aml_timestamp_idx');
            $table->index(['attendance_machine_id', 'timestamp'], 'aml_machine_timestamp_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_machine_logs', function (Blueprint $table) {
            $table->dropIndex('aml_timestamp_idx');
            $table->dropIndex('aml_machine_timestamp_idx');
        });
    }
};
