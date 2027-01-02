@php
    $user = auth()->user();
    $route = request()->route()?->getName() ?? '';
    $is = fn(string $p) => str_starts_with($route, $p);

    $schoolId = $user->school_id ?? 0;
    $pendingLetters = (int) cache()->remember(
        'sb_l_' . $schoolId,
        60,
        fn() => (int) \App\Models\Letter::whereIn('status', ['received', 'under_review'])->count(),
    );
    $lowStock = (int) cache()->remember(
        'sb_inv_low_' . $schoolId, 300,
        fn() => (int) \App\Models\InventoryItem::whereRaw(
            'COALESCE((SELECT SUM(b.quantity_remaining) FROM inventory_batches b WHERE b.inventory_item_id = inventory_items.id), 0) <= inventory_items.reorder_level'
        )->count()
    );
    $invPendingApprovals = (int) cache()->remember(
        'sb_inv_app_' . $schoolId, 60,
        fn() => (int) \App\Models\InventoryIssuance::where('status', 'pending')->count()
    );
    $invExpiringBatches = (int) cache()->remember(
        'sb_inv_exp_' . $schoolId, 300,
        function () use ($schoolId) {
            $days = (int) (\App\Models\School::find($schoolId)?->getSetting('inventory_expiry_alert_days', 30) ?? 30);
            return (int) \App\Models\InventoryBatch::where('quantity_remaining', '>', 0)
                ->whereNotNull('expiry_date')
                ->where('expiry_date', '>=', today())
                ->where('expiry_date', '<=', today()->addDays($days))
                ->count();
        }
    );
    $overdueBooks = (int) cache()->remember(
        'sb_lib_ov_' . $schoolId, 300,
        fn() => (int) \App\Models\BookBorrowing::whereNull('returned_date')->where('due_date', '<', today())->count()
    );
    $libUnpaidFines = (int) cache()->remember(
        'sb_lib_fi_' . $schoolId, 300,
        fn() => (int) \App\Models\BookBorrowing::where('fine_amount', '>', 0)->where('fine_paid', false)->where('fine_waived', false)->count()
    );
    $pendingDocs = (int) cache()->remember(
        'sb_d_' . $schoolId,
        60,
        fn() => \App\Models\Document::where('status', 'pending')->count(),
    );
    $ic = [
        'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300',
        'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/20 dark:text-violet-300',
        'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/20 dark:text-sky-300',
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300',
        'rose' => 'bg-rose-50 text-rose-500 dark:bg-rose-500/20 dark:text-rose-300',
        'teal' => 'bg-teal-50 text-teal-600 dark:bg-teal-500/20 dark:text-teal-300',
        'purple' => 'bg-purple-50 text-purple-600 dark:bg-purple-500/20 dark:text-purple-300',
        'cyan' => 'bg-cyan-50 text-cyan-600 dark:bg-cyan-500/20 dark:text-cyan-300',
    ];

    // Flyout HTML builder — Blade's {{ }} will HTML-encode this for the attribute,
// the browser decodes it back when JS calls getAttribute('data-flyout')
$f = function (string $title, array $links): string {
    $h = '<div class="nav-flyout-title">' . $title . '</div>';
    foreach ($links as $label => $href) {
        $h .= '<a href="' . $href . '" class="nav-flyout-link">' . $label . '</a>';
        }
        return $h;
    };
@endphp

{{-- Pinned items (JS-populated) --}}
<div id="navPinnedSection"></div>

{{-- DASHBOARD --}}
<a href="{{ route('admin.dashboard') }}" class="nav-item {{ $is('admin.dashboard') ? 'active' : '' }}"
    data-flyout="{{ $f('Dashboard', ['Go to Dashboard' => route('admin.dashboard')]) }}">
    <div class="nav-icon {{ $ic['indigo'] }}">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm0 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zm0 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
        </svg>
    </div>
    <span class="nav-item-text">Dashboard</span>
</a>

@if($user->staffProfile)
<a href="{{ route('admin.my-work') }}" class="nav-item {{ $is('admin.my-work') ? 'active' : '' }}"
    data-flyout="{{ $f('My Work', ['Open My Work' => route('admin.my-work')]) }}">
    <div class="nav-icon {{ $ic['indigo'] }}">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
        </svg>
    </div>
    <span class="nav-item-text">My Work</span>
</a>
@endif

{{-- ── STUDENTS ── --}}
@canany(['view_students', 'admit_students', 'view_houses'])
<div class="nav-section">Students</div>
@endcanany

@canany(['view_students', 'admit_students'])
    <div x-data="{ open: {{ $is('admin.admission') || $is('admin.documents') ? 'true' : 'false' }} }">
        @php
            $admFlyout = ['All Students' => route('admin.admission.index')];
            if ($user->can('import_students'))   $admFlyout['GES Import'] = route('admin.admission.import');
            if ($user->can('approve_documents')) $admFlyout['Documents']  = route('admin.documents.index');
        @endphp
        <button @click="open=!open" class="nav-item {{ $is('admin.admission') || $is('admin.documents') ? 'active' : '' }}"
            data-flyout="{{ $f('Admissions', $admFlyout) }}">
            <div class="nav-icon {{ $ic['violet'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            </div>
            <span class="nav-item-text">
                Admissions
                @if ($pendingDocs > 0)
                    <span class="nav-badge">{{ $pendingDocs }}</span>
                @endif
            </span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            <a href="{{ route('admin.admission.index') }}"
                class="nav-sub-item {{ $route === 'admin.admission.index' ? 'active' : '' }}">All Students</a>
            @can('import_students')
                <a href="{{ route('admin.admission.import') }}"
                    class="nav-sub-item {{ $is('admin.admission.import') ? 'active' : '' }}">Student Import</a>
            @endcan
            @can('approve_documents')
            <a href="{{ route('admin.documents.index') }}"
                class="nav-sub-item {{ $is('admin.documents') ? 'active' : '' }}">
                Documents
                @if($pendingDocs > 0)
                    <span class="nav-badge">{{ $pendingDocs }}</span>
                @endif
            </a>
            @endcan
        </div>
    </div>
@endcanany

@can('view_houses')
    @php
        $houseLinks = ['All Houses' => route('admin.houses.index')];
        if (auth()->user()->can('manage_houses')) {
            $houseLinks['Add House'] = route('admin.houses.create');
        }
    @endphp
    <a href="{{ route('admin.houses.index') }}" class="nav-item {{ $is('admin.houses') ? 'active' : '' }}"
        data-flyout="{{ $f('Houses', $houseLinks) }}">
        <div class="nav-icon {{ $ic['sky'] }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 22V12h6v10" />
            </svg>
        </div>
        <span class="nav-item-text">Houses</span>
    </a>
@endcan

{{-- ── ACADEMICS ── --}}
@php
    // Union of every permission checked by the sub-sections below (Academic, Curriculum,
    // Planning, Timetable, Attendance, LMS, Grade Entry, Results & Analytics, Documents).
    // Keep in sync with those blocks' own @can/@canany conditions.
    $academicsPerms = [
        'manage_academic_years', 'manage_classes', 'promote_students', 'graduate_students', 'manage_subjects',
        'view_planning', 'manage_planning',
        'manage_timetable', 'view_timetable', 'generate_timetable', 'manage_timetable_rooms',
        'manage_timetable_requirements', 'manage_substitutions', 'manage_exam_timetable', 'manage_timetable_periods',
        'view_attendance', 'manage_lms', 'view_lms',
        'enter_grades', 'view_entry_status', 'view_subject_progress', 'view_dept_progress', 'lock_grades',
        'view_grades', 'view_class_results', 'view_subject_results', 'view_dept_results', 'view_grade_analytics',
        'generate_certificates', 'generate_reports', 'generate_id_cards',
    ];
@endphp
@canany($academicsPerms)
<div class="nav-section">Academics</div>
@endcanany

{{-- ── ACADEMIC: Calendar & Structure ──────────────────────────────── --}}
@canany(['manage_academic_years', 'manage_classes', 'promote_students', 'graduate_students'])
    <div x-data="{ open: {{ $is('admin.academic.years') || $is('admin.academic.classes') || $is('admin.programs') || $is('admin.academic.promotion') || $is('admin.academic.graduation') || $is('admin.academic.year-end') ? 'true' : 'false' }} }">
        @php
            $academicFlyout = [];
            if ($user->can('manage_academic_years')) $academicFlyout['Years & Terms']    = route('admin.academic.years');
            if ($user->can('manage_classes'))        $academicFlyout['Programmes']        = route('admin.programs.index');
            if ($user->can('manage_classes'))        $academicFlyout['Classes & Streams'] = route('admin.academic.classes');
            if ($user->can('promote_students'))      $academicFlyout['Promote Students']  = route('admin.academic.promotion');
            if ($user->can('graduate_students'))     $academicFlyout['Graduate Students'] = route('admin.academic.graduation');
        @endphp
        <button @click="open=!open"
            class="nav-item {{ $is('admin.academic.years') || $is('admin.academic.classes') || $is('admin.programs') || $is('admin.academic.promotion') || $is('admin.academic.graduation') || $is('admin.academic.year-end') ? 'active' : '' }}"
            data-flyout="{{ $f('Academic', $academicFlyout) }}">
            <div class="nav-icon {{ $ic['emerald'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
            <span class="nav-item-text">Academic</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            @can('manage_academic_years')
            <a href="{{ route('admin.academic.years') }}"
                class="nav-sub-item {{ $route === 'admin.academic.years' ? 'active' : '' }}">Years &amp; Terms</a>
            @endcan
            @can('manage_classes')
            <a href="{{ route('admin.programs.index') }}"
                class="nav-sub-item {{ $is('admin.programs') ? 'active' : '' }}">Programmes</a>
            <a href="{{ route('admin.academic.classes') }}"
                class="nav-sub-item {{ $route === 'admin.academic.classes' ? 'active' : '' }}">Classes &amp; Streams</a>
            @endcan
            @can('promote_students')
            <a href="{{ route('admin.academic.promotion') }}"
                class="nav-sub-item {{ $is('admin.academic.promotion') ? 'active' : '' }}">Promote Students</a>
            @endcan
            @can('graduate_students')
            <a href="{{ route('admin.academic.graduation') }}"
                class="nav-sub-item {{ $is('admin.academic.graduation') ? 'active' : '' }}">Graduate Students</a>
            @endcan
            @canany(['manage_academic_years', 'promote_students'])
            <a href="{{ route('admin.academic.year-end') }}"
                class="nav-sub-item {{ $is('admin.academic.year-end') ? 'active' : '' }}">Year-end Checklist</a>
            @endcanany
        </div>
    </div>
@endcanany

{{-- ── CURRICULUM: Subjects & Departments ──────────────────────────── --}}
@canany(['manage_subjects'])
    <div x-data="{ open: {{ $is('admin.academic.subjects') || $is('admin.departments') ? 'true' : 'false' }} }">
        <button @click="open=!open"
            class="nav-item {{ $is('admin.academic.subjects') || $is('admin.departments') ? 'active' : '' }}"
            data-flyout="{{ $f('Curriculum', ['Subjects' => route('admin.academic.subjects'), 'Departments' => route('admin.departments.index')]) }}">
            <div class="nav-icon {{ $ic['teal'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
            </div>
            <span class="nav-item-text">Curriculum</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            <a href="{{ route('admin.academic.subjects') }}"
                class="nav-sub-item {{ $route === 'admin.academic.subjects' ? 'active' : '' }}">Subjects</a>
            <a href="{{ route('admin.departments.index') }}"
                class="nav-sub-item {{ $is('admin.departments') ? 'active' : '' }}">Departments</a>
        </div>
    </div>
@endcanany

{{-- ── ACADEMIC PLANNING: Schemes & Lesson Plans ─────────────────── --}}
@canany(['view_planning', 'manage_planning'])
<div x-data="{ open: {{ $is('admin.academic.schemes') || $is('admin.academic.lesson-plans') ? 'true' : 'false' }} }">
    <button @click="open=!open"
        class="nav-item {{ $is('admin.academic.schemes') || $is('admin.academic.lesson-plans') ? 'active' : '' }}"
        data-flyout="{{ $f('Planning', ['Schemes of Work' => route('admin.academic.schemes.index'), 'Lesson Plans' => route('admin.academic.lesson-plans.index')]) }}">
        <div class="nav-icon {{ $ic['indigo'] }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
        </div>
        <span class="nav-item-text">Planning</span>
        <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
            viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
    </button>
    <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
        <a href="{{ route('admin.academic.schemes.index') }}"
            class="nav-sub-item {{ $is('admin.academic.schemes') ? 'active' : '' }}">Schemes of Work</a>
        <a href="{{ route('admin.academic.lesson-plans.index') }}"
            class="nav-sub-item {{ $is('admin.academic.lesson-plans') ? 'active' : '' }}">Lesson Plans</a>
    </div>
</div>
@endcanany

{{-- ── TIMETABLE ── --}}
@canany(['manage_timetable', 'view_timetable', 'generate_timetable', 'manage_timetable_rooms', 'manage_timetable_requirements', 'manage_substitutions', 'manage_exam_timetable', 'manage_timetable_periods'])
    <div x-data="{ open: {{ $is('admin.timetable') ? 'true' : 'false' }} }">
        @php
            $ttFlyout = $f('Timetable', [
                'Class Timetable' => route('admin.timetable.index'),
                'Teacher View'    => route('admin.timetable.teacher'),
                'Analytics'       => route('admin.timetable.analytics'),
            ]);
        @endphp
        <button @click="open=!open" class="nav-item {{ $is('admin.timetable') ? 'active' : '' }}"
            data-flyout="{{ $ttFlyout }}">
            <div class="nav-icon {{ $ic['sky'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
            <span class="nav-item-text">Timetable</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            @canany(['view_timetable', 'manage_timetable'])
            <a href="{{ route('admin.timetable.index') }}"
                class="nav-sub-item {{ $route === 'admin.timetable.index' ? 'active' : '' }}">Class Timetable</a>
            @endcanany
            @can('generate_timetable')
            <a href="{{ route('admin.timetable.generate') }}"
                class="nav-sub-item {{ $is('admin.timetable.generate') ? 'active' : '' }}">Generate</a>
            @endcan
            @canany(['view_timetable', 'manage_timetable'])
            <a href="{{ route('admin.timetable.teacher') }}"
                class="nav-sub-item {{ $is('admin.timetable.teacher') ? 'active' : '' }}">Teacher View</a>
            @endcanany
            @can('manage_timetable_rooms')
            <a href="{{ route('admin.timetable.rooms') }}"
                class="nav-sub-item {{ $is('admin.timetable.rooms') ? 'active' : '' }}">Rooms</a>
            @endcan
            @can('manage_timetable_requirements')
            <a href="{{ route('admin.timetable.requirements') }}"
                class="nav-sub-item {{ $is('admin.timetable.requirements') ? 'active' : '' }}">Requirements</a>
            @endcan
            @can('view_teaching_load')
            <a href="{{ route('admin.timetable.teacher-assignments') }}"
                class="nav-sub-item {{ $is('admin.timetable.teacher-assignments') ? 'active' : '' }}">Teacher Load</a>
            @endcan
            @can('manage_substitutions')
            <a href="{{ route('admin.timetable.substitutions') }}"
                class="nav-sub-item {{ $is('admin.timetable.substitutions') ? 'active' : '' }}">Substitutions</a>
            @endcan
            @can('manage_exam_timetable')
            <a href="{{ route('admin.timetable.exams') }}"
                class="nav-sub-item {{ $is('admin.timetable.exams') ? 'active' : '' }}">Exam Timetable</a>
            @endcan
            @canany(['view_timetable', 'manage_timetable'])
            <a href="{{ route('admin.timetable.analytics') }}"
                class="nav-sub-item {{ $is('admin.timetable.analytics') ? 'active' : '' }}">Analytics</a>
            <a href="{{ route('admin.timetable.clash-report') }}"
                class="nav-sub-item {{ $is('admin.timetable.clash-report') ? 'active' : '' }}">Health Check</a>
            <a href="{{ route('admin.timetable.bulk-print') }}"
                class="nav-sub-item {{ $is('admin.timetable.bulk-print') ? 'active' : '' }}">Bulk Print</a>
            <a href="{{ route('admin.timetable.compare') }}"
                class="nav-sub-item {{ $is('admin.timetable.compare') ? 'active' : '' }}">Compare</a>
            @endcanany
            @can('manage_timetable_periods')
            <a href="{{ route('admin.timetable.periods') }}"
                class="nav-sub-item {{ $is('admin.timetable.periods') ? 'active' : '' }}">Periods</a>
            @endcan
        </div>
    </div>
@endcanany

@can('view_attendance')
    <a href="{{ route('admin.attendance.index') }}" class="nav-item {{ $is('admin.attendance') ? 'active' : '' }}"
        data-flyout="{{ $f('Attendance', ['Mark Attendance' => route('admin.attendance.index'), 'Overview' => route('admin.attendance.index')]) }}">
        <div class="nav-icon {{ $ic['teal'] }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
            </svg>
        </div>
        <span class="nav-item-text">Attendance</span>
    </a>
@endcan

{{-- ── LMS ── --}}
@canany(['manage_lms', 'view_lms'])
@php $lmsOpen = str_starts_with($route, 'admin.lms'); @endphp
    <div class="nav-item-wrap" x-data="{ open: {{ $lmsOpen ? 'true' : 'false' }} }">
        <button @click="open=!open" class="nav-item {{ $lmsOpen ? 'active' : '' }}"
            data-flyout="{{ $f('LMS', ['Dashboard' => route('admin.lms.index'), 'New Course' => route('admin.lms.create')]) }}">
            <div class="nav-icon {{ $ic['blue'] ?? '' }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <span class="nav-item-text">LMS</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            <a href="{{ route('admin.lms.index') }}" class="nav-sub-item {{ $route === 'admin.lms.index' ? 'active' : '' }}">Courses</a>
            <a href="{{ route('admin.lms.create') }}" class="nav-sub-item {{ $is('admin.lms.create') ? 'active' : '' }}">New Course</a>
            <a href="{{ route('admin.lms.calendar') }}" class="nav-sub-item {{ $is('admin.lms.calendar') ? 'active' : '' }}">Calendar</a>
            <a href="{{ route('admin.lms.resources') }}" class="nav-sub-item {{ $is('admin.lms.resources') ? 'active' : '' }}">Resources</a>
            <a href="{{ route('admin.lms.templates') }}" class="nav-sub-item {{ $is('admin.lms.templates') ? 'active' : '' }}">Templates</a>
            <a href="{{ route('admin.lms.analytics') }}" class="nav-sub-item {{ $is('admin.lms.analytics') ? 'active' : '' }}">Analytics</a>
        </div>
    </div>
@endcanany

{{-- ── GRADE ENTRY ── --}}
@canany(['enter_grades', 'view_entry_status', 'view_subject_progress', 'view_dept_progress', 'lock_grades'])
    <div x-data="{ open: {{ $is('admin.grades.index') || $is('admin.grades.entry') || $is('admin.grades.progress') || $is('admin.grades.lock-overview') ? 'true' : 'false' }} }">
        @php
            $entryFlyout = [];
            if ($user->can('enter_grades'))       $entryFlyout['Grade Entry']      = route('admin.grades.index');
            if ($user->canAny(['view_entry_status','view_subject_progress','view_dept_progress']))
                                                  $entryFlyout['Entry Progress']   = route('admin.grades.progress');
            if ($user->can('lock_grades'))        $entryFlyout['Lock Overview']    = route('admin.grades.lock-overview');
        @endphp
        <button @click="open=!open"
            class="nav-item {{ $is('admin.grades.index') || $is('admin.grades.entry') || $is('admin.grades.progress') || $is('admin.grades.lock-overview') ? 'active' : '' }}"
            data-flyout="{{ $f('Grade Entry', $entryFlyout) }}">
            <div class="nav-icon {{ $ic['amber'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            </div>
            <span class="nav-item-text">Grade Entry</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            @can('enter_grades')
            <a href="{{ route('admin.grades.index') }}"
                class="nav-sub-item {{ $route === 'admin.grades.index' ? 'active' : '' }}">Grade Entry</a>
            @endcan
            @canany(['view_entry_status', 'view_subject_progress', 'view_dept_progress'])
            <a href="{{ route('admin.grades.progress') }}"
                class="nav-sub-item {{ $is('admin.grades.progress') ? 'active' : '' }}">Entry Progress</a>
            @endcanany
            @can('lock_grades')
            <a href="{{ route('admin.grades.lock-overview') }}"
                class="nav-sub-item {{ $is('admin.grades.lock-overview') ? 'active' : '' }}">Lock Overview</a>
            @endcan
        </div>
    </div>
@endcanany

{{-- ── RESULTS & ANALYTICS ── --}}
@canany(['view_grades', 'view_class_results', 'view_subject_results', 'view_dept_results', 'view_grade_analytics'])
    <div x-data="{ open: {{ $is('admin.grades.class-results') || $is('admin.grades.subject-results') || $is('admin.grades.department-results') || $is('admin.grades.transcript') || $is('admin.grades.analytics') ? 'true' : 'false' }} }">
        @php
            $resultsFlyout = [];
            if ($user->can('view_class_results'))   $resultsFlyout['Class Results']    = route('admin.grades.class-results');
            if ($user->can('view_subject_results')) $resultsFlyout['Subject Results']  = route('admin.grades.subject-results');
            if ($user->can('view_dept_results'))    $resultsFlyout['Dept. Results']    = route('admin.grades.department-results');
            if ($user->can('view_grades'))          $resultsFlyout['Transcripts']      = route('admin.grades.transcripts');
            if ($user->can('view_grade_analytics')) $resultsFlyout['Analytics']        = route('admin.grades.analytics');
        @endphp
        <button @click="open=!open"
            class="nav-item {{ $is('admin.grades.class-results') || $is('admin.grades.subject-results') || $is('admin.grades.department-results') || $is('admin.grades.transcript') || $is('admin.grades.analytics') ? 'active' : '' }}"
            data-flyout="{{ $f('Results & Analytics', $resultsFlyout) }}">
            <div class="nav-icon {{ $ic['indigo'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            </div>
            <span class="nav-item-text">Results &amp; Analytics</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            @can('view_class_results')
            <a href="{{ route('admin.grades.class-results') }}"
                class="nav-sub-item {{ $is('admin.grades.class-results') ? 'active' : '' }}">Class Results</a>
            @endcan
            @can('view_subject_results')
            <a href="{{ route('admin.grades.subject-results') }}"
                class="nav-sub-item {{ $is('admin.grades.subject-results') ? 'active' : '' }}">Subject Results</a>
            @endcan
            @can('view_dept_results')
            <a href="{{ route('admin.grades.department-results') }}"
                class="nav-sub-item {{ $is('admin.grades.department-results') ? 'active' : '' }}">Dept. Results</a>
            @endcan
            @can('view_grades')
            <a href="{{ route('admin.grades.transcripts') }}"
                class="nav-sub-item {{ $is('admin.grades.transcript') ? 'active' : '' }}">Transcripts</a>
            @endcan
            @can('view_grade_analytics')
            <a href="{{ route('admin.grades.analytics') }}"
                class="nav-sub-item {{ $is('admin.grades.analytics') ? 'active' : '' }}">Analytics</a>
            @endcan
        </div>
    </div>
@endcanany

{{-- ── DOCUMENTS (report cards / certificates / ID cards) ── --}}
@canany(['generate_certificates', 'generate_reports'])
    <div x-data="{ open: {{ $is('admin.certificates') || $is('admin.idcards') || $is('admin.reports') ? 'true' : 'false' }} }">
        @php
            $docsFlyout = [];
            if ($user->can('generate_reports'))      $docsFlyout['Report Cards']              = route('admin.reports.index');
            if ($user->can('generate_certificates')) $docsFlyout['Certificates & Transcripts'] = route('admin.certificates.index');
            if ($user->can('generate_id_cards'))     $docsFlyout['ID Cards']                  = route('admin.idcards.index');
        @endphp
        <button @click="open=!open"
            class="nav-item {{ $is('admin.certificates') || $is('admin.idcards') || $is('admin.reports') ? 'active' : '' }}"
            data-flyout="{{ $f('Documents', $docsFlyout) }}">
            <div class="nav-icon {{ $ic['purple'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <span class="nav-item-text">Documents</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            @can('generate_reports')
            <a href="{{ route('admin.reports.index') }}"
                class="nav-sub-item {{ $is('admin.reports') && !$is('admin.reports.at-risk') ? 'active' : '' }}">Report Cards</a>
            <a href="{{ route('admin.reports.at-risk') }}"
                class="nav-sub-item {{ $is('admin.reports.at-risk') ? 'active' : '' }}">Students at Risk</a>
            @endcan
            @can('generate_certificates')
            <a href="{{ route('admin.certificates.index') }}"
                class="nav-sub-item {{ $is('admin.certificates') ? 'active' : '' }}">Certificates &amp; Transcripts</a>
            @endcan
            @can('generate_id_cards')
            <a href="{{ route('admin.idcards.index') }}"
                class="nav-sub-item {{ $is('admin.idcards') ? 'active' : '' }}">ID Cards</a>
            @endcan
        </div>
    </div>
@endcanany

{{-- ── STAFF ── --}}
@can('view_staff')
<div class="nav-section">Staff</div>
    <div x-data="{ open: {{ $is('admin.staff') ? 'true' : 'false' }} }">
        <button @click="open=!open" class="nav-item {{ $is('admin.staff') ? 'active' : '' }}"
            data-flyout="{{ $f('Staff', ['All Staff' => route('admin.staff.index'), 'Add Staff' => route('admin.staff.create'), 'Leave Applications' => route('admin.staff.leave.index')]) }}">
            <div class="nav-icon {{ $ic['cyan'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <span class="nav-item-text">Staff</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            <a href="{{ route('admin.staff.index') }}"
                class="nav-sub-item {{ $route === 'admin.staff.index' ? 'active' : '' }}">All Staff</a>
            @can('manage_staff')
            <a href="{{ route('admin.staff.import') }}"
                class="nav-sub-item {{ $route === 'admin.staff.import' ? 'active' : '' }}">Import Staff</a>
            @endcan
            @can('view_teaching_load')
            <a href="{{ route('admin.staff.teaching-load') }}"
                class="nav-sub-item {{ $route === 'admin.staff.teaching-load' ? 'active' : '' }}">Teaching Load</a>
            @endcan
            @can('manage_leave')
                <a href="{{ route('admin.staff.leave.index') }}"
                    class="nav-sub-item {{ $is('admin.staff.leave') ? 'active' : '' }}">Leave Applications</a>
            @endcan
        </div>
    </div>
@endcan

{{-- ── FINANCE ── --}}
@can('view_finance')
<div class="nav-section">Finance</div>
    <div x-data="{ open: {{ $is('admin.finance') ? 'true' : 'false' }} }">
        @php
            $finFlyout = $f('Finance', [
                'Payments & Expenses'  => route('admin.finance.index'),
                'Payment Categories'   => route('admin.finance.categories'),
                'Fee Categories'       => route('admin.finance.fee-categories'),
                'Fee Schedules'        => route('admin.finance.fee-schedules'),
                'Student Ledger'       => route('admin.finance.student-ledger'),
                'Reports'              => route('admin.finance.reports'),
            ]);
            $finActive = $is('admin.finance');
        @endphp
        <button @click="open=!open" class="nav-item {{ $finActive ? 'active' : '' }}"
            data-flyout="{{ $finFlyout }}">
            <div class="nav-icon {{ $ic['emerald'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <span class="nav-item-text">Finance</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            <a href="{{ route('admin.finance.index') }}"
                class="nav-sub-item {{ $route === 'admin.finance.index' ? 'active' : '' }}">Payments & Expenses</a>
            <a href="{{ route('admin.finance.categories') }}"
                class="nav-sub-item {{ $is('admin.finance.categories') ? 'active' : '' }}">Payment Categories</a>
            <a href="{{ route('admin.finance.fee-categories') }}"
                class="nav-sub-item {{ $is('admin.finance.fee-categories') ? 'active' : '' }}">Fee Categories</a>
            <a href="{{ route('admin.finance.fee-schedules') }}"
                class="nav-sub-item {{ $is('admin.finance.fee-schedules') ? 'active' : '' }}">Fee Schedules</a>
            <a href="{{ route('admin.finance.student-ledger') }}"
                class="nav-sub-item {{ $is('admin.finance.student-ledger') ? 'active' : '' }}">Student Ledger</a>
            <a href="{{ route('admin.finance.reports') }}"
                class="nav-sub-item {{ $is('admin.finance.reports') ? 'active' : '' }}">Reports</a>
            <a href="{{ route('admin.finance.budgets') }}"
                class="nav-sub-item {{ $is('admin.finance.budgets') ? 'active' : '' }}">Budgets</a>
            <a href="{{ route('admin.finance.emis') }}"
                class="nav-sub-item {{ $route === 'admin.finance.emis' ? 'active' : '' }}">EMIS Export</a>
            @can('view_activity_log')
            <a href="{{ route('admin.finance.activity-log') }}"
                class="nav-sub-item {{ $is('admin.finance.activity-log') ? 'active' : '' }}">Activity Log</a>
            @endcan
        </div>
    </div>
@endcan

{{-- ── STUDENT LIFE ── --}}
@canany(['view_discipline', 'manage_exeat', 'view_exeat', 'approve_exeat', 'view_awards', 'view_visitors', 'manage_visitors'])
<div class="nav-section">Student Life</div>
@endcanany

@can('view_discipline')
    <a href="{{ route('admin.discipline.index') }}" class="nav-item {{ $is('admin.discipline') ? 'active' : '' }}"
        data-flyout="{{ $f('Discipline', ['All Records' => route('admin.discipline.index'), 'Overview' => route('admin.discipline.index')]) }}">
        <div class="nav-icon {{ $ic['rose'] }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z" />
            </svg>
        </div>
        <span class="nav-item-text">Discipline</span>
    </a>
@endcan

@canany(['manage_exeat', 'view_exeat', 'approve_exeat'])
    <a href="{{ route('admin.exeat.index') }}" class="nav-item {{ $is('admin.exeat') ? 'active' : '' }}"
        data-flyout="{{ $f('Exeat', ['All Requests' => route('admin.exeat.index'), 'New Request' => route('admin.exeat.create')]) }}">
        <div class="nav-icon {{ $ic['violet'] ?? 'bg-violet-100 text-violet-600' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
        </div>
        <span class="nav-item-text">Exeat</span>
    </a>
@endcanany

@canany(['manage_visitors', 'view_visitors'])
    <a href="{{ route('admin.visitors.index') }}" class="nav-item {{ $is('admin.visitors') ? 'active' : '' }}"
        data-flyout="{{ $f('Visitors', ['Visitor Log' => route('admin.visitors.index')]) }}">
        <div class="nav-icon {{ $ic['teal'] ?? 'bg-teal-100 text-teal-600' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
        </div>
        <span class="nav-item-text">Visitors</span>
    </a>
@endcanany

@can('view_awards')
    <a href="{{ route('admin.awards.index') }}" class="nav-item {{ $is('admin.awards') ? 'active' : '' }}"
        data-flyout="{{ $f('Awards', ['All Awards' => route('admin.awards.index')]) }}">
        <div class="nav-icon {{ $ic['amber'] }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
            </svg>
        </div>
        <span class="nav-item-text">Awards</span>
    </a>
@endcan

{{-- ── HEALTH & CLINIC ── --}}
@can('view_health')
<div class="nav-section">Health &amp; Clinic</div>
    <div x-data="{ open: {{ $is('admin.health') ? 'true' : 'false' }} }">
        @php
            $hlthFlyout = $f('Health & Clinic', [
                'Overview'         => route('admin.health.index'),
                'Medical Records'  => route('admin.health.records'),
                'Medication Stock' => route('admin.health.stock'),
                'Incidents'        => route('admin.health.incidents'),
                'Screenings'       => route('admin.health.screenings'),
                'Analytics'        => route('admin.health.analytics'),
            ]);
            $hlthActive = $is('admin.health');
        @endphp
        <button @click="open=!open" class="nav-item {{ $hlthActive ? 'active' : '' }}"
            data-flyout="{{ $hlthFlyout }}">
            <div class="nav-icon {{ $ic['rose'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                </svg>
            </div>
            <span class="nav-item-text">Health & Clinic</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            <a href="{{ route('admin.health.index') }}"
                class="nav-sub-item {{ $route === 'admin.health.index' || $is('admin.health.sick-bay') ? 'active' : '' }}">Overview</a>
            <a href="{{ route('admin.health.records') }}"
                class="nav-sub-item {{ $is('admin.health.records') || $is('admin.health.show') ? 'active' : '' }}">Medical Records</a>
            <a href="{{ route('admin.health.stock') }}"
                class="nav-sub-item {{ $is('admin.health.stock') ? 'active' : '' }}">Medication Stock</a>
            <a href="{{ route('admin.health.incidents') }}"
                class="nav-sub-item {{ $is('admin.health.incidents') ? 'active' : '' }}">Incidents</a>
            <a href="{{ route('admin.health.screenings') }}"
                class="nav-sub-item {{ $is('admin.health.screenings') ? 'active' : '' }}">Screenings</a>
            <a href="{{ route('admin.health.analytics') }}"
                class="nav-sub-item {{ $is('admin.health.analytics') ? 'active' : '' }}">Analytics</a>
        </div>
    </div>
@endcan

{{-- ── ELECTIONS ── --}}
@canany(['manage_elections', 'vote_in_elections', 'view_election_results'])
<div class="nav-section">Elections</div>
@php
    $elActive   = $is('admin.elections') && !$is('admin.elections.positions') && !$is('admin.elections.candidates') && $route !== 'admin.elections.declare' && $route !== 'admin.elections.live';
    $posActive  = $is('admin.elections.positions');
    $canActive  = $is('admin.elections.candidates');
    $resActive  = $route === 'admin.elections.declare' || $is('admin.elections.results');
    $liveActive = $route === 'admin.elections.live';
    $anyElActive = $is('admin.elections');

    $elFlyout = ['Elections' => route('admin.elections.index')];
    if (auth()->user()->can('manage_elections')) {
        $elFlyout['Positions']  = route('admin.elections.positions');
        $elFlyout['Candidates'] = route('admin.elections.candidates');
        $elFlyout['Live']       = route('admin.elections.live');
    }
    if (auth()->user()->canAny(['manage_elections', 'view_election_results'])) {
        $elFlyout['Results'] = route('admin.elections.declare');
    }
@endphp
<div x-data="{ open: {{ $anyElActive ? 'true' : 'false' }} }">
    <button @click="open=!open"
            class="nav-item {{ $anyElActive ? 'active' : '' }}"
            data-flyout="{{ $f('Elections', $elFlyout) }}">
        <div class="nav-icon {{ $ic['purple'] }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
            </svg>
        </div>
        <span class="nav-item-text">Elections</span>
        <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
             viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
    </button>
    <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
        <a href="{{ route('admin.elections.index') }}"
           class="nav-sub-item {{ $elActive ? 'active' : '' }}">Elections</a>
        @can('manage_elections')
        <a href="{{ route('admin.elections.positions') }}"
           class="nav-sub-item {{ $posActive ? 'active' : '' }}">Positions</a>
        <a href="{{ route('admin.elections.candidates') }}"
           class="nav-sub-item {{ $canActive ? 'active' : '' }}">Candidates</a>
        @endcan
        @canany(['manage_elections', 'view_election_results'])
        <a href="{{ route('admin.elections.declare') }}"
           class="nav-sub-item {{ $resActive ? 'active' : '' }}">Results</a>
        @endcanany
        @can('manage_elections')
        <a href="{{ route('admin.elections.live') }}"
           class="nav-sub-item {{ $liveActive ? 'active' : '' }} flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse flex-shrink-0"></span>
            Live
        </a>
        @endcan
    </div>
</div>
@endcanany

{{-- ── ENGAGEMENT ── --}}
@canany(['send_announcements', 'view_events', 'manage_calendar'])
<div class="nav-section">Engagement</div>
@endcanany

@can('send_announcements')
    <div x-data="{ open: {{ $is('admin.communication') || $route === 'admin.tutoring.index' ? 'true' : 'false' }} }">
        <button @click="open=!open"
            class="nav-item {{ $is('admin.communication') || $route === 'admin.tutoring.index' ? 'active' : '' }}"
            data-flyout="{{ $f('Communication', ['Overview' => route('admin.communication.index'), 'WhatsApp Log' => route('admin.communication.whatsapp-log'), 'Peer Tutoring' => route('admin.tutoring.index')]) }}">
            <div class="nav-icon {{ $ic['violet'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
            </div>
            <span class="nav-item-text">Communication</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            <a href="{{ route('admin.communication.index') }}"
                class="nav-sub-item {{ $route === 'admin.communication.index' ? 'active' : '' }}">Overview</a>
            <a href="{{ route('admin.communication.whatsapp-log') }}"
                class="nav-sub-item {{ $route === 'admin.communication.whatsapp-log' ? 'active' : '' }}">WhatsApp Log</a>
            <a href="{{ route('admin.tutoring.index') }}"
                class="nav-sub-item {{ $route === 'admin.tutoring.index' ? 'active' : '' }}">Peer Tutoring</a>
        </div>
    </div>
@endcan

@can('view_events')
    <a href="{{ route('admin.events.index') }}" class="nav-item {{ $is('admin.events') ? 'active' : '' }}"
        data-flyout="{{ $f('Events', ['All Events' => route('admin.events.index'), 'New Event' => route('admin.events.create')]) }}">
        <div class="nav-icon {{ $ic['teal'] }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
        </div>
        <span class="nav-item-text">Events</span>
    </a>
@endcan

@can('manage_calendar')
    <a href="{{ route('admin.calendar.index') }}" class="nav-item {{ $is('admin.calendar') ? 'active' : '' }}"
        data-flyout="{{ $f('Calendar', ['Calendar' => route('admin.calendar.index')]) }}">
        <div class="nav-icon {{ $ic['pink'] ?? 'bg-pink-100 text-pink-600' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
        </div>
        <span class="nav-item-text">Calendar</span>
    </a>
@endcan

{{-- ── PTA ── --}}
@canany(['manage_pta', 'view_pta'])
<div class="nav-section">PTA</div>
@php $ptaOpen = str_starts_with($route, 'admin.pta'); @endphp
    <div class="nav-item-wrap" x-data="{ open: {{ $ptaOpen ? 'true' : 'false' }} }">
        <button @click="open = !open"
            class="nav-item {{ $ptaOpen ? 'active' : '' }}"
            data-flyout="{{ $f('PTA', ['Dashboard' => route('admin.pta.index'), 'Members' => route('admin.pta.members'), 'Meetings' => route('admin.pta.meetings'), 'Finance' => route('admin.pta.finance'), 'Projects' => route('admin.pta.projects')]) }}">
            <div class="nav-icon {{ $ic['sky'] ?? '' }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <span class="nav-item-text">PTA</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            <a href="{{ route('admin.pta.index') }}" class="nav-sub-item {{ $route === 'admin.pta.index' ? 'active' : '' }}">Dashboard</a>
            <a href="{{ route('admin.pta.members') }}" class="nav-sub-item {{ $is('admin.pta.members') ? 'active' : '' }}">Members</a>
            <a href="{{ route('admin.pta.meetings') }}" class="nav-sub-item {{ str_starts_with($route, 'admin.pta.meetings') ? 'active' : '' }}">Meetings</a>
            <a href="{{ route('admin.pta.finance') }}" class="nav-sub-item {{ $is('admin.pta.finance') ? 'active' : '' }}">Finance</a>
            <a href="{{ route('admin.pta.bulk-dues') }}" class="nav-sub-item {{ $is('admin.pta.bulk-dues') ? 'active' : '' }}">Bulk Dues</a>
            <a href="{{ route('admin.pta.donations') }}" class="nav-sub-item {{ $is('admin.pta.donations') ? 'active' : '' }}">Donations</a>
            <a href="{{ route('admin.pta.projects') }}" class="nav-sub-item {{ str_starts_with($route, 'admin.pta.projects') ? 'active' : '' }}">Projects</a>
        </div>
    </div>
@endcanany

{{-- ── ALUMNI ── --}}
@can('view_alumni')
<div class="nav-section">Alumni</div>
    @php
        $alumniOpen = $is('admin.alumni');
        $alumniPending = auth()->user()->can('approve_alumni_signups') ? \App\Models\Alumni::pending()->count() : 0;
        $canManageAlumni = auth()->user()->can('manage_alumni');
        $alumniMentorsPending = $canManageAlumni ? \App\Models\AlumniMentor::where('status', 'pending')->count() : 0;
        $alumniOppsPending = $canManageAlumni ? \App\Models\AlumniOpportunity::where('status', 'pending')->count() : 0;
    @endphp
    <div x-data="{ open: {{ $alumniOpen ? 'true' : 'false' }} }">
        <button @click="open=!open" class="nav-item {{ $alumniOpen ? 'active' : '' }}"
            data-flyout="{{ $f('Alumni', array_filter([
                'Overview' => route('admin.alumni.overview'),
                'Analytics' => route('admin.alumni.analytics'),
                'Directory' => route('admin.alumni.directory.index'),
                'Year Groups' => route('admin.alumni.year-groups.index'),
                'Association' => route('admin.alumni.association.index'),
                'Dues' => auth()->user()->can('manage_alumni_finance') ? route('admin.alumni.dues.index') : null,
                'Fundraising' => auth()->user()->can('manage_alumni_finance') ? route('admin.alumni.fundraising.index') : null,
                'Mentorship' => auth()->user()->can('manage_alumni') ? route('admin.alumni.mentorship.index') : null,
                'Opportunities' => auth()->user()->can('manage_alumni') ? route('admin.alumni.opportunities.index') : null,
                'Communication' => auth()->user()->can('send_alumni_messages') ? route('admin.alumni.communication.index') : null,
                'Import' => auth()->user()->can('manage_alumni') ? route('admin.alumni.import.index') : null,
                'Settings' => route('admin.alumni.settings'),
            ])) }}">
            <div class="nav-icon {{ $ic['cyan'] }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </div>
            <span class="nav-item-text">
                Alumni
                @if($alumniPending > 0)<span class="nav-badge">{{ $alumniPending }}</span>@endif
            </span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            <a href="{{ route('admin.alumni.overview') }}" class="nav-sub-item {{ $is('admin.alumni.overview') ? 'active' : '' }}">Overview</a>
            <a href="{{ route('admin.alumni.analytics') }}" class="nav-sub-item {{ $is('admin.alumni.analytics') ? 'active' : '' }}">Analytics</a>
            <a href="{{ route('admin.alumni.directory.index') }}" class="nav-sub-item {{ $is('admin.alumni.directory') ? 'active' : '' }}">Directory</a>
            <a href="{{ route('admin.alumni.year-groups.index') }}" class="nav-sub-item {{ $is('admin.alumni.year-groups') ? 'active' : '' }}">Year Groups</a>
            <a href="{{ route('admin.alumni.association.index') }}" class="nav-sub-item {{ $is('admin.alumni.association') ? 'active' : '' }}">Association</a>
            @can('manage_alumni_finance')
            <a href="{{ route('admin.alumni.dues.index') }}" class="nav-sub-item {{ $is('admin.alumni.dues') ? 'active' : '' }}">Dues</a>
            <a href="{{ route('admin.alumni.fundraising.index') }}" class="nav-sub-item {{ $is('admin.alumni.fundraising') ? 'active' : '' }}">Fundraising</a>
            @endcan
            @can('approve_alumni_signups')
            <a href="{{ route('admin.alumni.signups.index') }}" class="nav-sub-item {{ $is('admin.alumni.signups') ? 'active' : '' }}">
                Pending Sign-ups
                @if($alumniPending > 0)<span class="nav-badge" style="background:rgba(245,158,11,.85)">{{ $alumniPending }}</span>@endif
            </a>
            @endcan
            @can('manage_alumni')
            <a href="{{ route('admin.alumni.mentorship.index') }}" class="nav-sub-item {{ $is('admin.alumni.mentorship') ? 'active' : '' }}">
                Mentorship
                @if($alumniMentorsPending > 0)<span class="nav-badge" style="background:rgba(245,158,11,.85)">{{ $alumniMentorsPending }}</span>@endif
            </a>
            <a href="{{ route('admin.alumni.opportunities.index') }}" class="nav-sub-item {{ $is('admin.alumni.opportunities') ? 'active' : '' }}">
                Opportunities
                @if($alumniOppsPending > 0)<span class="nav-badge" style="background:rgba(245,158,11,.85)">{{ $alumniOppsPending }}</span>@endif
            </a>
            @endcan
            @can('send_alumni_messages')
            <a href="{{ route('admin.alumni.communication.index') }}" class="nav-sub-item {{ $is('admin.alumni.communication') ? 'active' : '' }}">Communication</a>
            @endcan
            @can('manage_alumni')
            <a href="{{ route('admin.alumni.import.index') }}" class="nav-sub-item {{ $is('admin.alumni.import') ? 'active' : '' }}">Import</a>
            @endcan
            <a href="{{ route('admin.alumni.settings') }}" class="nav-sub-item {{ $is('admin.alumni.settings') ? 'active' : '' }}">Settings</a>
        </div>
    </div>
@endcan

{{-- ── LETTERS ── --}}
@can('view_letters')
<div class="nav-section">Letters</div>
    <a href="{{ route('admin.letters.index') }}" class="nav-item {{ $is('admin.letters') ? 'active' : '' }}"
        data-flyout="{{ $f('Letters', ['All Letters' => route('admin.letters.index'), 'Log New Letter' => route('admin.letters.create'), 'Templates' => route('admin.letters.templates.index'), 'Reports' => route('admin.letters.analytics'), 'Settings' => route('admin.letters.settings')]) }}">
        <div class="nav-icon {{ $ic['amber'] }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
        </div>
        <span class="nav-item-text">
            Letters
            @if ($pendingLetters > 0)
                <span class="nav-badge">{{ $pendingLetters }}</span>
            @endif
        </span>
    </a>
@endcan

{{-- ── INVENTORY ── --}}
@can('view_inventory')
<div class="nav-section">Inventory</div>
    @php $invOpen = $is('admin.inventory'); @endphp
    <div x-data="{ open: {{ $invOpen ? 'true' : 'false' }} }">
        <button @click="open=!open" class="nav-item {{ $invOpen ? 'active' : '' }}"
            data-flyout="{{ $f('Inventory', ['All Items' => route('admin.inventory.index'), 'Low Stock' => route('admin.inventory.low-stock'), 'Issue Stock' => route('admin.inventory.index')]) }}">
            <div class="nav-icon {{ $ic['amber'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
            <span class="nav-item-text">
                Inventory
                @php $invTotal = $invPendingApprovals + $lowStock + $invExpiringBatches; @endphp
                @if ($invTotal > 0)
                    <span class="nav-badge" style="background:{{ $invPendingApprovals > 0 ? 'rgba(239,68,68,.85)' : 'rgba(245,158,11,.85)' }}">{{ $invTotal }}</span>
                @endif
            </span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            <a href="{{ route('admin.inventory.index') }}" class="nav-sub-item {{ $is('admin.inventory.index') ? 'active' : '' }}">Items</a>
            <a href="{{ route('admin.inventory.issuances') }}" class="nav-sub-item {{ $is('admin.inventory.issuances') ? 'active' : '' }}">Issuances</a>
            @can('issue_inventory')
            <a href="{{ route('admin.inventory.bulk-issue') }}" class="nav-sub-item {{ $is('admin.inventory.bulk-issue') ? 'active' : '' }}">Bulk Issue</a>
            @endcan
            <a href="{{ route('admin.inventory.low-stock') }}" class="nav-sub-item {{ $is('admin.inventory.low-stock') ? 'active' : '' }}">
                Low Stock
                @if($lowStock > 0)<span class="nav-badge" style="background:rgba(245,158,11,.85)">{{ $lowStock }}</span>@endif
            </a>
            <a href="{{ route('admin.inventory.expiry') }}" class="nav-sub-item {{ $is('admin.inventory.expiry') ? 'active' : '' }}">
                Expiry Report
                @if($invExpiringBatches > 0)<span class="nav-badge" style="background:rgba(234,88,12,.85)">{{ $invExpiringBatches }}</span>@endif
            </a>
            <a href="{{ route('admin.inventory.purchases') }}" class="nav-sub-item {{ $is('admin.inventory.purchases') ? 'active' : '' }}">Purchases</a>
            <a href="{{ route('admin.inventory.analytics') }}" class="nav-sub-item {{ $is('admin.inventory.analytics') ? 'active' : '' }}">Analytics</a>
            @can('manage_inventory')
            <a href="{{ route('admin.inventory.vendors') }}" class="nav-sub-item {{ $is('admin.inventory.vendors') ? 'active' : '' }}">Vendors</a>
            <a href="{{ route('admin.inventory.reorder-requests') }}" class="nav-sub-item {{ $is('admin.inventory.reorder-requests') ? 'active' : '' }}">Reorder Requests</a>
            <a href="{{ route('admin.inventory.approvals') }}" class="nav-sub-item {{ $is('admin.inventory.approvals') ? 'active' : '' }}">
                Approvals
                @if($invPendingApprovals > 0)<span class="nav-badge">{{ $invPendingApprovals }}</span>@endif
            </a>
            <a href="{{ route('admin.inventory.stock-audits') }}" class="nav-sub-item {{ $is('admin.inventory.stock-audits') ? 'active' : '' }}">Stock Audits</a>
            <a href="{{ route('admin.inventory.budget') }}" class="nav-sub-item {{ $is('admin.inventory.budget') ? 'active' : '' }}">Budget</a>
            <a href="{{ route('admin.inventory.settings') }}" class="nav-sub-item {{ $is('admin.inventory.settings') ? 'active' : '' }}">Settings</a>
            @endcan
        </div>
    </div>
@endcan

{{-- ── LIBRARY ── --}}
@canany(['view_library', 'manage_library', 'issue_books', 'manage_books'])
<div class="nav-section">Library</div>
    @php $libOpen = $is('admin.library'); @endphp
    <div x-data="{ open: {{ $libOpen ? 'true' : 'false' }} }">
        <button @click="open=!open" class="nav-item {{ $libOpen ? 'active' : '' }}"
            data-flyout="{{ $f('Library', ['Books' => route('admin.library.books'), 'Lending Desk' => route('admin.library.desk'), 'Issue Book' => route('admin.library.issue'), 'Return Book' => route('admin.library.return-form'), 'Clearance' => route('admin.library.clearance')]) }}">
            <div class="nav-icon {{ $ic['indigo'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
            </div>
            <span class="nav-item-text">
                Library
                @php $libTotal = $overdueBooks + $libUnpaidFines; @endphp
                @if ($libTotal > 0)
                    <span class="nav-badge">{{ $libTotal }}</span>
                @endif
            </span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            <a href="{{ route('admin.library.books') }}" class="nav-sub-item {{ $is('admin.library.books') ? 'active' : '' }}">Books</a>
            @can('issue_books')
            <a href="{{ route('admin.library.desk') }}" class="nav-sub-item {{ $is('admin.library.desk') ? 'active' : '' }}">Lending Desk</a>
            <a href="{{ route('admin.library.issue') }}" class="nav-sub-item {{ $is('admin.library.issue') ? 'active' : '' }}">Issue Book</a>
            <a href="{{ route('admin.library.return-form') }}" class="nav-sub-item {{ $is('admin.library.return-form') ? 'active' : '' }}">Return Book</a>
            @endcan
            <a href="{{ route('admin.library.overdue') }}" class="nav-sub-item {{ $is('admin.library.overdue') ? 'active' : '' }}">
                Overdue
                @if($overdueBooks > 0)<span class="nav-badge" style="background:rgba(239,68,68,.85)">{{ $overdueBooks }}</span>@endif
            </a>
            <a href="{{ route('admin.library.fines') }}" class="nav-sub-item {{ $is('admin.library.fines') ? 'active' : '' }}">
                Fines
                @if($libUnpaidFines > 0)<span class="nav-badge" style="background:rgba(245,158,11,.85)">{{ $libUnpaidFines }}</span>@endif
            </a>
            <a href="{{ route('admin.library.reservations') }}" class="nav-sub-item {{ $is('admin.library.reservations') ? 'active' : '' }}">Reservations</a>
            <a href="{{ route('admin.library.clearance') }}" class="nav-sub-item {{ $is('admin.library.clearance') ? 'active' : '' }}">Clearance</a>
            @can('issue_books')
            <a href="{{ route('admin.library.bulk-issue') }}" class="nav-sub-item {{ $is('admin.library.bulk-issue') ? 'active' : '' }}">Bulk Issue</a>
            @endcan
            <a href="{{ route('admin.library.analytics') }}" class="nav-sub-item {{ $is('admin.library.analytics') ? 'active' : '' }}">Analytics</a>
            <a href="{{ route('admin.library.accession-register') }}" class="nav-sub-item {{ $is('admin.library.accession-register') ? 'active' : '' }}">Accession Register</a>
            @can('manage_library')
            <a href="{{ route('admin.library.stock-audits') }}" class="nav-sub-item {{ $is('admin.library.stock-audits') ? 'active' : '' }}">Stock Audits</a>
            <a href="{{ route('admin.library.budget') }}" class="nav-sub-item {{ $is('admin.library.budget') ? 'active' : '' }}">Budget</a>
            <a href="{{ route('admin.library.settings') }}" class="nav-sub-item {{ $is('admin.library.settings') ? 'active' : '' }}">Settings</a>
            @endcan
        </div>
    </div>
@endcanany

{{-- ── TRANSPORT ── --}}
@can('view_transport')
<div class="nav-section">Transport</div>
    <a href="{{ route('admin.transport.index') }}" class="nav-item {{ $is('admin.transport') ? 'active' : '' }}"
        data-flyout="{{ $f('Transport', ['Routes' => route('admin.transport.index'), 'Unallocated Students' => route('admin.transport.index')]) }}">
        <div class="nav-icon {{ $ic['sky'] }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
        </div>
        <span class="nav-item-text">Transport</span>
    </a>
@endcan

{{-- ── SYSTEM ── --}}
@canany(['manage_users', 'manage_roles', 'view_audit_logs', 'manage_settings', 'view_reports', 'manage_fee_waivers'])
<div class="nav-section">System</div>
@endcanany

@canany(['manage_users', 'manage_roles'])
    <div x-data="{ open: {{ $is('admin.users') || $is('admin.roles') ? 'true' : 'false' }} }">
        <button @click="open=!open" class="nav-item {{ $is('admin.users') || $is('admin.roles') ? 'active' : '' }}"
            data-flyout="{{ $f('User Management', ['Users' => route('admin.users.index'), 'Roles & Permissions' => route('admin.roles.index')]) }}">
            <div class="nav-icon {{ $ic['violet'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            </div>
            <span class="nav-item-text">User Management</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            @can('manage_users')
                <a href="{{ route('admin.users.index') }}"
                    class="nav-sub-item {{ $is('admin.users') ? 'active' : '' }}">Users</a>
            @endcan
            @can('manage_roles')
                <a href="{{ route('admin.roles.index') }}"
                    class="nav-sub-item {{ $is('admin.roles') ? 'active' : '' }}">Roles & Permissions</a>
            @endcan
        </div>
    </div>
@endcanany

@can('view_audit_logs')
    <a href="{{ route('admin.audit.index') }}" class="nav-item {{ $is('admin.audit') ? 'active' : '' }}"
        data-flyout="{{ $f('Audit', ['Audit Logs' => route('admin.audit.index'), 'Login History' => route('admin.audit.login-history')]) }}">
        <div class="nav-icon {{ $ic['sky'] }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
        </div>
        <span class="nav-item-text">Audit Logs</span>
    </a>
@endcan

@can('view_reports')
    <a href="{{ route('admin.report-builder.index') }}" class="nav-item {{ $is('admin.report-builder') ? 'active' : '' }}"
        data-flyout="{{ $f('Report Builder', ['Build Report' => route('admin.report-builder.index')]) }}">
        <div class="nav-icon {{ $ic['cyan'] ?? 'bg-cyan-100 text-cyan-600' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
        </div>
        <span class="nav-item-text">Report Builder</span>
    </a>
@endcan

@can('manage_fee_waivers')
    <a href="{{ route('admin.bulk-ops.index') }}" class="nav-item {{ $is('admin.bulk-ops') ? 'active' : '' }}"
        data-flyout="{{ $f('Bulk Operations', ['Fee Waivers' => route('admin.bulk-ops.index')]) }}">
        <div class="nav-icon {{ $ic['orange'] ?? 'bg-orange-100 text-orange-600' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
            </svg>
        </div>
        <span class="nav-item-text">Bulk Operations</span>
    </a>
@endcan

@can('manage_settings')
    <div x-data="{ open: {{ $is('admin.settings') ? 'true' : 'false' }} }">
        <button @click="open=!open"
                class="nav-item {{ $is('admin.settings') ? 'active' : '' }}"
                data-flyout="{{ $f('Settings', [
                    'School Settings'    => route('admin.settings.index'),
                    'Admission Settings' => route('admin.settings.admission'),
                    'Grading Settings'   => route('admin.settings.grading'),
                    'Integrations'       => route('admin.settings.integrations'),
                    'General Config'     => route('admin.settings.general'),
                    'Notifications'      => route('admin.settings.notifications'),
                ]) }}">
            <div class="nav-icon {{ $ic['indigo'] }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <span class="nav-item-text">Settings</span>
            <svg :class="{ 'rotate-90': open }" class="nav-chevron" width="14" height="14" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        <div x-show="open" x-collapse class="nav-sub-group mt-0.5 space-y-0.5">
            {{-- School Settings --}}
            <a href="{{ route('admin.settings.index') }}"
               class="nav-sub-item {{ $route === 'admin.settings.index' ? 'active' : '' }}">
                <svg class="w-3.5 h-3.5 mr-1.5 opacity-60 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                School Settings
            </a>
            {{-- Admission Settings --}}
            <a href="{{ route('admin.settings.admission') }}"
               class="nav-sub-item {{ $is('admin.settings.admission') ? 'active' : '' }}">
                <svg class="w-3.5 h-3.5 mr-1.5 opacity-60 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                Admission Settings
            </a>
            {{-- Grading Settings --}}
            <a href="{{ route('admin.settings.grading') }}"
               class="nav-sub-item {{ $is('admin.settings.grading') ? 'active' : '' }}">
                <svg class="w-3.5 h-3.5 mr-1.5 opacity-60 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                Grading Settings
            </a>
            {{-- Integrations --}}
            <a href="{{ route('admin.settings.integrations') }}"
               class="nav-sub-item {{ $is('admin.settings.integrations') ? 'active' : '' }}">
                <svg class="w-3.5 h-3.5 mr-1.5 opacity-60 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                Integrations
            </a>
            <a href="{{ route('admin.settings.notifications') }}"
               class="nav-sub-item {{ $is('admin.settings.notifications') ? 'active' : '' }}">
                <svg class="w-3.5 h-3.5 mr-1.5 opacity-60 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                Notifications
            </a>
            <a href="{{ route('admin.settings.general') }}"
               class="nav-sub-item {{ $is('admin.settings.general') ? 'active' : '' }}">
                <svg class="w-3.5 h-3.5 mr-1.5 opacity-60 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                General Config
            </a>
        </div>
    </div>
@endcan

@can('manage_schools')
    <a href="{{ route('super_admin.schools.index') }}"
       class="nav-item {{ $is('super_admin.') ? 'active' : '' }}">
        <div class="nav-icon bg-red-50 text-red-600 dark:bg-red-500/20 dark:text-red-400">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
            </svg>
        </div>
        <span class="nav-item-text">Super Admin</span>
    </a>
@endcan
