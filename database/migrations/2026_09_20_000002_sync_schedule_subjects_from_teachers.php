<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('teachers')
            ->whereNotNull('subject_id')
            ->get(['id', 'subject_id'])
            ->each(function (object $teacher): void {
                DB::table('schedules')
                    ->where('teacher_id', $teacher->id)
                    ->update(['subject_id' => $teacher->subject_id]);
            });
    }

    public function down(): void
    {
        // Schedule subjects cannot be restored safely after synchronization.
    }
};
