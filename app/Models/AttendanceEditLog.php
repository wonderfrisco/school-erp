<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceEditLog extends Model
{
    public $timestamps    = false;
    public $updatable     = false;

    protected $guarded = ['id'];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function attendance(): BelongsTo { return $this->belongsTo(Attendance::class); }
    public function changedBy(): BelongsTo  { return $this->belongsTo(User::class, 'changed_by'); }
}
