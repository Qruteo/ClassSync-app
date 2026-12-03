<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add nullable tenant keys so existing single-school rows remain visible.
     *
     * There is intentionally no foreign key: this application has no schools
     * table/model yet, and school IDs may be supplied by a future integration.
     */
    public function up(): void
    {
        foreach (['users', 'classes', 'schedules', 'attendances'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'school_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->unsignedBigInteger('school_id')->nullable();
                });
            }
        }

        if (! Schema::hasColumn('attendances', 'user_id')) {
            Schema::table('attendances', function (Blueprint $table): void {
                $table->unsignedBigInteger('user_id')->nullable();
            });

            DB::table('attendances')->update([
                'user_id' => DB::raw('student_id'),
            ]);
        }

        if (! Schema::hasColumn('attendances', 'attendance_date')) {
            Schema::table('attendances', function (Blueprint $table): void {
                $table->date('attendance_date')->nullable();
            });

            DB::table('attendances')
                ->whereNotNull('attendance_time')
                ->orderBy('id')
                ->each(function (object $attendance): void {
                    DB::table('attendances')
                        ->where('id', $attendance->id)
                        ->update([
                            'attendance_date' => substr((string) $attendance->attendance_time, 0, 10),
                        ]);
                });
        }

        $this->addIndex('users', ['school_id', 'role'], 'users_school_id_role_index');
        $this->addIndex('classes', ['school_id', 'name'], 'classes_school_id_name_index');
        $this->addIndex('schedules', ['school_id', 'teacher_id', 'day'], 'schedules_school_teacher_day_idx');
        $this->addIndex('schedules', ['school_id', 'class_id', 'day'], 'schedules_school_class_day_idx');
        $this->addIndex('attendances', ['school_id', 'class_session_id'], 'attendances_school_session_idx');
        $this->addIndex('attendances', ['school_id', 'student_id'], 'attendances_school_student_idx');
        $this->addIndex('attendances', ['school_id', 'user_id', 'attendance_date'], 'idx_school_user_date');
        $this->addIndex('attendances', ['school_id', 'attendance_date'], 'idx_school_date');
    }

    public function down(): void
    {
        $this->dropIndex('attendances', 'idx_school_date');
        $this->dropIndex('attendances', 'idx_school_user_date');
        $this->dropIndex('attendances', 'attendances_school_student_idx');
        $this->dropIndex('attendances', 'attendances_school_session_idx');
        $this->dropIndex('schedules', 'schedules_school_class_day_idx');
        $this->dropIndex('schedules', 'schedules_school_teacher_day_idx');
        $this->dropIndex('classes', 'classes_school_id_name_index');
        $this->dropIndex('users', 'users_school_id_role_index');

        foreach (['attendances', 'schedules', 'classes', 'users'] as $tableName) {
            if (Schema::hasColumn($tableName, 'school_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropColumn('school_id');
                });
            }
        }

        foreach (['attendance_date', 'user_id'] as $columnName) {
            if (Schema::hasColumn('attendances', $columnName)) {
                Schema::table('attendances', function (Blueprint $table) use ($columnName): void {
                    $table->dropColumn($columnName);
                });
            }
        }
    }

    /**
     * Add an index only when absent, allowing safe upgrades from partial runs.
     *
     * @param  array<int, string>  $columns
     */
    private function addIndex(string $tableName, array $columns, string $indexName): void
    {
        if (Schema::hasIndex($tableName, $indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName): void {
            $table->index($columns, $indexName);
        });
    }

    private function dropIndex(string $tableName, string $indexName): void
    {
        if (! Schema::hasIndex($tableName, $indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
            $table->dropIndex($indexName);
        });
    }
};
