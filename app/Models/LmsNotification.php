<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsNotification extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_read' => 'boolean'];

    public function course(): BelongsTo { return $this->belongsTo(LmsCourse::class, 'course_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }

    public static function notify(int $courseId, int $studentId, string $type, string $title, ?string $message = null, ?string $link = null): self
    {
        return static::create([
            'course_id'  => $courseId,
            'student_id' => $studentId,
            'type'       => $type,
            'title'      => $title,
            'message'    => $message,
            'link'       => $link,
        ]);
    }

    public static function notifyAll(int $courseId, string $type, string $title, ?string $message = null, ?string $link = null): int
    {
        $studentIds = LmsEnrollment::where('course_id', $courseId)->where('status', 'active')->pluck('student_id');
        $count = 0;
        foreach ($studentIds as $sid) {
            static::create(['course_id' => $courseId, 'student_id' => $sid, 'type' => $type, 'title' => $title, 'message' => $message, 'link' => $link]);
            $count++;
        }
        return $count;
    }
}
