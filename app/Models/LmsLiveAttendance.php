<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsLiveAttendance extends Model
{
    protected $table = 'lms_live_attendance';
    protected $guarded = ['id'];
    protected $casts = ['joined_at' => 'datetime', 'left_at' => 'datetime'];

    public function liveClass(): BelongsTo { return $this->belongsTo(LmsLiveClass::class, 'live_class_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
