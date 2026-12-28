<?php
namespace App\Services;

use App\Models\Letter;

class LetterSlaService
{
    /** Hours allowed per priority come from the school's letter settings (Letters → Settings). */
    public function calculateDeadline(string $priority, ?\Carbon\Carbon $receivedDate = null, ?\App\Models\School $school = null): \Carbon\Carbon
    {
        $hours = LetterSettings::for($school)->slaFor($priority);
        return ($receivedDate ?? now())->copy()->addHours($hours);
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
        // Each school chooses how often a still-overdue letter is escalated again
        return Letter::withoutSchoolScope()
            ->with(['school', 'assignedTo'])
            ->whereNotIn('status', ['responded', 'approved', 'rejected', 'archived'])
            ->where('sla_breached', true)
            ->where(function ($q) {
                $q->whereNull('escalated_at')
                  ->orWhere('escalated_at', '<=', now()->subHour());
            })
            ->get()
            ->filter(fn ($l) => ! $l->escalated_at
                || $l->escalated_at->lte(now()->subHours(LetterSettings::for($l->school)->escalateEvery())))
            ->values();
    }
}
