<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->index('session_date', 'class_sessions_session_date_index');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->index(['class_id', 'day'], 'schedules_class_day_index');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->unique(
                ['class_session_id', 'student_id'],
                'attendances_session_student_unique'
            );
            $table->index('status', 'attendances_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_session_student_unique');
            $table->dropIndex('attendances_status_index');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex('schedules_class_day_index');
        });

        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropIndex('class_sessions_session_date_index');
        });
    }
};
