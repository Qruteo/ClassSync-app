<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['admin', 'superadmin', 'guru', 'siswa'])
                ->default('siswa')
                ->change();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'superadmin')->exists()) {
            throw new RuntimeException('Cannot remove the superadmin role while superadmin users exist.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['admin', 'guru', 'siswa'])
                ->default('siswa')
                ->change();
        });
    }
};
