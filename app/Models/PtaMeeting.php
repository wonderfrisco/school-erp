<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class PtaMeeting extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['meeting_date' => 'date', 'agenda' => 'array', 'quorum_met' => 'boolean', 'auto_reminders' => 'boolean', 'reminders_sent' => 'array', 'audience' => 'array', 'edit_log' => 'array'];

    /** Arriving this many minutes after the start counts as late. */
    public const LATE_AFTER_MINUTES = 15;

    /** Scheduled reminders: key => days before the meeting (0 = the morning of). */
    public const REMINDER_STAGES = ['7d' => 7, '2d' => 2, 'day' => 0];

    public const TYPES = ['general' => 'General', 'emergency' => 'Emergency', 'executive' => 'Executive', 'committee' => 'Committee'];

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function attendances(): HasMany { return $this->hasMany(PtaMeetingAttendance::class, 'meeting_id'); }
    public function resolutions(): HasMany { return $this->hasMany(PtaResolution::class, 'meeting_id'); }

    /** Whether its details can still change (not once it has been held or called off). */
    public function isEditable(): bool
    {
        return ! in_array($this->status, ['completed', 'cancelled'], true);
    }

    /** Whether this meeting invites everyone rather than chosen groups. */
    public function invitesEveryone(): bool
    {
        return empty($this->audience);
    }

    /**
     * Whether quorum counts every active PTA member rather than the parents
     * invited. Set under PTA → Settings; General meetings that invite
     * everyone always count every member.
     */
    public function quorumCountsAllMembers(): bool
    {
        $school = current_school()?->id === $this->school_id ? current_school() : School::withoutGlobalScopes()->find($this->school_id);
        $base = $school?->ptaQuorumBase() ?? 'general_all';

        return $this->invitesEveryone() || ($base === 'general_all' && $this->type === 'general');
    }

    public function attendedCount(): int { return $this->attendances()->where('attended', true)->count(); }
    public function rsvpYes(): int { return $this->attendances()->where('rsvp_status', 'yes')->count(); }

    public function startsAt(): \Illuminate\Support\Carbon
    {
        return $this->meeting_date->copy()->setTimeFromTimeString((string) $this->start_time);
    }

    /** When a parent who checks in counts as late (PTA → Settings → Meeting fines). */
    public function lateAt(): \Illuminate\Support\Carbon
    {
        $school = current_school();
        $school = $school && $school->id === $this->school_id ? $school : School::find($this->school_id);

        return $this->startsAt()->addMinutes($school?->ptaLateAfter() ?? self::LATE_AFTER_MINUTES);
    }

    public function endsAt(): \Illuminate\Support\Carbon
    {
        return $this->end_time
            ? $this->meeting_date->copy()->setTimeFromTimeString((string) $this->end_time)
            : $this->startsAt()->addHours(3);
    }

    /** Check-in is open from two hours before the start until the end of the meeting day. */
    public function checkInOpen(): bool
    {
        return ! in_array($this->status, ['completed', 'cancelled'], true)
            && now()->between($this->startsAt()->subHours(2), $this->meeting_date->copy()->endOfDay());
    }

    /** The token on the self check-in poster at the venue. */
    public function ensureCheckinToken(): string
    {
        if (! $this->checkin_token) {
            $this->update(['checkin_token' => \Illuminate\Support\Str::random(24)]);
        }

        return $this->checkin_token;
    }

    /** @return list<string> agenda items, one per line */
    public function agendaItems(): array
    {
        return array_values(array_filter(array_map('trim', (array) ($this->agenda ?? []))));
    }

    public function timeRange(): string
    {
        $s = substr($this->start_time, 0, 5);
        $e = $this->end_time ? substr($this->end_time, 0, 5) : '';
        return $e ? "{$s} – {$e}" : $s;
    }
}
