<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{TimetableBatchJob, TimetablePeriod, TimetableSlot, TimetableRoom, TimetableSubjectRequirement, TimetableSubstitution, TimetableVersion, TeacherAssignment, ExamSchedule, ExamSlot, SchoolClass, Subject, User};
use App\Notifications\TimetableChangeNotification;
use App\Services\{TimetableService, TeachingAssignmentService, TimetableValidationService};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TimetableController extends Controller
{
    public function __construct(private TimetableService $service, private TeachingAssignmentService $assignmentService, private \App\Services\AuditService $audit) {}

    private function activeTermId(): ?int
    {
        return \App\Models\Term::where('is_active', true)->value('id');
    }

    // ── Main grid view ───────────────────────────────────────────────
    public function index(Request $request): View
    {
        $this->authorize('view_timetable');
        $classes  = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $classId  = $request->class_id ?? $classes->first()?->id;
        $periods  = TimetablePeriod::where('is_active', true)->orderBy('sort_order')->get();
        $days     = TimetableSlot::activeDays();

        $termId = $this->activeTermId();
        $slots = collect();
        $requirements = collect();
        if ($classId) {
            $slots = TimetableSlot::where('class_id', $classId)
                ->when($termId, fn($q) => $q->where(fn($q2) => $q2->where('term_id', $termId)->orWhereNull('term_id')))
                ->with(['period', 'subject', 'teacher', 'room_'])
                ->get()
                ->groupBy(fn($s) => $s->period_id . '-' . $s->day);

            $requirements = TimetableSubjectRequirement::where('class_id', $classId)
                ->with(['subject', 'teacher'])
                ->get();
        }

        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $teachers = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $rooms    = TimetableRoom::where('is_active', true)->orderBy('name')->get();
        $versions = TimetableVersion::orderByDesc('created_at')->limit(10)->get();

        $teachablePeriods = $periods->filter(fn($p) => $p->isTeachable())->count();
        $totalCapacity = $teachablePeriods * count($days);
        $filledCount = $slots->flatten()->count();
        $fillPct = $totalCapacity > 0 ? round($filledCount / $totalCapacity * 100) : 0;
        $uniqueSubjects = $slots->flatten()->pluck('subject_id')->filter()->unique()->count();
        $uniqueTeachers = $slots->flatten()->pluck('teacher_id')->filter()->unique()->count();
        $unfulfilledReqs = $requirements->filter(fn($r) => $r->assignedPeriods() < $r->periods_per_week);

        return view('admin.timetable.index', compact(
            'classes', 'classId', 'periods', 'days', 'slots', 'subjects', 'teachers', 'rooms', 'requirements', 'versions',
            'totalCapacity', 'filledCount', 'fillPct', 'uniqueSubjects', 'uniqueTeachers', 'unfulfilledReqs'
        ));
    }

    // ── Periods ──────────────────────────────────────────────────────
    public function periods(): View
    {
        $this->authorize('manage_timetable_periods');
        $periods = TimetablePeriod::orderBy('sort_order')->get();
        $classPeriods = $periods->filter(fn($p) => $p->isTeachable());
        $breakPeriods = $periods->filter(fn($p) => $p->isBreak());
        $totalMinutes = $periods->sum(fn($p) => $p->durationMinutes());
        $classMinutes = $classPeriods->sum(fn($p) => $p->durationMinutes());
        $breakMinutes = $breakPeriods->sum(fn($p) => $p->durationMinutes());
        $startTime = $periods->first()?->start_time ? substr($periods->first()->start_time, 0, 5) : null;
        $endTime = $periods->last()?->end_time ? substr($periods->last()->end_time, 0, 5) : null;

        return view('admin.timetable.periods', compact(
            'periods', 'classPeriods', 'breakPeriods',
            'totalMinutes', 'classMinutes', 'breakMinutes', 'startTime', 'endTime'
        ));
    }

    public function storePeriod(Request $request)
    {
        $this->authorize('manage_timetable_periods');
        $data = $request->validate([
            'name'          => 'required|string|max:50',
            'start_time'    => 'required|date_format:H:i',
            'end_time'      => 'required|date_format:H:i|after:start_time',
            'reserved_type' => 'nullable|in:none,break,teacher_activity,student_activity,school_activity',
            'sort_order'    => 'nullable|integer|min:0',
        ]);
        $data['school_id']     = auth()->user()->school_id;
        $data['reserved_type'] = $data['reserved_type'] ?? 'none';
        $data['sort_order']    = $data['sort_order'] ?? (TimetablePeriod::where('school_id', $data['school_id'])->max('sort_order') + 1);
        TimetablePeriod::create($data);
        return back()->with('success', "Period '{$data['name']}' created.");
    }

    public function updatePeriod(Request $request, TimetablePeriod $period)
    {
        $this->authorize('manage_timetable_periods');
        $data = $request->validate([
            'name'          => 'required|string|max:50',
            'start_time'    => 'required|date_format:H:i',
            'end_time'      => 'required|date_format:H:i|after:start_time',
            'reserved_type' => 'nullable|in:none,break,teacher_activity,student_activity,school_activity',
            'sort_order'    => 'nullable|integer|min:0',
        ]);
        $data['reserved_type'] = $data['reserved_type'] ?? 'none';
        $period->update($data);
        return back()->with('success', 'Period updated.');
    }

    public function bulkStorePeriods(Request $request)
    {
        $this->authorize('manage_timetable_periods');
        $periods = json_decode($request->input('periods'), true);
        if (empty($periods)) return back()->with('error', 'No periods to add.');

        $schoolId = auth()->user()->school_id;

        TimetablePeriod::where('school_id', $schoolId)->delete();

        $count = 0;
        foreach ($periods as $p) {
            TimetablePeriod::create([
                'school_id'     => $schoolId,
                'name'          => $p['name'],
                'start_time'    => $p['start'],
                'end_time'      => $p['end'],
                'reserved_type' => $p['reserved_type'] ?? (($p['is_break'] ?? false) ? 'break' : 'none'),
                'sort_order'    => $p['sort_order'] ?? 0,
            ]);
            $count++;
        }
        return back()->with('success', "{$count} periods created (previous periods replaced).");
    }

    public function destroyPeriod(TimetablePeriod $period)
    {
        $this->authorize('manage_timetable_periods');
        $period->delete();
        return back()->with('success', 'Period deleted.');
    }

    // ── Slots (with conflict detection) ──────────────────────────────
    public function storeSlot(Request $request)
    {
        $this->authorize('manage_timetable');
        $data = $request->validate([
            'period_id'      => 'required|exists:timetable_periods,id',
            'class_id'       => 'required|exists:classes,id',
            'day'            => 'required|in:' . implode(',', TimetableSlot::DAYS),
            'subject_id'     => 'nullable|exists:subjects,id',
            'teacher_id'     => 'nullable|exists:users,id',
            'room_id'        => 'nullable|exists:timetable_rooms,id',
            'is_block_start' => 'nullable|boolean',
        ]);

        $conflicts = TimetableSlot::detectConflicts($data['period_id'], $data['day'], $data['teacher_id'] ?? null, $data['room_id'] ?? null);
        if (!empty($conflicts) && !$request->boolean('force')) {
            $msgs = collect($conflicts)->pluck('message')->implode('; ');
            return back()->withErrors(['conflict' => $msgs])->withInput();
        }

        $data['school_id']    = auth()->user()->school_id;
        $data['is_block_start'] = (bool) ($data['is_block_start'] ?? false);
        $termId = $this->activeTermId();

        $slot = TimetableSlot::updateOrCreate(
            ['school_id' => $data['school_id'], 'period_id' => $data['period_id'], 'class_id' => $data['class_id'], 'day' => $data['day'], 'term_id' => $termId],
            [
                'subject_id'    => $data['subject_id'],
                'teacher_id'    => $data['teacher_id'],
                'room_id'       => $data['room_id'] ?? null,
                'is_block_start'=> $data['is_block_start'],
            ]
        );

        // Notify assigned teacher
        if ($slot->wasRecentlyCreated && $slot->teacher_id) {
            $slot->loadMissing(['class_', 'subject', 'period']);
            User::find($slot->teacher_id)?->notify(new TimetableChangeNotification('slot_added', [
                'class'   => $slot->class_?->name,
                'subject' => $slot->subject?->name,
                'day'     => $data['day'],
                'period'  => $slot->period?->name . ' (' . $slot->period?->timeRange() . ')',
            ]));
        }

        // If block period, create/update the immediately adjacent teachable period
        if ($data['is_block_start']) {
            $currentOrder = TimetablePeriod::find($data['period_id'])?->sort_order ?? 0;
            $nextPeriod = TimetablePeriod::where('school_id', $data['school_id'])
                ->where('is_active', true)
                ->where('sort_order', $currentOrder + 1)
                ->teachable()
                ->first();

            if ($nextPeriod) {
                $blockConflicts = TimetableSlot::detectConflicts($nextPeriod->id, $data['day'], $data['teacher_id'] ?? null, $data['room_id'] ?? null, $slot->id);
                if (!empty($blockConflicts) && !$request->boolean('force')) {
                    return back()->withErrors(['conflict' => 'Block pair conflict: ' . collect($blockConflicts)->pluck('message')->implode('; ')])->withInput();
                }

                TimetableSlot::updateOrCreate(
                    ['school_id' => $data['school_id'], 'period_id' => $nextPeriod->id, 'class_id' => $data['class_id'], 'day' => $data['day']],
                    [
                        'subject_id'    => $data['subject_id'],
                        'teacher_id'    => $data['teacher_id'],
                        'room_id'       => $data['room_id'] ?? null,
                        'block_pair_id' => $slot->id,
                        'term_id'       => $termId,
                    ]
                );
            }
        }

        $this->audit->log('timetable.slot_saved', $slot, null, ['day' => $data['day'], 'subject' => $slot->subject?->name]);
        return back()->with('success', 'Timetable updated.');
    }

    public function deleteSlot(TimetableSlot $slot)
    {
        $this->authorize('manage_timetable');
        $this->audit->log('timetable.slot_deleted', $slot, ['subject' => $slot->subject?->name, 'day' => $slot->day, 'period' => $slot->period?->name]);
        $slot->delete();
        return back()->with('success', 'Slot cleared.');
    }

    public function moveSlot(Request $request)
    {
        $this->authorize('manage_timetable');
        $request->validate([
            'slot_id'   => 'required|exists:timetable_slots,id',
            'period_id' => 'required|exists:timetable_periods,id',
            'day'       => 'required|in:' . implode(',', TimetableSlot::DAYS),
        ]);

        $slot = TimetableSlot::findOrFail($request->slot_id);
        if ($slot->school_id !== auth()->user()->school_id) abort(403);
        $targetSlot = TimetableSlot::where('class_id', $slot->class_id)
            ->where('period_id', $request->period_id)
            ->where('day', $request->day)
            ->first();

        // Conflict check for teacher/room at destination
        $conflicts = TimetableSlot::detectConflicts(
            $request->period_id, $request->day, $slot->teacher_id, $slot->room_id, $slot->id
        );

        if ($targetSlot) {
            // Also check conflicts for swapped slot moving to the source position
            $reverseConflicts = TimetableSlot::detectConflicts(
                $slot->period_id, $slot->day, $targetSlot->teacher_id, $targetSlot->room_id, $targetSlot->id
            );
            $conflicts = array_merge($conflicts, $reverseConflicts);
        }

        if (!empty($conflicts) && !$request->boolean('force')) {
            return response()->json([
                'success' => false,
                'conflicts' => collect($conflicts)->pluck('message')->all(),
            ], 422);
        }

        if ($targetSlot) {
            $tempPeriod = $slot->period_id;
            $tempDay = $slot->day;
            $slot->update(['period_id' => $request->period_id, 'day' => $request->day]);
            $targetSlot->update(['period_id' => $tempPeriod, 'day' => $tempDay]);

            $this->notifySlotMove($slot);
            $this->notifySlotMove($targetSlot);
            return response()->json(['success' => true, 'action' => 'swapped']);
        }

        $slot->update(['period_id' => $request->period_id, 'day' => $request->day]);
        $this->notifySlotMove($slot);
        return response()->json(['success' => true, 'action' => 'moved']);
    }

    public function swapSlots(Request $request)
    {
        $this->authorize('manage_timetable');
        $request->validate(['slot_a' => 'required|exists:timetable_slots,id', 'slot_b' => 'required|exists:timetable_slots,id']);
        $a = TimetableSlot::findOrFail($request->slot_a);
        $b = TimetableSlot::findOrFail($request->slot_b);
        if ($a->school_id !== auth()->user()->school_id || $b->school_id !== auth()->user()->school_id) abort(403);

        $tempSubject = $a->subject_id; $tempTeacher = $a->teacher_id; $tempRoom = $a->room_id;
        $a->update(['subject_id' => $b->subject_id, 'teacher_id' => $b->teacher_id, 'room_id' => $b->room_id]);
        $b->update(['subject_id' => $tempSubject, 'teacher_id' => $tempTeacher, 'room_id' => $tempRoom]);

        return back()->with('success', 'Slots swapped.');
    }

    // ── Rooms ────────────────────────────────────────────────────────
    public function rooms(): View
    {
        $this->authorize('manage_timetable_rooms');
        $rooms = TimetableRoom::orderBy('name')->get();
        return view('admin.timetable.rooms', compact('rooms'));
    }

    public function storeRoom(Request $request)
    {
        $this->authorize('manage_timetable_rooms');
        $data = $request->validate([
            'name' => 'required|string|max:100', 'code' => 'nullable|string|max:20',
            'type' => 'required|in:' . implode(',', array_keys(TimetableRoom::TYPES)),
            'capacity' => 'nullable|integer|min:1',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        TimetableRoom::create($data);
        return back()->with('success', "Room '{$data['name']}' added.");
    }

    public function destroyRoom(TimetableRoom $room)
    {
        $this->authorize('manage_timetable_rooms');
        $room->delete();
        return back()->with('success', 'Room deleted.');
    }

    // ── Subject Requirements ─────────────────────────────────────────
    public function requirements(Request $request): View
    {
        $this->authorize('manage_timetable_requirements');
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $classId = $request->class_id ?? $classes->first()?->id;
        $requirements = $classId ? TimetableSubjectRequirement::where('class_id', $classId)->with(['subject', 'teacher', 'preferredRoom'])->get() : collect();
        $class = $classId ? SchoolClass::find($classId) : null;
        $subjects = $class ? $class->subjects()->where('is_active', true)->orderBy('name')->get() : collect();
        $teachingStaffIds = \App\Models\Staff::whereHas('subjects')->pluck('user_id')->filter();
        $teachers = User::where('is_active', true)
            ->where('role', 'staff')
            ->where(function ($q) use ($teachingStaffIds) {
                $q->whereIn('id', $teachingStaffIds)
                  ->orWhereIn('id', TimetableSubjectRequirement::whereNotNull('teacher_id')->pluck('teacher_id'));
            })
            ->orderBy('name')->get(['id', 'name']);
        $rooms = TimetableRoom::where('is_active', true)->orderBy('name')->get();

        $totalRequired = $requirements->sum('periods_per_week');
        $totalAssigned = $requirements->sum(fn($r) => $r->assignedPeriods());
        $fulfilled = $requirements->filter(fn($r) => $r->assignedPeriods() >= $r->periods_per_week)->count();
        $periodCount = TimetablePeriod::teachable()->count();
        $capacity = $periodCount * count(TimetableSlot::activeDays());

        return view('admin.timetable.requirements', compact(
            'classes', 'classId', 'requirements', 'subjects', 'teachers', 'rooms',
            'totalRequired', 'totalAssigned', 'fulfilled', 'capacity', 'periodCount'
        ));
    }

    public function storeRequirement(Request $request)
    {
        $this->authorize('manage_timetable_requirements');
        $data = $request->validate([
            'class_id' => 'required|exists:classes,id', 'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:users,id', 'periods_per_week' => 'required|integer|min:1|max:15',
            'preferred_room_id' => 'nullable|exists:timetable_rooms,id', 'needs_double_period' => 'nullable|boolean',
        ]);

        $result = $this->assignmentService->assign(
            auth()->user()->school_id, $data['class_id'], $data['subject_id'],
            $data['teacher_id'] ?? null, (int) $data['periods_per_week'], $data['preferred_room_id'] ?? null,
            ['needs_double_period' => (bool) ($data['needs_double_period'] ?? false)]
        );

        $msg = 'Requirement saved.';
        if ($result['warning'] ?? null) $msg .= ' Warning: ' . $result['warning'];
        return back()->with('success', $msg);
    }

    public function updateRequirement(Request $request, TimetableSubjectRequirement $requirement)
    {
        $this->authorize('manage_timetable_requirements');
        $data = $request->validate([
            'teacher_id'          => 'nullable|exists:users,id',
            'periods_per_week'    => 'required|integer|min:1|max:15',
            'preferred_room_id'   => 'nullable|exists:timetable_rooms,id',
            'needs_double_period' => 'nullable|boolean',
        ]);

        $result = $this->assignmentService->assign(
            $requirement->school_id, $requirement->class_id, $requirement->subject_id,
            $data['teacher_id'] ?? null, (int) $data['periods_per_week'], $data['preferred_room_id'] ?? null,
            ['needs_double_period' => (bool) ($data['needs_double_period'] ?? false)]
        );

        $msg = 'Requirement updated.';
        if ($result['warning'] ?? null) $msg .= ' Warning: ' . $result['warning'];
        return back()->with('success', $msg);
    }



    public function destroyRequirement(TimetableSubjectRequirement $requirement)
    {
        $this->authorize('manage_timetable_requirements');
        $this->assignmentService->unassignRequirement($requirement->school_id, $requirement->class_id, $requirement->subject_id);
        return back()->with('success', 'Requirement removed.');
    }

    // ── Auto-generate ────────────────────────────────────────────────
    public function autoGenerate(Request $request)
    {
        $this->authorize('generate_timetable');
        $request->validate(['class_id' => 'required|exists:classes,id']);
        $result = $this->service->autoGenerate($request->class_id, auth()->user()->school_id);
        $this->audit->log('timetable.auto_generated', null, null, ['class_id' => $request->class_id, 'assigned' => $result['assigned'] ?? 0]);
        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    // ── Copy ─────────────────────────────────────────────────────────
    public function copy(Request $request)
    {
        $this->authorize('manage_timetable');
        $request->validate(['from_class_id' => 'required|exists:classes,id', 'to_class_id' => 'required|exists:classes,id']);
        $count = $this->service->copyTimetable($request->from_class_id, $request->to_class_id, auth()->user()->school_id);
        return back()->with('success', "{$count} slots copied.");
    }

    // ── Teacher view ─────────────────────────────────────────────────
    public function teacherView(Request $request): View
    {
        $this->authorize('view_timetable');
        $teachers = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $teacherId = $request->teacher_id ?? $teachers->first()?->id;
        $periods = TimetablePeriod::where('is_active', true)->orderBy('sort_order')->get();
        $days = TimetableSlot::activeDays();
        $slots = collect();
        $workload = null;

        $termId = $this->activeTermId();
        $unavailable = [];
        if ($teacherId) {
            $slots = TimetableSlot::where('teacher_id', $teacherId)
                ->when($termId, fn($q) => $q->where(fn($q2) => $q2->where('term_id', $termId)->orWhereNull('term_id')))
                ->with(['period', 'class_', 'subject', 'room_'])
                ->get()
                ->groupBy(fn($s) => $s->period_id . '-' . $s->day);
            $workload = TimetableSlot::teacherWorkload($teacherId);

            $teacher = User::find($teacherId);
            if ($teacher?->teacher_availability) {
                $parsed = is_string($teacher->teacher_availability) ? json_decode($teacher->teacher_availability, true) : $teacher->teacher_availability;
                $unavailable = $parsed['unavailable'] ?? [];
            }
        }

        return view('admin.timetable.teacher', compact('teachers', 'teacherId', 'periods', 'days', 'slots', 'workload', 'unavailable'));
    }

    // ── Substitutions ────────────────────────────────────────────────
    public function substitutions(Request $request): View
    {
        $this->authorize('manage_substitutions');
        $query = TimetableSubstitution::with(['slot.class_', 'slot.subject', 'slot.period', 'originalTeacher', 'substituteTeacher']);

        if ($request->filled('date_from')) $query->whereDate('date', '>=', $request->date_from);
        if ($request->filled('date_to')) $query->whereDate('date', '<=', $request->date_to);
        if ($request->filled('class_filter')) $query->whereHas('slot', fn($q) => $q->where('class_id', $request->class_filter));
        if ($request->filled('status_filter')) {
            if ($request->status_filter === 'covered') $query->whereNotNull('substitute_teacher_id');
            elseif ($request->status_filter === 'open') $query->whereNull('substitute_teacher_id');
        }

        $subs = $query->orderByDesc('date')->paginate(20)->withQueryString();
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $teachingIds = \App\Models\Staff::whereHas('subjects')->pluck('user_id')->filter();
        $allTeachers = User::where('is_active', true)->where('role', 'staff')
            ->whereIn('id', $teachingIds)
            ->orderBy('name')->get(['id', 'name']);

        $totalSubs = TimetableSubstitution::count();
        $thisMonth = TimetableSubstitution::whereMonth('date', now()->month)->whereYear('date', now()->year)->count();
        $todaySubs = TimetableSubstitution::whereDate('date', today())->count();
        $unassigned = TimetableSubstitution::whereNull('substitute_teacher_id')->count();

        return view('admin.timetable.substitutions', compact(
            'subs', 'classes', 'allTeachers', 'totalSubs', 'thisMonth', 'todaySubs', 'unassigned'
        ));
    }

    public function slotsForSubstitution(Request $request)
    {
        $this->authorize('manage_substitutions');
        $slots = TimetableSlot::where('class_id', $request->class_id)
            ->where('day', $request->day)
            ->whereNotNull('subject_id')
            ->with(['period', 'subject', 'teacher'])
            ->get()
            ->sortBy(fn($s) => $s->period?->sort_order)
            ->values()
            ->map(fn($s) => [
                'id'      => $s->id,
                'period'  => $s->period?->name . ' (' . $s->period?->timeRange() . ')',
                'subject' => $s->subject?->name ?? '—',
                'teacher' => $s->teacher?->name ?? 'Unassigned',
            ]);
        return response()->json($slots);
    }

    public function storeSubstitution(Request $request)
    {
        $this->authorize('manage_substitutions');
        $data = $request->validate([
            'slot_id' => 'required|exists:timetable_slots,id',
            'date' => 'required|date',
            'substitute_teacher_id' => 'nullable|exists:users,id',
            'reason' => 'nullable|string|max:500',
        ]);
        $slot = TimetableSlot::with(['class_', 'subject', 'period'])->findOrFail($data['slot_id']);
        $data['school_id']           = auth()->user()->school_id;
        $data['original_teacher_id'] = $slot->teacher_id;
        $data['created_by']          = auth()->user()?->id;
        $substitution = TimetableSubstitution::create($data);

        $details = [
            'class'      => $slot->class_?->name,
            'subject'    => $slot->subject?->name,
            'period'     => $slot->period?->name . ' (' . $slot->period?->timeRange() . ')',
            'date'       => \Carbon\Carbon::parse($data['date'])->format('d M Y'),
            'reason'     => $data['reason'] ?? 'Not specified',
            'substitute' => $data['substitute_teacher_id'] ? User::find($data['substitute_teacher_id'])?->name : 'Unassigned',
        ];

        // Notify original teacher and substitute
        if ($slot->teacher_id) {
            User::find($slot->teacher_id)?->notify(new TimetableChangeNotification('substitution', $details));
        }
        if (!empty($data['substitute_teacher_id'])) {
            User::find($data['substitute_teacher_id'])?->notify(new TimetableChangeNotification('substitution', $details));
        }

        $substitution->update(['notified' => true]);

        return back()->with('success', 'Substitution recorded and teachers notified.');
    }

    // ── Analytics ─────────────────────────────────────────────────────
    public function analytics(): View
    {
        $this->authorize('view_timetable');
        $data = $this->service->analytics(auth()->user()->school_id);
        return view('admin.timetable.analytics', compact('data'));
    }

    // ── Versions ─────────────────────────────────────────────────────
    public function saveVersion(Request $request)
    {
        $this->authorize('manage_timetable');
        $request->validate(['name' => 'required|string|max:100']);
        $this->service->saveVersion(auth()->user()->school_id, $request->name);
        return back()->with('success', 'Version saved.');
    }

    public function restoreVersion(Request $request, TimetableVersion $version)
    {
        $this->authorize('manage_timetable');

        if (!$request->boolean('confirmed')) {
            return back()->withErrors([
                'restore' => "Restoring version '{$version->name}' will replace the current timetable" .
                    ($version->term_id ? " for the associated term" : " for all terms") .
                    ". Submit with confirmed=1 to proceed.",
            ]);
        }

        $count = $this->service->restoreVersion($version);
        $this->audit->log('timetable.version_restored', null, null, ['version' => $version->name, 'slots' => $count]);
        return back()->with('success', "{$count} slots restored from '{$version->name}'.");
    }

    // ── Available teachers (AJAX) ────────────────────────────────────
    public function availableTeachers(Request $request)
    {
        $this->authorize('view_timetable');
        $request->validate(['period_id' => 'required|integer', 'day' => 'required|string']);
        $teachers = $this->service->availableTeachers($request->period_id, $request->day);
        return response()->json($teachers);
    }

    // ── Conflict check (AJAX) ────────────────────────────────────────
    public function checkConflict(Request $request)
    {
        $this->authorize('view_timetable');
        $request->validate([
            'period_id'  => 'required|integer|exists:timetable_periods,id',
            'day'        => 'required|in:' . implode(',', TimetableSlot::DAYS),
            'teacher_id' => 'nullable|integer',
            'room_id'    => 'nullable|integer',
            'exclude_id' => 'nullable|integer',
        ]);
        $conflicts = TimetableSlot::detectConflicts(
            $request->period_id, $request->day, $request->teacher_id, $request->room_id, $request->exclude_id
        );
        return response()->json(['conflicts' => $conflicts]);
    }

    // ── Exports ──────────────────────────────────────────────────────
    // ── Teacher Assignments ────────────────────────────────────────────
    public function teacherAssignments(Request $request): View
    {
        $this->authorize('view_teaching_load');
        $teachingIds = \App\Models\Staff::whereHas('subjects')->pluck('user_id')->filter();
        $teachers = User::where('is_active', true)->where('role', 'staff')
            ->where(function ($q) use ($teachingIds) {
                $q->whereIn('id', $teachingIds)
                  ->orWhereIn('id', TeacherAssignment::pluck('teacher_id'));
            })
            ->orderBy('name')->get(['id', 'name', 'max_weekly_periods']);

        $teacherId = $request->teacher_id ?? $teachers->first()?->id;

        if ($teacherId) {
            $this->assignmentService->importFromRequirements(auth()->user()->school_id, $teacherId);
        }

        $assignments = $teacherId
            ? TeacherAssignment::where('teacher_id', $teacherId)->with(['class_', 'subject', 'preferredRoom'])->get()
            : collect();
        $load = $teacherId ? TeacherAssignment::teacherLoad($teacherId) : null;

        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $rooms = TimetableRoom::where('is_active', true)->orderBy('name')->get();
        $periods = TimetablePeriod::where('is_active', true)->orderBy('sort_order')->get();
        $days = TimetableSlot::activeDays();

        $teacher = $teacherId ? User::find($teacherId) : null;
        $availability = [];
        if ($teacher?->teacher_availability) {
            $parsed = is_string($teacher->teacher_availability) ? json_decode($teacher->teacher_availability, true) : $teacher->teacher_availability;
            $availability = $parsed['unavailable'] ?? [];
        }

        $loadsByTeacher = TeacherAssignment::selectRaw('teacher_id, SUM(periods_per_week) as total_periods')
            ->groupBy('teacher_id')->pluck('total_periods', 'teacher_id');

        $allLoads = [];
        foreach ($teachers as $t) {
            $req = (int) ($loadsByTeacher[$t->id] ?? 0);
            $max = $t->max_weekly_periods ?? 30;
            $allLoads[] = ['id' => $t->id, 'name' => $t->name, 'required' => $req, 'max' => $max, 'pct' => $max > 0 ? round($req / $max * 100) : 0];
        }
        usort($allLoads, fn($a, $b) => $b['pct'] <=> $a['pct']);

        return view('admin.timetable.teacher-assignments', compact(
            'teachers', 'teacherId', 'assignments', 'load', 'classes', 'rooms', 'allLoads',
            'periods', 'days', 'availability'
        ));
    }

    public function storeTeacherAssignment(Request $request)
    {
        $this->authorize('manage_timetable');
        $data = $request->validateWithBag('addAssignment', [
            'teacher_id'        => 'required|exists:users,id',
            'class_id'          => 'required|exists:classes,id',
            'subject_id'        => 'required|exists:subjects,id',
            'periods_per_week'  => 'required|integer|min:1|max:15',
            'preferred_room_id' => 'nullable|exists:timetable_rooms,id',
            'is_class_teacher'  => 'nullable|boolean',
            'max_periods_per_day'=> 'nullable|integer|min:1|max:10',
        ]);

        $result = $this->assignmentService->assign(
            auth()->user()->school_id, $data['class_id'], $data['subject_id'],
            $data['teacher_id'], (int) $data['periods_per_week'], $data['preferred_room_id'] ?? null,
            ['is_class_teacher' => (bool) ($data['is_class_teacher'] ?? false), 'max_periods_per_day' => $data['max_periods_per_day'] ?? null]
        );

        $msg = 'Assignment saved.';
        if ($result['warning'] ?? null) $msg .= ' Warning: ' . $result['warning'];
        return back()->with('success', $msg);
    }

    public function updateTeacherAssignment(Request $request, TeacherAssignment $assignment)
    {
        $this->authorize('manage_timetable');
        $data = $request->validate([
            'periods_per_week'  => 'required|integer|min:1|max:15',
            'preferred_room_id' => 'nullable|exists:timetable_rooms,id',
            'is_class_teacher'  => 'nullable|boolean',
            'max_periods_per_day'=> 'nullable|integer|min:1|max:10',
        ]);

        $result = $this->assignmentService->assign(
            $assignment->school_id, $assignment->class_id, $assignment->subject_id,
            $assignment->teacher_id, (int) $data['periods_per_week'], $data['preferred_room_id'] ?? null,
            ['is_class_teacher' => (bool) ($data['is_class_teacher'] ?? false), 'max_periods_per_day' => $data['max_periods_per_day'] ?? null]
        );

        $msg = 'Assignment updated.';
        if ($result['warning'] ?? null) $msg .= ' Warning: ' . $result['warning'];
        return back()->with('success', $msg);
    }

    public function destroyTeacherAssignment(TeacherAssignment $assignment)
    {
        $this->authorize('manage_timetable');
        $this->assignmentService->unassignTeacher($assignment->school_id, $assignment->class_id, $assignment->subject_id, $assignment->teacher_id);
        return back()->with('success', 'Assignment removed.');
    }

    public function updateTeacherCapacity(Request $request)
    {
        $this->authorize('manage_timetable');
        $request->validate(['teacher_id' => 'required|exists:users,id', 'max_weekly_periods' => 'required|integer|min:1|max:50']);
        User::where('id', $request->teacher_id)->update(['max_weekly_periods' => $request->max_weekly_periods]);
        return back()->with('success', 'Capacity updated.');
    }

    public function updateTeacherAvailability(Request $request)
    {
        $this->authorize('manage_timetable');
        $request->validate(['teacher_id' => 'required|exists:users,id', 'unavailable' => 'nullable|array']);
        $unavailable = collect($request->input('unavailable', []))->map(fn($item) => [
            'day'       => $item['day'],
            'period_id' => $item['period_id'] ?? null,
        ])->values()->toArray();

        User::where('id', $request->teacher_id)->update([
            'teacher_availability' => json_encode(['unavailable' => $unavailable]),
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Availability saved.']);
        }
        return back()->with('success', 'Availability saved.');
    }

    public function classSubjectsForTeacher(Request $request)
    {
        $this->authorize('view_timetable');
        $classId = $request->class_id;
        $teacherId = $request->teacher_id;
        $class = SchoolClass::find($classId);
        if (!$class) return response()->json([]);

        $alreadyAssigned = TeacherAssignment::where('teacher_id', $teacherId)
            ->where('class_id', $classId)
            ->pluck('subject_id')
            ->toArray();

        $reqTeacherSubjects = TimetableSubjectRequirement::where('class_id', $classId)
            ->where('teacher_id', $teacherId)
            ->pluck('subject_id')
            ->toArray();

        $subjects = $class->subjects()->where('is_active', true)->orderBy('name')
            ->get(['subjects.id', 'subjects.name', 'subjects.code'])
            ->filter(fn($s) => !in_array($s->id, $alreadyAssigned));

        return response()->json($subjects->map(fn($s) => [
            'id' => $s->id, 'name' => $s->name, 'code' => $s->code,
            'from_requirement' => in_array($s->id, $reqTeacherSubjects),
        ])->values());
    }


    // ── Generate Page ─────────────────────────────────────────────────
    public function generatePage(Request $request): View
    {
        $this->authorize('generate_timetable');
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $programs = \App\Models\Program::orderBy('name')->get();
        $school = current_school();

        $classStats = [];
        $reqCounts = TimetableSubjectRequirement::selectRaw('class_id, COUNT(*) as subjects, SUM(periods_per_week) as total_periods')
            ->groupBy('class_id')->get()->keyBy('class_id');
        $slotCounts = TimetableSlot::selectRaw('class_id, COUNT(*) as filled')
            ->groupBy('class_id')->pluck('filled', 'class_id');

        foreach ($classes as $c) {
            $req = $reqCounts[$c->id] ?? null;
            $classStats[$c->id] = [
                'subjects'  => (int) ($req?->subjects ?? 0),
                'required'  => (int) ($req?->total_periods ?? 0),
                'filled'    => (int) ($slotCounts[$c->id] ?? 0),
                'program'   => $c->program?->name ?? '—',
            ];
        }

        $maxPerClass = (int) ($school?->getSetting('max_teacher_periods_per_class_per_day') ?? 2);
        $maxConsec = (int) ($school?->getSetting('max_consecutive_periods') ?? 4);

        return view('admin.timetable.generate', compact('classes', 'programs', 'classStats', 'maxPerClass', 'maxConsec'));
    }

    public function generateRun(Request $request)
    {
        $this->authorize('generate_timetable');
        $request->validate([
            'mode'       => 'required|in:class,program,school',
            'class_id'   => 'required_if:mode,class|nullable|exists:classes,id',
            'program_id' => 'required_if:mode,program|nullable|exists:programs,id',
        ]);

        $schoolId = auth()->user()->school_id;
        $mode = $request->mode;

        if ($mode === 'class') {
            $result = $this->service->autoGenerate($request->class_id, $schoolId);
            $this->audit->log('timetable.generated', null, null, ['mode' => 'class', 'class_id' => $request->class_id]);
            return back()->with($result['success'] ? 'success' : 'error', $result['message']);
        }

        if ($mode === 'program') {
            $classIds = SchoolClass::where('is_active', true)->where('program_id', $request->program_id)->pluck('id')->toArray();
        } else {
            $classIds = SchoolClass::where('is_active', true)->pluck('id')->toArray();
        }

        if (empty($classIds)) return back()->with('error', 'No classes found.');

        $userId   = auth()->user()?->id;
        $batchKey = 'tt_gen_' . $userId . '_' . time();

        TimetableBatchJob::start($schoolId, $userId, $batchKey, count($classIds));

        \App\Jobs\GenerateTimetableBatchJob::dispatch($schoolId, $classIds, $batchKey, $userId)
            ->onQueue(config('school-erp.queues.reports', 'default'));

        $this->audit->log('timetable.batch_generated', null, null, ['mode' => $mode, 'classes' => count($classIds)]);

        return back()->with('success', 'Generation started for ' . count($classIds) . ' classes.')->with('batchKey', $batchKey);
    }

    public function generateStatus(Request $request)
    {
        $this->authorize('generate_timetable');

        $batch = TimetableBatchJob::where('batch_key', $request->batch_key)->first();
        if (!$batch) {
            return response()->json(['status' => 'unknown']);
        }

        return response()->json([
            'status'        => $batch->status,
            'total'         => $batch->total,
            'current'       => $batch->current,
            'current_class' => $batch->current_class,
            'progress'      => $batch->progressPercent(),
            'results'       => $batch->results ?? [],
            'summary'       => $batch->summary,
        ]);
    }

    // ── Clash Detection & Validation ────────────────────────────────
    public function clashReport(): View
    {
        $this->authorize('view_timetable');
        $validator = app(TimetableValidationService::class);
        $schoolId = auth()->user()->school_id;
        $clashes = $validator->detectClashes($schoolId);
        $constraints = $validator->validateConstraints($schoolId);
        $critical = collect($clashes)->where('severity', 'critical')->count();
        $warnings = collect($clashes)->where('severity', 'warning')->count();
        $constraintCritical = collect($constraints)->where('severity', 'critical')->count();
        return view('admin.timetable.clash-report', compact('clashes', 'constraints', 'critical', 'warnings', 'constraintCritical'));
    }

    // ── Version Comparison ──────────────────────────────────────────
    public function compareVersions(Request $request): View
    {
        $this->authorize('view_timetable');
        $versions = TimetableVersion::orderByDesc('created_at')->get();
        $diff = null;
        $versionA = null;
        $versionB = null;

        if ($request->version_a && $request->version_b) {
            $versionA = TimetableVersion::find($request->version_a);
            $versionB = TimetableVersion::find($request->version_b);
            if ($versionA && $versionB) {
                $diff = $this->computeVersionDiff($versionA->snapshot, $versionB->snapshot);
            }
        }

        return view('admin.timetable.compare', compact('versions', 'diff', 'versionA', 'versionB'));
    }

    private function computeVersionDiff(array $snapshotA, array $snapshotB): array
    {
        $keyFn = fn($s) => ($s['class_id'] ?? 0) . '-' . ($s['period_id'] ?? 0) . '-' . ($s['day'] ?? '');
        $mapA = collect($snapshotA)->keyBy($keyFn);
        $mapB = collect($snapshotB)->keyBy($keyFn);

        $allKeys = $mapA->keys()->merge($mapB->keys())->unique();

        $classes = SchoolClass::pluck('name', 'id');
        $subjects = Subject::pluck('name', 'id');
        $teachers = User::pluck('name', 'id');
        $periods = TimetablePeriod::pluck('name', 'id');

        $added = []; $removed = []; $changed = [];
        foreach ($allKeys as $key) {
            $a = $mapA->get($key);
            $b = $mapB->get($key);
            $fmt = fn($s) => ($classes[$s['class_id'] ?? 0] ?? '?') . ' | ' . ($periods[$s['period_id'] ?? 0] ?? '?') . ' ' . ucfirst($s['day'] ?? '') . ': ' . ($subjects[$s['subject_id'] ?? 0] ?? '—') . ' (' . ($teachers[$s['teacher_id'] ?? 0] ?? '—') . ')';

            if (!$a && $b) { $added[] = $fmt($b); }
            elseif ($a && !$b) { $removed[] = $fmt($a); }
            elseif ($a && $b && (($a['subject_id'] ?? 0) !== ($b['subject_id'] ?? 0) || ($a['teacher_id'] ?? 0) !== ($b['teacher_id'] ?? 0))) {
                $changed[] = ['from' => $fmt($a), 'to' => $fmt($b)];
            }
        }

        return compact('added', 'removed', 'changed');
    }

    // ── Bulk Print ──────────────────────────────────────────────────
    public function bulkPrint(Request $request): View
    {
        $this->authorize('view_timetable');
        $classes = SchoolClass::where('is_active', true)->with('program')->orderBy('name')->get();
        $teachers = User::where('is_active', true)->where('role', 'staff')->orderBy('name')->get(['id', 'name']);
        $programs = \App\Models\Program::orderBy('name')->get();

        $slotCounts = TimetableSlot::selectRaw('class_id, COUNT(*) as cnt')->groupBy('class_id')->pluck('cnt', 'class_id');
        $teacherSlotCounts = TimetableSlot::whereNotNull('teacher_id')->selectRaw('teacher_id, COUNT(*) as cnt')->groupBy('teacher_id')->pluck('cnt', 'teacher_id');

        return view('admin.timetable.bulk-print', compact('classes', 'teachers', 'programs', 'slotCounts', 'teacherSlotCounts'));
    }

    public function bulkPrintGenerate(Request $request)
    {
        $this->authorize('view_timetable');
        $request->validate(['type' => 'required|in:classes,teachers,rooms', 'ids' => 'nullable|array']);
        $type = $request->type;
        $ids = $request->ids ?? [];
        $school = current_school();
        $periods = TimetablePeriod::where('is_active', true)->orderBy('sort_order')->get();
        $days = TimetableSlot::activeDays();

        if ($type === 'classes') {
            $classes = empty($ids) ? SchoolClass::where('is_active', true)->orderBy('name')->get() : SchoolClass::whereIn('id', $ids)->orderBy('name')->get();
            $allSlots = TimetableSlot::whereIn('class_id', $classes->pluck('id'))->with(['subject', 'teacher', 'room_'])->get();
            $pdf = Pdf::loadView('admin.timetable.bulk-print-pdf', compact('classes', 'periods', 'days', 'allSlots', 'school', 'type'))->setPaper('A4', 'landscape');
            return $pdf->stream('timetables-all-classes.pdf');
        }

        if ($type === 'teachers') {
            $teachers = empty($ids) ? User::where('is_active', true)->where('role', 'staff')->orderBy('name')->get() : User::whereIn('id', $ids)->orderBy('name')->get();
            $allSlots = TimetableSlot::whereIn('teacher_id', $teachers->pluck('id'))->with(['class_', 'subject', 'period'])->get();
            $pdf = Pdf::loadView('admin.timetable.bulk-print-pdf', compact('teachers', 'periods', 'days', 'allSlots', 'school', 'type'))->setPaper('A4', 'landscape');
            return $pdf->stream('timetables-all-teachers.pdf');
        }

        return back()->with('error', 'Invalid type.');
    }

    // ── Cover Sheet ─────────────────────────────────────────────────
    public function coverSheet(TimetableSubstitution $substitution)
    {
        $this->authorize('manage_substitutions');
        $substitution->loadMissing(['slot.class_', 'slot.subject', 'slot.period', 'originalTeacher', 'substituteTeacher']);
        $school = current_school();
        $pdf = Pdf::loadView('admin.timetable.cover-sheet-pdf', compact('substitution', 'school'))->setPaper('A4', 'portrait');
        return $pdf->stream("cover-sheet-{$substitution->date->format('Y-m-d')}.pdf");
    }

    // ── Exam Timetable ──────────────────────────────────────────────
    public function examTimetable(Request $request): View
    {
        $this->authorize('manage_exam_timetable');
        $schedules = ExamSchedule::with('term')->orderByDesc('start_date')->get();
        $scheduleId = $request->schedule_id ?? $schedules->first()?->id;
        $schedule = $scheduleId ? ExamSchedule::find($scheduleId) : null;
        $slots = $schedule ? ExamSlot::where('schedule_id', $scheduleId)->with(['subject', 'room', 'invigilator', 'classes'])->orderBy('exam_date')->orderBy('start_time')->get() : collect();
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $rooms = TimetableRoom::where('is_active', true)->orderBy('name')->get();
        $teachers = User::where('is_active', true)->where('role', 'staff')->orderBy('name')->get(['id', 'name']);
        return view('admin.timetable.exam-timetable', compact('schedules', 'scheduleId', 'schedule', 'slots', 'classes', 'subjects', 'rooms', 'teachers'));
    }

    public function storeExamSchedule(Request $request)
    {
        $this->authorize('manage_exam_timetable');
        $data = $request->validate(['name' => 'required|string|max:100', 'start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date']);
        $data['school_id'] = auth()->user()->school_id;
        $data['created_by'] = auth()->user()?->id;
        $data['term_id'] = \App\Models\Term::where('is_active', true)->value('id');
        ExamSchedule::create($data);
        return back()->with('success', 'Exam schedule created.');
    }

    public function storeExamSlot(Request $request)
    {
        $this->authorize('manage_exam_timetable');
        $data = $request->validate([
            'schedule_id' => 'required|exists:exam_schedules,id',
            'subject_id'  => 'required|exists:subjects,id',
            'exam_date'   => 'required|date',
            'start_time'  => 'required|date_format:H:i',
            'end_time'    => 'required|date_format:H:i|after:start_time',
            'room_id'     => 'nullable|exists:timetable_rooms,id',
            'invigilator_id' => 'nullable|exists:users,id',
            'class_ids'   => 'required|array|min:1',
            'class_ids.*' => 'exists:classes,id',
        ]);

        $slot = ExamSlot::create($data);
        $slot->classes()->sync($data['class_ids']);

        if ($slot->hasClash($data['schedule_id'])) {
            return back()->with('warning', 'Exam added but has potential clashes (room or invigilator overlap).');
        }
        return back()->with('success', 'Exam slot added.');
    }

    public function destroyExamSlot(ExamSlot $examSlot)
    {
        $this->authorize('manage_exam_timetable');
        $examSlot->classes()->detach();
        $examSlot->delete();
        return back()->with('success', 'Exam slot removed.');
    }

    public function exportExamPdf(ExamSchedule $schedule)
    {
        $this->authorize('view_timetable');
        $slots = ExamSlot::where('schedule_id', $schedule->id)->with(['subject', 'room', 'invigilator', 'classes'])->orderBy('exam_date')->orderBy('start_time')->get();
        $school = current_school();
        $pdf = Pdf::loadView('admin.timetable.exam-pdf', compact('schedule', 'slots', 'school'))->setPaper('A4', 'landscape');
        return $pdf->stream("exam-timetable-{$schedule->name}.pdf");
    }

    // ── Subject teacher lookup (AJAX) ─────────────────────────────────
    public function subjectTeacher(Request $request)
    {
        $this->authorize('view_timetable');
        $cs = \App\Models\ClassSubject::where('class_id', $request->class_id)
            ->where('subject_id', $request->subject_id)
            ->first();

        return response()->json([
            'teacher_id'   => $cs?->teacher_id,
            'teacher_name' => $cs?->teacher_id ? User::find($cs->teacher_id)?->name : null,
        ]);
    }

    private function notifySlotMove(TimetableSlot $slot): void
    {
        if (!$slot->teacher_id) return;
        $slot->loadMissing(['class_', 'subject', 'period']);
        User::find($slot->teacher_id)?->notify(new TimetableChangeNotification('slot_moved', [
            'class'      => $slot->class_?->name,
            'subject'    => $slot->subject?->name,
            'new_day'    => $slot->day,
            'new_period' => $slot->period?->name . ' (' . $slot->period?->timeRange() . ')',
        ]));
    }

    // ── Exports ──────────────────────────────────────────────────────
    public function exportPdf(Request $request)
    {
        $this->authorize('view_timetable');
        $classId = $request->class_id;
        $class   = SchoolClass::findOrFail($classId);
        $periods = TimetablePeriod::where('is_active', true)->orderBy('sort_order')->get();
        $days    = TimetableSlot::activeDays();
        $slots   = TimetableSlot::where('class_id', $classId)
            ->with(['period', 'subject', 'teacher', 'room_'])
            ->get()->groupBy(fn($s) => $s->period_id . '-' . $s->day);
        $school  = current_school();
        $pdf = Pdf::loadView('admin.timetable.pdf', compact('class', 'periods', 'days', 'slots', 'school'))
            ->setPaper('A4', 'landscape');
        return $pdf->stream("timetable-{$class->name}.pdf");
    }

    public function exportTeacherPdf(Request $request)
    {
        $this->authorize('view_timetable');
        $teacher  = User::findOrFail($request->teacher_id);
        $periods  = TimetablePeriod::where('is_active', true)->orderBy('sort_order')->get();
        $days     = TimetableSlot::activeDays();
        $slots    = TimetableSlot::where('teacher_id', $teacher->id)
            ->with(['period', 'class_', 'subject', 'room_'])
            ->get()->groupBy(fn($s) => $s->period_id . '-' . $s->day);
        $workload = TimetableSlot::teacherWorkload($teacher->id);
        $school   = current_school();
        $pdf = Pdf::loadView('admin.timetable.teacher-pdf', compact('teacher', 'periods', 'days', 'slots', 'workload', 'school'))
            ->setPaper('A4', 'landscape');
        return $pdf->stream("timetable-{$teacher->name}.pdf");
    }

    public function exportMasterPdf()
    {
        $this->authorize('view_timetable');
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $periods = TimetablePeriod::where('is_active', true)->orderBy('sort_order')->get();
        $days    = TimetableSlot::activeDays();
        $classIds = $classes->pluck('id');
        $allSlots = TimetableSlot::whereIn('class_id', $classIds)
            ->with(['period', 'subject', 'teacher'])
            ->select(['id', 'period_id', 'class_id', 'subject_id', 'teacher_id', 'day'])
            ->get();
        $school  = current_school();
        $pdf = Pdf::loadView('admin.timetable.master-pdf', compact('classes', 'periods', 'days', 'allSlots', 'school'))
            ->setPaper('A4', 'landscape');
        return $pdf->stream('master-timetable.pdf');
    }

    public function exportIcal(Request $request)
    {
        $this->authorize('view_timetable');
        $teacherId = $request->teacher_id;
        $teacher   = User::findOrFail($teacherId);
        $slots     = TimetableSlot::where('teacher_id', $teacherId)->with(['period', 'class_', 'subject'])->get();
        $school    = current_school();

        $tz     = $school?->getSetting('timezone', config('app.timezone', 'Africa/Accra'));
        $dayMap = ['monday'=>'MO','tuesday'=>'TU','wednesday'=>'WE','thursday'=>'TH','friday'=>'FR','saturday'=>'SA'];
        $lines  = ["BEGIN:VCALENDAR","VERSION:2.0","PRODID:-//SchoolERP//Timetable//EN","CALSCALE:GREGORIAN","METHOD:PUBLISH","X-WR-CALNAME:{$teacher->name} - Timetable","X-WR-TIMEZONE:{$tz}"];

        foreach ($slots as $s) {
            $day     = $dayMap[$s->day] ?? 'MO';
            $start   = str_replace(':', '', substr($s->period?->start_time ?? '08:00', 0, 5)) . '00';
            $end     = str_replace(':', '', substr($s->period?->end_time ?? '09:00', 0, 5)) . '00';
            $summary = ($s->subject?->name ?? 'Class') . ' - ' . ($s->class_?->name ?? '');
            $uid     = 'tt-' . $s->id . '@' . ($school?->domain ?? 'school');

            $lines[] = "BEGIN:VEVENT";
            $lines[] = "UID:{$uid}";
            $lines[] = "SUMMARY:{$summary}";
            $lines[] = "DTSTART;TZID={$tz}:" . now()->next($s->day)->format('Ymd') . "T{$start}";
            $lines[] = "DTEND;TZID={$tz}:" . now()->next($s->day)->format('Ymd') . "T{$end}";
            $lines[] = "RRULE:FREQ=WEEKLY;BYDAY={$day}";
            if ($s->room_) $lines[] = "LOCATION:" . $s->room_->name;
            $lines[] = "END:VEVENT";
        }

        $lines[] = "END:VCALENDAR";
        $content = implode("\r\n", $lines);

        return response($content, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="timetable-' . Str::slug($teacher->name) . '.ics"',
        ]);
    }
}
