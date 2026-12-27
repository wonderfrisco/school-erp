<?php

namespace App\Traits;

use App\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasSchoolTenant
{
    public static function bootHasSchoolTenant(): void
    {
        static::creating(function ($model) {
            if (empty($model->school_id)) {
                $id = static::resolveCurrentSchoolId();
                if ($id) {
                    $model->school_id = $id;
                }
            }
        });

        static::addGlobalScope('school', function (Builder $builder) {
            // Real Artisan commands/queue workers intentionally see all schools (see CLAUDE.md).
            // PHPUnit is also a console process, but tests must exercise real tenant isolation,
            // so the bypass excludes the 'testing' environment specifically.
            if (app()->runningInConsole() && !app()->environment('testing')) {
                return;
            }
            $user = auth()->user();
            if ($user && $user->hasRole('super_admin')) {
                return;
            }
            $schoolId = static::resolveCurrentSchoolId();
            if ($schoolId) {
                $builder->where(
                    $builder->getModel()->getTable() . '.school_id',
                    $schoolId
                );
            }
        });
    }

    /**
     * Resolve school_id using multiple fallback strategies:
     * 1. Request attributes (set by SetActiveTenant middleware)
     * 2. Authenticated user's school_id (most reliable during form POSTs)
     * Returns null for super_admin and CLI contexts.
     */
    private static function resolveCurrentSchoolId(): ?int
    {
        try {
            // Strategy 1: request attributes (set by middleware for GET requests)
            $fromRequest = request()->attributes->get('current_school_id');
            if ($fromRequest !== null) {
                return (int) $fromRequest;
            }

            // Strategy 2: directly from authenticated user across all guards (most reliable for POST)
            $user = auth()->user()
                 ?? auth('student_portal')->user()
                 ?? auth('parent_portal')->user()
                 ?? auth('alumni_portal')->user();
            if ($user && $user->school_id && !$user->hasRole('super_admin')) {
                return (int) $user->school_id;
            }
        } catch (\Throwable) {
            // No request context (CLI, tests, queue workers)
        }

        return null;
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public static function withoutSchoolScope(): Builder
    {
        return static::withoutGlobalScope('school');
    }

    public function scopeForSchool(Builder $query, int $schoolId): Builder
    {
        return $query->where($this->getTable() . '.school_id', $schoolId);
    }
}
