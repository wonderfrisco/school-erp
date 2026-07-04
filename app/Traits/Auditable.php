<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            $model->logAudit('created', null, $model->getAuditableAttributes());
        });

        static::updated(function ($model) {
            $dirty = $model->getDirty();
            if (empty($dirty)) return;

            $old = collect($model->getOriginal())->only(array_keys($dirty))->toArray();
            $new = collect($dirty)->toArray();

            // Skip if only timestamps changed
            $meaningfulChanges = array_diff(array_keys($dirty), ['updated_at', 'created_at']);
            if (empty($meaningfulChanges)) return;

            $model->logAudit('updated', $old, $new);
        });

        static::deleted(function ($model) {
            $model->logAudit('deleted', $model->getAuditableAttributes(), null);
        });
    }

    protected function logAudit(string $event, ?array $old, ?array $new): void
    {
        try {
            $tableName = $this->getTable();
            $action = $tableName . '.' . $event;

            $schoolId = Auth::user()?->school_id
                ?? ($this->getAttribute('school_id') ?? null);

            AuditLog::withoutGlobalScope('school')->create([
                'school_id'   => $schoolId,
                'user_id'     => Auth::id(),
                'action'      => $action,
                'model_type'  => get_class($this),
                'model_id'    => $this->getKey(),
                'old_values'  => $old,
                'new_values'  => $new,
                'description' => $this->getAuditDescription($event),
                'ip_address'  => request()?->ip(),
                'user_agent'  => request()?->userAgent(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Auditable trait failed: ' . $e->getMessage());
        }
    }

    protected function getAuditDescription(string $event): string
    {
        $model = class_basename($this);
        $user = Auth::user()?->name ?? 'System';
        $identifier = $this->getAttribute('name')
            ?? $this->getAttribute('title')
            ?? $this->getAttribute('full_name')
            ?? $this->getAttribute('receipt_number')
            ?? "#{$this->getKey()}";

        return "{$user} {$event} {$model} '{$identifier}'";
    }

    protected function getAuditableAttributes(): array
    {
        $hidden = array_merge($this->getHidden(), ['password', 'remember_token']);
        return collect($this->getAttributes())
            ->except($hidden)
            ->except(['updated_at', 'created_at'])
            ->toArray();
    }

    protected static function getAuditExclude(): array
    {
        return property_exists(static::class, 'auditExclude')
            ? static::$auditExclude
            : [];
    }
}
