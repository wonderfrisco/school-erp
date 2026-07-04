<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PtaMeetingAttendance extends Model
{
    protected $table = 'pta_meeting_attendance';
    protected $guarded = ['id'];
    protected $casts = ['attended' => 'boolean', 'checked_in_at' => 'datetime'];

    public function meeting(): BelongsTo { return $this->belongsTo(PtaMeeting::class, 'meeting_id'); }
    public function member(): BelongsTo { return $this->belongsTo(PtaMember::class, 'member_id'); }
}
