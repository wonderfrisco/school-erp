<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class PtaMeeting extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['meeting_date' => 'date', 'agenda' => 'array', 'quorum_met' => 'boolean'];

    public const TYPES = ['general' => 'General', 'emergency' => 'Emergency', 'executive' => 'Executive', 'committee' => 'Committee'];

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function attendances(): HasMany { return $this->hasMany(PtaMeetingAttendance::class, 'meeting_id'); }
    public function resolutions(): HasMany { return $this->hasMany(PtaResolution::class, 'meeting_id'); }

    public function attendedCount(): int { return $this->attendances()->where('attended', true)->count(); }
    public function rsvpYes(): int { return $this->attendances()->where('rsvp_status', 'yes')->count(); }

    public function timeRange(): string
    {
        $s = substr($this->start_time, 0, 5);
        $e = $this->end_time ? substr($this->end_time, 0, 5) : '';
        return $e ? "{$s} – {$e}" : $s;
    }
}
