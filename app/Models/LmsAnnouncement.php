<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsAnnouncement extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['notify_students' => 'boolean'];

    public function course(): BelongsTo { return $this->belongsTo(LmsCourse::class, 'course_id'); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
}
