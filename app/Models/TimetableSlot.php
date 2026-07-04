<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TimetableSlot extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts   = ['is_block_start' => 'boolean'];

    public function period(): BelongsTo      { return $this->belongsTo(TimetablePeriod::class, 'period_id'); }
    public function class_(): BelongsTo      { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function subject(): BelongsTo     { return $this->belongsTo(Subject::class); }
    public function teacher(): BelongsTo     { return $this->belongsTo(User::class, 'teacher_id'); }
    public function room_(): BelongsTo       { return $this->belongsTo(TimetableRoom::class, 'room_id'); }
    public function term(): BelongsTo        { return $this->belongsTo(Term::class); }
    public function blockPair(): BelongsTo   { return $this->belongsTo(TimetableSlot::class, 'block_pair_id'); }
    public function substitutions(): HasMany { return $this->hasMany(TimetableSubstitution::class, 'slot_id'); }

    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];

    // ── Active days ───────────────────────────────────────────────────────

    /**
     * Returns the school's active days from settings.
     * Cache is request-scoped (cleared between requests automatically).
     * Call clearActiveDaysCache() if school settings change mid-request.
     */
    public static function activeDays(): array
    {
        static $cache = null;

        if ($cache !== null) return $cache;

        $school = function_exists('current_school') ? current_school() : null;
        if ($school) {
            $days = $school->getSetting('timetable_days');
            if ($days) {
                return $cache = is_string($days) ? json_decode($days, true) : (array) $days;
            }
        }
        return $cache = config('school-erp.timetable.days', ['monday', 'tuesday', 'wednesday', 'thursday', 'friday']);
    }

    public static function clearActiveDaysCache(): void
    {
        static $cache = null;
        $cache = null;
    }

    public static function dayLabel(string $day): string  { return ucfirst($day); }
    public static function shortDay(string $day): string  { return substr(ucfirst($day), 0, 3); }

    // ── Conflict detection ────────────────────────────────────────────────

    /**
     * Check for teacher/room double-booking before saving a slot.
     * Returns array of conflict objects, empty if clean.
     */
    public static function detectConflicts(int $periodId, string $day, ?int $teacherId, ?int $roomId, ?int $excludeSlotId = null): array
    {
        $conflicts = [];

        if ($teacherId) {
            $teacherClash = static::where('period_id', $periodId)
                ->where('day', $day)
                ->where('teacher_id', $teacherId)
                ->when($excludeSlotId, fn($q) => $q->where('id', '!=', $excludeSlotId))
                ->with(['class_', 'subject'])
                ->first();

            if ($teacherClash) {
                $conflicts[] = [
                    'type'    => 'teacher',
                    'message' => "Teacher is already assigned to {$teacherClash->class_?->name} ({$teacherClash->subject?->name}) at this time",
                    'slot'    => $teacherClash,
                ];
            }
        }

        if ($roomId) {
            $roomClash = static::where('period_id', $periodId)
                ->where('day', $day)
                ->where('room_id', $roomId)
                ->when($excludeSlotId, fn($q) => $q->where('id', '!=', $excludeSlotId))
                ->with(['class_', 'subject'])
                ->first();

            if ($roomClash) {
                $conflicts[] = [
                    'type'    => 'room',
                    'message' => "Room is already booked by {$roomClash->class_?->name} ({$roomClash->subject?->name}) at this time",
                    'slot'    => $roomClash,
                ];
            }
        }

        return $conflicts;
    }

    // ── Teacher queries ───────────────────────────────────────────────────

    public static function forTeacher(int $teacherId): \Illuminate\Database\Eloquent\Collection
    {
        return static::where('teacher_id', $teacherId)
            ->with(['period', 'class_', 'subject', 'room_'])
            ->orderBy('day')
            ->get();
    }

    /**
     * Teacher workload stats.
     * Consecutive period counting uses sort_order (not period_id diff) and
     * correctly skips reserved/break periods that sit between teaching periods.
     */
    public static function teacherWorkload(int $teacherId): array
    {
        $slots = static::forTeacher($teacherId);
        $days  = self::activeDays();

        // Load all teachable periods with sort_order for accurate consecutive counting
        $allPeriods = TimetablePeriod::teachable()
            ->ordered()
            ->get(['id', 'sort_order'])
            ->keyBy('id');

        $totalPeriods    = $slots->count();
        $totalAvailable  = $allPeriods->count() * count($days);

        $byDay          = [];
        $maxConsecutive = 0;

        foreach ($days as $day) {
            $daySlotsIds = $slots->where('day', $day)->pluck('period_id')->filter();
            $byDay[$day] = $daySlotsIds->count();

            if ($daySlotsIds->count() < 2) continue;

            // Sort by sort_order — skipping reserved periods that have no slots here
            // means we only count actual teaching slots back-to-back.
            $orderedOrders = $daySlotsIds
                ->map(fn($pid) => $allPeriods->get($pid)?->sort_order ?? 0)
                ->sort()
                ->values();

            $consecutive  = 1;
            $maxForDay    = 1;
            for ($i = 1; $i < $orderedOrders->count(); $i++) {
                // diff == 1 means truly adjacent teaching periods (no break in between)
                if (($orderedOrders[$i] - $orderedOrders[$i - 1]) === 1) {
                    $consecutive++;
                    $maxForDay = max($maxForDay, $consecutive);
                } else {
                    $consecutive = 1;
                }
            }
            $maxConsecutive = max($maxConsecutive, $maxForDay);
        }

        return [
            'total_periods'   => $totalPeriods,
            'total_available' => $totalAvailable,
            'utilization'     => $totalAvailable > 0 ? round(($totalPeriods / $totalAvailable) * 100) : 0,
            'free_periods'    => $totalAvailable - $totalPeriods,
            'by_day'          => $byDay,
            'max_consecutive' => $maxConsecutive,
            'classes_count'   => $slots->pluck('class_id')->unique()->count(),
            'subjects_count'  => $slots->pluck('subject_id')->unique()->count(),
        ];
    }

    /**
     * Eager-load assigned period counts for a collection of requirements.
     * Avoids N+1 — call once in the controller, not per-requirement.
     *
     * Returns: Collection<int, int> (subject_id => count) keyed by "classId-subjectId"
     */
    public static function assignedCountsFor(Collection $requirements): array
    {
        if ($requirements->isEmpty()) return [];

        $classIds   = $requirements->pluck('class_id')->unique();
        $subjectIds = $requirements->pluck('subject_id')->unique();

        $rows = DB::table('timetable_slots')
            ->whereIn('class_id', $classIds)
            ->whereIn('subject_id', $subjectIds)
            ->selectRaw('class_id, subject_id, COUNT(*) as cnt')
            ->groupBy('class_id', 'subject_id')
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $map[$r->class_id . '-' . $r->subject_id] = (int) $r->cnt;
        }
        return $map;
    }
}
