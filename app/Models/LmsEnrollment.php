<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsEnrollment extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['enrolled_at' => 'datetime', 'completed_at' => 'datetime'];

    public function course(): BelongsTo { return $this->belongsTo(LmsCourse::class, 'course_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
