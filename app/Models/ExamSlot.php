<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, BelongsToMany};

class ExamSlot extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['exam_date' => 'date'];

    public function schedule(): BelongsTo { return $this->belongsTo(ExamSchedule::class, 'schedule_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function room(): BelongsTo { return $this->belongsTo(TimetableRoom::class, 'room_id'); }
    public function invigilator(): BelongsTo { return $this->belongsTo(User::class, 'invigilator_id'); }
    public function classes(): BelongsToMany { return $this->belongsToMany(SchoolClass::class, 'exam_slot_classes', 'exam_slot_id', 'class_id'); }

    public function timeRange(): string
    {
        return substr($this->start_time, 0, 5) . ' – ' . substr($this->end_time, 0, 5);
    }

    public function hasClash(int $scheduleId): bool
    {
        return static::where('schedule_id', $scheduleId)
            ->where('exam_date', $this->exam_date)
            ->where('id', '!=', $this->id ?? 0)
            ->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->where('start_time', '<', $this->end_time)
                       ->where('end_time', '>', $this->start_time);
                });
            })
            ->where(function ($q) {
                if ($this->invigilator_id) {
                    $q->where('invigilator_id', $this->invigilator_id);
                }
                if ($this->room_id) {
                    $q->orWhere('room_id', $this->room_id);
                }
            })
            ->exists();
    }
}
