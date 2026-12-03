<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ClassSession extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope('school', function (Builder $query): void {
            $user = Auth::user();

            if (! $user || in_array(
                strtolower((string) $user->getAttribute('role')),
                ['superadmin', 'super_admin'],
                true
            )) {
                return;
            }

            $query->whereHas('schedule')
                ->whereHas('teacher.user');
        });
    }

    protected $table = 'class_sessions';

    protected $fillable = [
        'schedule_id',
        'teacher_id',
        'session_date',
        'start_time',
        'end_time',
        'expires_at',
        'material',
        'notes',
        'status',
    ];

    protected $casts = [
        'session_date' => 'date',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'expires_at' => 'datetime',
    ];

    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'class_session_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'ongoing'
            && $this->expires_at
            && now()->lt($this->expires_at);
    }
}
