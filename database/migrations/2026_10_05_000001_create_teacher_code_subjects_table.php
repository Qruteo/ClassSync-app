<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_code_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->string('code')->unique();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['teacher_id', 'subject_id']);
        });

        DB::table('teachers')->orderBy('id')->get()->each(function (object $teacher): void {
            $codes = preg_split('/[\s,\/]+/', strtoupper(trim($teacher->teacher_code)), -1, PREG_SPLIT_NO_EMPTY);

            $codes = array_values(array_unique($codes));
            foreach ($codes as $index => $code) {
                DB::table('teacher_code_subjects')->insert([
                    'teacher_id' => $teacher->id,
                    'code' => $code,
                    'subject_id' => count($codes) === 1 && $index === 0 ? $teacher->subject_id : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_code_subjects');
    }
};
