<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement("
            ALTER TABLE `attendances`
            MODIFY COLUMN `status`
            ENUM('present', 'late', 'absent', 'hadir', 'terlambat', 'izin', 'sakit', 'alfa')
            NOT NULL DEFAULT 'hadir'
        ");
    }

    public function down(): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement("
            ALTER TABLE `attendances`
            MODIFY COLUMN `status`
            ENUM('present', 'late', 'absent', 'hadir', 'izin', 'sakit', 'alfa')
            NOT NULL DEFAULT 'hadir'
        ");
    }
};
