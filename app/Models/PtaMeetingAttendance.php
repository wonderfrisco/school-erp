<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PtaMeetingAttendance extends Model
{
    protected $table = 'pta_meeting_attendance';
    protected $guarded = ['id'];
    protected $casts = ['attended' => 'boolean', 'checked_in_at' => 'datetime', 'rsvp_responded_at' => 'datetime'];

    /** How a parent was checked in. */
    public const METHODS = ['staff' => 'At the gate', 'qr' => 'QR scan', 'self' => 'Self check-in', 'bulk' => 'Marked in bulk'];

    /** How a parent came onto the list (null = invited by the meeting's groups). */
    public const SOURCES = ['walk_in' => 'Walk-in', 'added' => 'Added by hand'];

    public function meeting(): BelongsTo { return $this->belongsTo(PtaMeeting::class, 'meeting_id'); }
    public function member(): BelongsTo { return $this->belongsTo(PtaMember::class, 'member_id'); }
    public function checker(): BelongsTo { return $this->belongsTo(User::class, 'checked_in_by'); }

    /** Letters and digits that can't be mistaken for each other when read aloud or typed. */
    public static function newToken(): string
    {
        do {
            $token = substr(str_shuffle(str_repeat('ABCDEFGHJKLMNPQRSTUVWXYZ23456789', 4)), 0, 8);
        } while (static::where('token', $token)->exists());

        return $token;
    }

    /** Give every row of a meeting a personal token (for QR codes and RSVP links). */
    public static function ensureTokens(int $meetingId): void
    {
        static::where('meeting_id', $meetingId)->whereNull('token')->select('id')->chunkById(500, function ($rows) {
            foreach ($rows as $row) {
                static::whereKey($row->id)->update(['token' => static::newToken()]);
            }
        });
    }

    public function isLate(): bool
    {
        if (! $this->checked_in_at || ! $this->meeting) {
            return false;
        }
        $start = $this->meeting->startsAt();

        return $this->checked_in_at->gt($start->copy()->addMinutes(PtaMeeting::LATE_AFTER_MINUTES));
    }

    public function inviteUrl(): string
    {
        return route('pta.invite', $this->token);
    }
}
