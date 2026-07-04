<?php
namespace App\Services;

use App\Models\Letter;

class LetterSlaService
{
    // Default SLA hours per priority (can later be made per-school settings)
    private const DEFAULTS = [
        'urgent' => 24,
        'high'   => 72,
        'normal' => 120,   // 5 business days
        'low'    => 240,
    ];

    public function calculateDeadline(string $priority, ?\Carbon\Carbon $receivedDate = null): \Carbon\Carbon
    {
        $hours = self::DEFAULTS[$priority] ?? 120;
        return ($receivedDate ?? now())->addHours($hours);
    }

    /**
     * Mark all breached letters as sla_breached = true.
     * Returns count updated.
     */
    public function flagBreaches(): int
    {
        return Letter::withoutSchoolScope()
            ->whereNotIn('status', ['responded', 'approved', 'rejected', 'archived'])
            ->where('sla_breached', false)
            ->where('sla_deadline', '<=', now())
            ->whereNotNull('sla_deadline')
            ->update(['sla_breached' => true]);
    }

    /**
     * Return letters that need escalation:
     * - SLA breached, not yet escalated, not closed
     * - OR last escalated more than 24h ago and still open
     */
    public function getLettersForEscalation(): \Illuminate\Database\Eloquent\Collection
    {
        return Letter::withoutSchoolScope()
            ->with(['school', 'assignedTo'])
            ->whereNotIn('status', ['responded', 'approved', 'rejected', 'archived'])
            ->where('sla_breached', true)
            ->where(function ($q) {
                $q->whereNull('escalated_at')
                  ->orWhere('escalated_at', '<=', now()->subHours(24));
            })
            ->get();
    }
}
