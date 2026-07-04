<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne};

class LmsLesson extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_published' => 'boolean', 'is_free_preview' => 'boolean'];

    public const TYPES = ['text' => 'Text/Article', 'video' => 'Video', 'pdf' => 'PDF Document', 'audio' => 'Audio', 'link' => 'External Link', 'slides' => 'Slides'];

    public function module(): BelongsTo { return $this->belongsTo(LmsModule::class, 'module_id'); }
    public function attachments(): HasMany { return $this->hasMany(LmsLessonAttachment::class, 'lesson_id'); }
    public function progress(): HasMany { return $this->hasMany(LmsLessonProgress::class, 'lesson_id'); }

    public function studentProgress(int $studentId): ?LmsLessonProgress
    {
        return $this->progress()->where('student_id', $studentId)->first();
    }

    public function typeIcon(): string
    {
        return match ($this->type) {
            'video'  => 'M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            'pdf'    => 'M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z',
            'audio'  => 'M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2z',
            'link'   => 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1',
            'slides' => 'M7 21h10a2 2 0 002-2V9l-7-7H7a2 2 0 00-2 2v14a2 2 0 002 2z M11 3v6h6',
            default  => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        };
    }
}
