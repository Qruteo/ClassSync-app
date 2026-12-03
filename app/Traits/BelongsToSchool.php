<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToSchool
{
    protected static function bootBelongsToSchool(): void
    {
        static::addGlobalScope('school', function (Builder $query): void {
            $guard = Auth::guard();

            if ($query->getModel() instanceof User && ! $guard->hasUser()) {
                return;
            }

            $user = $guard->user();

            if (! $user || static::isSchoolAdministrator($user)) {
                return;
            }

            $schoolId = $user->getAttribute('school_id');
            $column = $query->getModel()->qualifyColumn('school_id');

            if ($schoolId === null) {
                $query->whereNull($column);

                return;
            }

            $query->where($column, $schoolId);
        });

        static::creating(function (Model $model): void {
            $user = Auth::user();

            if ($user && ! static::isSchoolAdministrator($user)) {
                $model->setAttribute('school_id', $user->getAttribute('school_id'));
            }
        });
    }

    protected static function isSchoolAdministrator(object $user): bool
    {
        return in_array(
            strtolower((string) $user->getAttribute('role')),
            ['superadmin', 'super_admin'],
            true
        );
    }
}
