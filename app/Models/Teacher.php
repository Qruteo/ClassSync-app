<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'teacher_code',
        'subject_id',
    ];

    /**
     * Get array of teacher codes (e.g. ['AD', 'AS'])
     */
    public function getCodesAttribute(): array
    {
        if (empty($this->teacher_code)) {
            return [];
        }

        $codes = preg_split('/[\s,\/]+/', $this->teacher_code, -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_unique(array_map('strtoupper', $codes)));
    }

    /**
     * Check if teacher has a specific code
     */
    public function hasCode(string $code): bool
    {
        return in_array(strtoupper(trim($code)), $this->codes, true);
    }

    /**
     * Normalize teacher codes string into comma-separated uppercase string (e.g. "AD, AS")
     */
    public static function normalizeCodes(?string $input): string
    {
        if (empty($input)) {
            return '';
        }

        $parts = preg_split('/[\s,\/]+/', $input, -1, PREG_SPLIT_NO_EMPTY);
        $unique = array_values(array_unique(array_map('strtoupper', $parts)));
        return implode(', ', $unique);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'teacher_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function classSessions()
    {
        return $this->hasMany(ClassSession::class, 'teacher_id');
    }
}