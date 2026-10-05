<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Schedules own their subject; a teacher can have multiple code/subject pairs.
    }

    public function down(): void
    {
        // Schedule subjects cannot be restored safely after synchronization.
    }
};
