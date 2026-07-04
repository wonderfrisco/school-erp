<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsLessonAttachment extends Model
{
    protected $guarded = ['id'];

    public function lesson(): BelongsTo { return $this->belongsTo(LmsLesson::class, 'lesson_id'); }

    public function sizeFormatted(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
        if ($bytes >= 1024) return round($bytes / 1024) . ' KB';
        return $bytes . ' B';
    }
}
