<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableSubstitution extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['date' => 'date', 'notified' => 'boolean'];

    public function slot(): BelongsTo { return $this->belongsTo(TimetableSlot::class, 'slot_id'); }
    public function originalTeacher(): BelongsTo { return $this->belongsTo(User::class, 'original_teacher_id'); }
    public function substituteTeacher(): BelongsTo { return $this->belongsTo(User::class, 'substitute_teacher_id'); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
