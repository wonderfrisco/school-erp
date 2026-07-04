<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExeatRequest extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'depart_date' => 'date',
        'return_date' => 'date',
        'actual_depart_at' => 'datetime',
        'actual_return_at' => 'datetime',
        'approved_at' => 'datetime',
        'escalated_at' => 'datetime',
        'guardian_email_opened' => 'boolean',
    ];

    public const CATEGORIES = [
        'medical' => 'Medical',
        'family' => 'Family',
        'religious' => 'Religious',
        'personal' => 'Personal',
        'school_event' => 'School Event',
    ];

    public const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'denied' => 'Denied',
        'out' => 'Out',
        'returned' => 'Returned',
        'overdue' => 'Overdue',
        'missing' => 'Missing',
    ];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function recurringParent(): BelongsTo { return $this->belongsTo(self::class, 'recurring_parent_id'); }

    public function isOverdue(): bool
    {
        if (!in_array($this->status, ['out', 'approved'])) return false;
        $returnDt = $this->return_date->copy();
        if ($this->return_time) {
            $returnDt->setTimeFromTimeString($this->return_time);
        } else {
            $returnDt->endOfDay();
        }
        return now()->gt($returnDt);
    }

    public function isMissing(): bool
    {
        if ($this->status !== 'overdue') return false;
        $returnDt = $this->return_date->copy()->endOfDay();
        return now()->diffInHours($returnDt) >= 48;
    }

    public function isUrgent(): bool
    {
        return in_array($this->urgency, ['urgent', 'emergency']);
    }

    public function daysAway(): int
    {
        return $this->depart_date->diffInDays($this->return_date);
    }

    public function wasLateReturn(): bool
    {
        if (!$this->actual_return_at || !$this->return_date) return false;
        $expected = $this->return_date->copy();
        if ($this->return_time) $expected->setTimeFromTimeString($this->return_time);
        else $expected->endOfDay();
        return $this->actual_return_at->gt($expected);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'pending' => 'amber',
            'approved' => 'blue',
            'denied' => 'red',
            'out' => 'purple',
            'returned' => 'green',
            'overdue' => 'orange',
            'missing' => 'red',
            default => 'gray',
        };
    }

    public static function termCountForStudent(int $studentId): int
    {
        $activeTerm = Term::where('is_active', true)->first();
        if (!$activeTerm) return 0;
        return static::where('student_id', $studentId)
            ->where('created_at', '>=', $activeTerm->start_date)
            ->whereNotIn('status', ['denied'])
            ->count();
    }

    public static function hasOverlap(int $studentId, string $departDate, string $returnDate, ?int $excludeId = null): bool
    {
        return static::where('student_id', $studentId)
            ->whereIn('status', ['pending', 'approved', 'out'])
            ->where('depart_date', '<=', $returnDate)
            ->where('return_date', '>=', $departDate)
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->exists();
    }

    public static function lateReturnCount(int $studentId): int
    {
        return static::where('student_id', $studentId)
            ->where('status', 'returned')
            ->whereColumn('actual_return_at', '>', \DB::raw("CONCAT(return_date, ' ', COALESCE(return_time, '23:59:59'))"))
            ->count();
    }
}
