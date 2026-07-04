<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class LmsLiveClass extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['scheduled_at' => 'datetime'];

    public const PLATFORMS = ['jitsi' => 'Jitsi Meet (Free)', 'zoom' => 'Zoom', 'google_meet' => 'Google Meet', 'teams' => 'Microsoft Teams', 'custom' => 'Custom URL'];

    public function course(): BelongsTo { return $this->belongsTo(LmsCourse::class, 'course_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function attendance(): HasMany { return $this->hasMany(LmsLiveAttendance::class, 'live_class_id'); }

    public function isUpcoming(): bool { return $this->scheduled_at->isFuture(); }
    public function isLive(): bool { return $this->status === 'live' || ($this->scheduled_at->isPast() && $this->scheduled_at->addMinutes($this->duration_minutes)->isFuture()); }

    public function generateJitsiUrl(): string
    {
        $room = 'school-erp-' . $this->id . '-' . \Illuminate\Support\Str::slug($this->title);
        return 'https://meet.jit.si/' . $room;
    }
}
