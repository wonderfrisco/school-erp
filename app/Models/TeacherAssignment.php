<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherAssignment extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['is_class_teacher' => 'boolean'];

    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }
    public function class_(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function preferredRoom(): BelongsTo { return $this->belongsTo(TimetableRoom::class, 'preferred_room_id'); }

    public function assignedPeriods(): int
    {
        return TimetableSlot::where('teacher_id', $this->teacher_id)
            ->where('class_id', $this->class_id)
            ->where('subject_id', $this->subject_id)
            ->count();
    }

    public static function teacherLoad(int $teacherId): array
    {
        $assignments = static::where('teacher_id', $teacherId)->with(['class_', 'subject'])->get();
        $totalRequired = $assignments->sum('periods_per_week');
        $totalAssigned = $assignments->sum(fn($a) => $a->assignedPeriods());
        $teacher = User::find($teacherId);
        $maxWeekly = $teacher?->max_weekly_periods ?? 30;

        return [
            'total_required'  => $totalRequired,
            'total_assigned'  => $totalAssigned,
            'max_weekly'      => $maxWeekly,
            'load_pct'        => $maxWeekly > 0 ? round($totalRequired / $maxWeekly * 100) : 0,
            'classes_count'   => $assignments->pluck('class_id')->unique()->count(),
            'subjects_count'  => $assignments->pluck('subject_id')->unique()->count(),
            'is_overloaded'   => $totalRequired > $maxWeekly,
            'is_class_teacher'=> $assignments->contains('is_class_teacher', true),
        ];
    }
}
