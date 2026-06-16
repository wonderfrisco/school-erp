<?php
namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\{Auth, Log};

class AuditService
{
    public function log(
        string  $action,
        ?Model  $model      = null,
        ?array  $oldValues  = null,
        ?array  $newValues  = null,
        ?string $description = null
    ): void {
        try {
            // Resolve school_id safely — don't use helper which may fail outside middleware
            $schoolId = request()->attributes->get('current_school_id')
                     ?? Auth::user()?->school_id
                     ?? null;

            AuditLog::withoutGlobalScope('school')->create([
                'school_id'   => $schoolId,
                'user_id'     => Auth::id(),
                'action'      => $action,
                'model_type'  => $model ? get_class($model) : null,
                'model_id'    => $model?->getKey(),
                'old_values'  => $oldValues,
                'new_values'  => $newValues,
                'description' => $description,
                'ip_address'  => request()->ip(),
                'user_agent'  => request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Audit logging must never break the main request
            Log::warning('AuditService failed: ' . $e->getMessage());
        }
    }
}
