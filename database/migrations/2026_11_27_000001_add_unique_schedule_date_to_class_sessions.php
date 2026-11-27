<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('class_sessions')
            ->select('schedule_id', 'session_date')
            ->selectRaw('COUNT(*) as session_count')
            ->groupBy('schedule_id', 'session_date')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($duplicates->isNotEmpty()) {
            $pairs = $duplicates
                ->map(fn (object $duplicate): string => sprintf(
                    'schedule_id=%s, session_date=%s (%s records)',
                    $duplicate->schedule_id,
                    $duplicate->session_date,
                    $duplicate->session_count
                ))
                ->implode('; ');

            throw new \RuntimeException(
                'Cannot add unique class_sessions(schedule_id, session_date): duplicate pairs already exist. '
                . 'Resolve them manually without deleting session or attendance data, then rerun the migration. '
                . 'Duplicates: ' . $pairs
            );
        }

        Schema::table('class_sessions', function (Blueprint $table): void {
            $table->unique(
                ['schedule_id', 'session_date'],
                'class_sessions_schedule_date_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table): void {
            $table->dropUnique('class_sessions_schedule_date_unique');
        });
    }
};
