<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToSchool;

class ClassRoom extends Model
{
    use BelongsToSchool, HasFactory;

    protected $table = 'classes';

    protected $fillable = [
        'name',
        'room',
        'qr_token',
        'latitude',
        'longitude',
    ];

    public function students()
    {
        return $this->belongsToMany(
            User::class,
            'student_classes',
            'class_id',
            'user_id'
        );
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'class_id');
    }
}