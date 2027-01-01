<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Book;
use App\Models\BookBorrowing;
use App\Models\BookReservation;
use App\Models\CoordinatorSubject;
use App\Models\Department;
use App\Models\DisciplineRecord;
use App\Models\FeeSchedule;
use App\Models\FinanceExpense;
use App\Models\FinancePayment;
use App\Models\HealthIncident;
use App\Support\Sql;
use App\Models\HealthRecord;
use App\Models\House;
use App\Models\InventoryBatch;
use App\Models\InventoryBudget;
use App\Models\InventoryCategory;
use App\Models\InventoryIssuance;
use App\Models\InventoryReorderRequest;
use App\Models\PtaDonation;
use App\Models\PtaDue;
use App\Models\PtaExpense;
use App\Models\PtaMeeting;
use App\Models\PtaMember;
use App\Models\PtaProject;
use App\Models\PtaResolution;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\TimetableSlot;
use App\Models\TimetableSubstitution;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function detectRole(User $user): string
    {
        $detected = match (true) {
            $user->can('manage_settings') => 'admin',
            $user->can('manage_finance') => 'finance',
            $user->can('manage_health') => 'health',
            $user->can('manage_library') => 'librarian',
            $user->can('view_inventory') => 'storekeeper',
            $user->can('manage_pta') => 'pta',
            $user->can('manage_houses') && ! $user->staff?->house_id => 'senior_house',
            (bool) $user->staff?->house_id => 'house_master',
            $this->isSubjectCoordinator($user) => 'coordinator',
            $this->isDepartmentHead($user) => 'hod',
            (bool) $user->staff?->class_id => 'class_teacher',
            Staff::where('user_id', $user->id)->whereHas('subjects')->exists() => 'subject_teacher',
            default => null,
        };

        if ($detected) {
            return $detected;
        }

        // Fallback: check Spatie roles
        $spatie = $user->getRoleNames()->first();
        if ($spatie) {
            $roleMap = [
                'school_admin' => 'admin', 'super_admin' => 'admin', 'headmaster' => 'admin',
                'assistant_headmaster' => 'admin', 'hod' => 'hod', 'class_teacher' => 'class_teacher',
                'subject_teacher' => 'subject_teacher', 'librarian' => 'librarian',
                'storekeeper' => 'storekeeper', 'house_master' => 'house_master',
                'house_mistress' => 'house_master', 'senior_house_master' => 'senior_house',
                'senior_house_mistress' => 'senior_house', 'subject_coordinator' => 'coordinator',
                'health_clinic' => 'health', 'pta' => 'pta', 'pta_treasurer' => 'pta',
            ];
            if (isset($roleMap[$spatie])) {
                return $roleMap[$spatie];
            }
        }

        // Final fallback: check user.role DB field
        $dbRole = strtolower($user->role ?? '');
        $dbMap = [
            'admin' => 'admin', 'hod' => 'hod', 'librarian' => 'librarian',
            'storekeeper' => 'storekeeper', 'finance' => 'finance',
        ];

        return $dbMap[$dbRole] ?? 'admin';
    }

    private function isSubjectCoordinator(User $user): bool
    {
        return Subject::where('coordinator_id', $user->id)->exists()
            || CoordinatorSubject::where('staff_id', Staff::where('user_id', $user->id)->value('id'))->exists();
    }

    private function isDepartmentHead(User $user): bool
    {
        $staff = Staff::where('user_id', $user->id)->first();

        return $staff && Department::where('id', $staff->department_id)->exists();
    }

    // ── Widget data methods ─────────────────────────────────────────

    public function adminData(): array
    {
        $term = Term::where('is_active', true)->first();
        $today = today();

        $students = Student::where('is_active', true)->count();
        $staff = Staff::where('status', 'active')->count();
        $income = $term ? FinancePayment::where('term_id', $term->id)->sum('amount') : 0;
        $expense = $term ? FinanceExpense::where('term_id', $term->id)->sum('amount') : 0;

        $att = Attendance::whereDate('date', $today)->selectRaw("
            SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status='absent' THEN 1 ELSE 0 END) as absent
        ")->first();

        $attRate = ($att->present + $att->absent) > 0 ? round($att->present / ($att->present + $att->absent) * 100) : 0;

        $gradeEntered = $term ? DB::table('grades')->where('term_id', $term->id)->count() : 0;
        $gradeTotal = DB::table('student_subjects')
            ->join('students', 'students.id', '=', 'student_subjects.student_id')
            ->where('students.is_active', true)->count();
        $gradePct = $gradeTotal > 0 ? round($gradeEntered / $gradeTotal * 100) : 0;

        $subsToday = TimetableSubstitution::whereDate('date', $today)->count();
        $discipline = DisciplineRecord::whereMonth('created_at', now()->month)->count();

        $monthlyIncome = FinancePayment::selectRaw(Sql::month('payment_date') . ' as m, SUM(amount) as t')
            ->where('payment_date', '>=', now()->subMonths(6))
            ->groupBy('m')->orderBy('m')->pluck('t', 'm')->toArray();

        return compact('students', 'staff', 'income', 'expense', 'att', 'attRate',
            'gradeEntered', 'gradeTotal', 'gradePct', 'subsToday', 'discipline', 'monthlyIncome', 'term');
    }

    public function financeData(): array
    {
        $term = Term::where('is_active', true)->first();
        $income = $term ? FinancePayment::where('term_id', $term->id)->sum('amount') : 0;
        $expense = $term ? FinanceExpense::where('term_id', $term->id)->sum('amount') : 0;
        $todayCollected = FinancePayment::whereDate('payment_date', today())->sum('amount');
        $todayCount = FinancePayment::whereDate('payment_date', today())->count();

        $topDebtors = [];
        if ($term) {
            $totalFee = FeeSchedule::where('term_id', $term->id)->where('is_active', true)->sum('amount');
            if ($totalFee > 0) {
                $topDebtors = DB::table('students')
                    ->leftJoin('finance_payments', fn ($j) => $j->on('students.id', '=', 'finance_payments.student_id')->where('finance_payments.term_id', $term->id))
                    ->where('students.is_active', true)->where('students.admission_status', 'admitted')
                    ->selectRaw('students.id, students.full_name, COALESCE(SUM(finance_payments.amount),0) as paid')
                    ->groupBy('students.id', 'students.full_name')
                    ->havingRaw('paid < ?', [$totalFee])
                    ->orderBy('paid')
                    ->limit(10)->get()
                    ->map(fn ($s) => ['name' => $s->full_name, 'paid' => $s->paid, 'owed' => $totalFee - $s->paid]);
            }
        }

        $monthlyIncome = FinancePayment::selectRaw(Sql::month('payment_date') . ' as m, SUM(amount) as t')
            ->where('payment_date', '>=', now()->subMonths(6))
            ->groupBy('m')->orderBy('m')->pluck('t', 'm')->toArray();
        $monthlyExpense = FinanceExpense::selectRaw(Sql::month('expense_date') . ' as m, SUM(amount) as t')
            ->where('expense_date', '>=', now()->subMonths(6))
            ->groupBy('m')->orderBy('m')->pluck('t', 'm')->toArray();

        $incomeByCategory = $term ? FinancePayment::where('term_id', $term->id)
            ->join('finance_categories', 'finance_payments.finance_category_id', '=', 'finance_categories.id')
            ->selectRaw('finance_categories.name as cat, SUM(finance_payments.amount) as total')
            ->groupBy('cat')->orderByDesc('total')->limit(6)->pluck('total', 'cat')->toArray() : [];

        $paymentMethods = $term ? FinancePayment::where('term_id', $term->id)
            ->selectRaw('payment_method, COUNT(*) as cnt, SUM(amount) as total')
            ->groupBy('payment_method')->orderByDesc('total')->pluck('total', 'payment_method')->toArray() : [];

        $dailyIncome = FinancePayment::selectRaw('DATE(payment_date) as d, SUM(amount) as t')
            ->where('payment_date', '>=', now()->subDays(14))
            ->groupBy('d')->orderBy('d')->pluck('t', 'd')->toArray();

        $collectionRate = 0;
        if ($term) {
            $totalExpected = FeeSchedule::where('term_id', $term->id)->where('is_active', true)->sum('amount')
                * Student::where('is_active', true)->where('admission_status', 'admitted')->count();
            $collectionRate = $totalExpected > 0 ? round($income / $totalExpected * 100) : 0;
        }

        return compact('income', 'expense', 'todayCollected', 'todayCount', 'topDebtors',
            'monthlyIncome', 'monthlyExpense', 'term',
            'incomeByCategory', 'paymentMethods', 'dailyIncome', 'collectionRate');
    }

    public function classTeacherData(User $user): array
    {
        $staff = Staff::where('user_id', $user->id)->first();
        $classId = $staff?->class_id;
        $class = $classId ? SchoolClass::find($classId) : null;
        if (! $class) {
            return ['class' => null];
        }

        $studentCount = Student::where('class_id', $classId)->where('is_active', true)->count();
        $att = Attendance::whereDate('date', today())->whereHas('student', fn ($q) => $q->where('class_id', $classId))
            ->selectRaw("SUM(status='present') as present, SUM(status='absent') as absent, SUM(status='late') as late")->first();

        $days = TimetableSlot::activeDays();
        $today = strtolower(now()->format('l'));
        $todaySlots = TimetableSlot::where('class_id', $classId)
            ->where('teacher_id', $user->id)->where('day', $today)
            ->with(['period', 'subject'])->get()->sortBy(fn ($s) => $s->period?->sort_order);

        $term = Term::where('is_active', true)->first();
        $gradeStatus = [];
        if ($term) {
            $subjects = DB::table('class_subjects')->where('class_id', $classId)->pluck('subject_id');
            foreach ($subjects as $sid) {
                $entered = DB::table('grades')->where('term_id', $term->id)->where('subject_id', $sid)
                    ->whereIn('student_id', Student::where('class_id', $classId)->where('is_active', true)->pluck('id'))->count();
                $subName = Subject::find($sid)?->name ?? '?';
                $gradeStatus[] = ['subject' => $subName, 'entered' => $entered, 'total' => $studentCount, 'pct' => $studentCount > 0 ? round($entered / $studentCount * 100) : 0];
            }
        }

        $atRisk = Student::where('class_id', $classId)->where('is_active', true)
            ->whereHas('disciplineRecords', fn ($q) => $q->where('created_at', '>=', now()->subDays(30)))
            ->with('disciplineRecords')->limit(5)->get();

        return compact('class', 'studentCount', 'att', 'todaySlots', 'gradeStatus', 'atRisk');
    }

    public function subjectTeacherData(User $user): array
    {
        $today = strtolower(now()->format('l'));
        $todaySlots = TimetableSlot::where('teacher_id', $user->id)->where('day', $today)
            ->with(['period', 'class_', 'subject'])->get()->sortBy(fn ($s) => $s->period?->sort_order);

        $workload = TimetableSlot::teacherWorkload($user->id);
        $term = Term::where('is_active', true)->first();

        $myClasses = TimetableSlot::where('teacher_id', $user->id)
            ->select('class_id', 'subject_id')->distinct()->with(['class_', 'subject'])->get();

        $gradeStatus = [];
        if ($term) {
            foreach ($myClasses as $mc) {
                $studentCount = Student::where('class_id', $mc->class_id)->where('is_active', true)->count();
                $entered = DB::table('grades')->where('term_id', $term->id)->where('subject_id', $mc->subject_id)
                    ->whereIn('student_id', Student::where('class_id', $mc->class_id)->pluck('id'))->count();
                $gradeStatus[] = [
                    'class' => $mc->class_?->name, 'subject' => $mc->subject?->name,
                    'entered' => $entered, 'total' => $studentCount,
                    'pct' => $studentCount > 0 ? round($entered / $studentCount * 100) : 0,
                ];
            }
        }

        $subToday = TimetableSubstitution::whereDate('date', today())
            ->where(fn ($q) => $q->where('original_teacher_id', $user->id)->orWhere('substitute_teacher_id', $user->id))
            ->with(['slot.class_', 'slot.subject', 'slot.period'])->get();

        return compact('todaySlots', 'workload', 'myClasses', 'gradeStatus', 'subToday');
    }

    public function hodData(User $user): array
    {
        $staff = Staff::where('user_id', $user->id)->first();
        $deptId = $staff?->department_id;
        $dept = $deptId ? Department::find($deptId) : null;
        if (! $dept) {
            return ['dept' => null];
        }

        $subjectIds = Subject::where('department_id', $deptId)->pluck('id');
        $deptTeachers = Staff::where('department_id', $deptId)->where('status', 'active')->with('user')->get();
        $term = Term::where('is_active', true)->first();

        $subjectStats = [];
        if ($term) {
            foreach ($subjectIds as $sid) {
                $subName = Subject::find($sid)?->name;
                $avg = DB::table('grades')->where('term_id', $term->id)->where('subject_id', $sid)->avg('total_score');
                $passCount = DB::table('grades')->where('term_id', $term->id)->where('subject_id', $sid)->where('total_score', '>=', 50)->count();
                $totalCount = DB::table('grades')->where('term_id', $term->id)->where('subject_id', $sid)->count();
                $subjectStats[] = ['name' => $subName, 'avg' => round($avg ?? 0, 1), 'pass_rate' => $totalCount > 0 ? round($passCount / $totalCount * 100) : 0, 'entries' => $totalCount];
            }
        }

        $teacherWorkloads = [];
        foreach ($deptTeachers as $t) {
            if (! $t->user) {
                continue;
            }
            $periods = TimetableSlot::where('teacher_id', $t->user_id)->count();
            $max = $t->user->max_weekly_periods ?? 30;
            $teacherWorkloads[] = ['name' => $t->user->name, 'periods' => $periods, 'max' => $max, 'pct' => $max > 0 ? round($periods / $max * 100) : 0];
        }

        return compact('dept', 'subjectStats', 'deptTeachers', 'teacherWorkloads', 'subjectIds');
    }

    public function coordinatorData(User $user): array
    {
        $subjectIds = Subject::where('coordinator_id', $user->id)->pluck('id');
        if ($subjectIds->isEmpty()) {
            $staffId = Staff::where('user_id', $user->id)->value('id');
            $subjectIds = CoordinatorSubject::where('staff_id', $staffId)->pluck('subject_id');
        }
        $subjects = Subject::whereIn('id', $subjectIds)->get();
        $term = Term::where('is_active', true)->first();

        $classStats = [];
        if ($term) {
            foreach ($subjectIds as $sid) {
                $classes = DB::table('class_subjects')->where('subject_id', $sid)->pluck('class_id');
                foreach ($classes as $cid) {
                    $className = SchoolClass::find($cid)?->name;
                    $subName = Subject::find($sid)?->name;
                    $avg = DB::table('grades')->where('term_id', $term->id)->where('subject_id', $sid)
                        ->whereIn('student_id', Student::where('class_id', $cid)->pluck('id'))->avg('total_score');
                    $total = DB::table('grades')->where('term_id', $term->id)->where('subject_id', $sid)
                        ->whereIn('student_id', Student::where('class_id', $cid)->pluck('id'))->count();
                    $pass = DB::table('grades')->where('term_id', $term->id)->where('subject_id', $sid)
                        ->whereIn('student_id', Student::where('class_id', $cid)->pluck('id'))->where('total_score', '>=', 50)->count();
                    $classStats[] = ['class' => $className, 'subject' => $subName, 'avg' => round($avg ?? 0, 1), 'pass_rate' => $total > 0 ? round($pass / $total * 100) : 0, 'entries' => $total];
                }
            }
        }

        $teachers = DB::table('class_subjects')->whereIn('subject_id', $subjectIds)->whereNotNull('teacher_id')
            ->join('users', 'users.id', '=', 'class_subjects.teacher_id')
            ->select('users.id', 'users.name')->distinct()->get();

        return compact('subjects', 'classStats', 'teachers');
    }

    public function seniorHouseData(): array
    {
        $houses = House::with('color')->withCount('students')->get();
        $discipline = DisciplineRecord::whereMonth('created_at', now()->month)
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status='resolved' THEN 1 ELSE 0 END) as resolved")
            ->first();

        $houseAttendance = [];
        foreach ($houses as $h) {
            $studentIds = Student::where('house_id', $h->id)->where('is_active', true)->pluck('id');
            $present = Attendance::whereDate('date', today())->whereIn('student_id', $studentIds)->where('status', 'present')->count();
            $total = Attendance::whereDate('date', today())->whereIn('student_id', $studentIds)->count();
            $houseAttendance[$h->id] = ['present' => $present, 'total' => $total, 'pct' => $total > 0 ? round($present / $total * 100) : 0];
        }

        return compact('houses', 'discipline', 'houseAttendance');
    }

    public function houseMasterData(User $user): array
    {
        $staff = Staff::where('user_id', $user->id)->first();
        $house = $staff?->house_id ? House::with('color')->withCount('students')->find($staff->house_id) : null;
        if (! $house) {
            return ['house' => null];
        }

        $studentIds = Student::where('house_id', $house->id)->where('is_active', true)->pluck('id');
        $att = Attendance::whereDate('date', today())->whereIn('student_id', $studentIds)
            ->selectRaw("SUM(status='present') as present, SUM(status='absent') as absent, SUM(status='late') as late")->first();

        $recentDiscipline = DisciplineRecord::whereIn('student_id', $studentIds)
            ->with('student')->latest()->limit(5)->get();

        $memberCount = $studentIds->count();

        return compact('house', 'att', 'recentDiscipline', 'memberCount');
    }

    public function storekeeperData(): array
    {
        $schoolId = auth()->user()?->school_id;

        // Stock summary — exclude expired batches from counts and value
        $itemStocks = DB::table('inventory_items')
            ->where('inventory_items.school_id', $schoolId)
            ->where('inventory_items.is_active', true)
            ->leftJoin('inventory_batches', function ($j) {
                $j->on('inventory_items.id', '=', 'inventory_batches.inventory_item_id')
                    ->where('inventory_batches.quantity_remaining', '>', 0)
                    ->where(fn ($q) => $q->whereNull('inventory_batches.expiry_date')
                        ->orWhere('inventory_batches.expiry_date', '>=', today()));
            })
            ->select('inventory_items.id', 'inventory_items.name',
                'inventory_items.reorder_level', 'inventory_items.unit_of_measurement',
                'inventory_items.inventory_category_id')
            ->selectRaw('COALESCE(SUM(inventory_batches.quantity_remaining), 0) as stock')
            ->selectRaw('COALESCE(SUM(inventory_batches.quantity_remaining * inventory_batches.unit_cost), 0) as value')
            ->groupBy('inventory_items.id', 'inventory_items.name',
                'inventory_items.reorder_level', 'inventory_items.unit_of_measurement',
                'inventory_items.inventory_category_id')
            ->get();

        $totalItems = $itemStocks->count();
        $lowStock = $itemStocks->filter(fn ($i) => $i->stock > 0 && $i->stock <= $i->reorder_level)->count();
        $outOfStock = $itemStocks->filter(fn ($i) => $i->stock <= 0)->count();
        $totalValue = (float) $itemStocks->sum('value');

        // Fix: use correct field name quantity_issued, filter approved only
        $recentIssues = InventoryIssuance::with(['item:id,name,unit_of_measurement', 'issuedBy:id,name'])
            ->where('status', 'approved')
            ->orderByDesc('issued_date')->orderByDesc('id')
            ->limit(8)->get();

        $lowStockItems = $itemStocks->filter(fn ($i) => $i->stock > 0 && $i->stock <= $i->reorder_level)->sortBy('stock')->values();
        $outOfStockItems = $itemStocks->filter(fn ($i) => $i->stock <= 0)->values();

        // Today's activity
        $todayIssued = InventoryIssuance::where('status', 'approved')->whereDate('issued_date', today())->sum('quantity_issued');
        $todayReceived = InventoryBatch::whereDate('received_date', today())->sum('quantity_received');

        // Expiring batches (next 30 days)
        $expiringBatches = InventoryBatch::with('item:id,name')
            ->where('school_id', $schoolId)
            ->where('quantity_remaining', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>=', today())
            ->where('expiry_date', '<=', today()->addDays(30))
            ->orderBy('expiry_date')
            ->limit(5)->get()
            ->map(fn ($b) => ['name' => $b->item?->name, 'qty' => $b->quantity_remaining, 'days' => today()->diffInDays($b->expiry_date)]);

        // Pending actions
        $pendingApprovals = InventoryIssuance::where('status', 'pending')->count();
        $pendingReorders = InventoryReorderRequest::where('status', 'pending')->count();

        // 6-month issuance trend (approved only)
        $months = collect();
        for ($i = 5; $i >= 0; $i--) {
            $months->push(now()->subMonths($i)->format('Y-m'));
        }
        $trendRaw = InventoryIssuance::where('status', 'approved')
            ->where('issued_date', '>=', now()->subMonths(6)->startOfMonth())
            ->selectRaw("DATE_FORMAT(issued_date, '%Y-%m') as month, SUM(quantity_issued) as total")
            ->groupBy('month')->pluck('total', 'month');
        $monthlyTrend = $months->mapWithKeys(fn ($m) => [$m => (int) ($trendRaw[$m] ?? 0)]);

        // Last 7 days daily issuances
        $weekRaw = InventoryIssuance::where('status', 'approved')
            ->where('issued_date', '>=', today()->subDays(6))
            ->selectRaw('DATE(issued_date) as day, SUM(quantity_issued) as total')
            ->groupBy('day')->pluck('total', 'day');
        $weeklyTrend = collect();
        for ($i = 6; $i >= 0; $i--) {
            $d = today()->subDays($i)->toDateString();
            $weeklyTrend->put(today()->subDays($i)->format('D'), (int) ($weekRaw[$d] ?? 0));
        }

        // Stock by category (value)
        $categories = InventoryCategory::where('school_id', $schoolId)->orderBy('name')->get(['id', 'name']);
        $catValueMap = $itemStocks->groupBy('inventory_category_id')
            ->map(fn ($g) => ['value' => (float) $g->sum('value'), 'items' => $g->count()]);
        $stockByCategory = $categories->map(fn ($c) => [
            'name' => $c->name,
            'value' => (float) ($catValueMap[$c->id]['value'] ?? 0),
            'items' => (int) ($catValueMap[$c->id]['items'] ?? 0),
        ])->filter(fn ($c) => $c['value'] > 0 || $c['items'] > 0)->values();

        // Top 5 consumed items (last 90 days)
        $topConsumed = InventoryIssuance::where('status', 'approved')
            ->where('issued_date', '>=', now()->subDays(90))
            ->selectRaw('inventory_item_id, SUM(quantity_issued) as total')
            ->groupBy('inventory_item_id')->orderByDesc('total')->limit(5)
            ->with('item:id,name,unit_of_measurement')->get()
            ->map(fn ($r) => ['name' => $r->item?->name ?? '—', 'total' => (int) $r->total, 'unit' => $r->item?->unit_of_measurement]);

        // Active budget
        $activeBudget = InventoryBudget::with('academicYear')->get()
            ->first(function ($b) {
                [$s, $e] = $b->periodRange();

                return $s && $e && today()->between($s, $e);
            });
        $budgetInfo = $activeBudget ? [
            'label' => $activeBudget->academicYear?->name ?? 'General',
            'allocated' => (float) $activeBudget->allocated_amount,
            'spent' => $activeBudget->spent(),
            'pct' => $activeBudget->allocated_amount > 0
                ? min(100, round($activeBudget->spent() / $activeBudget->allocated_amount * 100)) : 0,
        ] : null;

        return compact(
            'totalItems', 'lowStock', 'outOfStock', 'totalValue',
            'recentIssues', 'lowStockItems', 'outOfStockItems',
            'todayIssued', 'todayReceived',
            'expiringBatches', 'pendingApprovals', 'pendingReorders',
            'monthlyTrend', 'weeklyTrend', 'stockByCategory', 'topConsumed',
            'budgetInfo'
        );
    }

    public function librarianData(): array
    {
        $totalBooks = Book::count();
        $totalCopies = Book::sum('quantity');
        $activeBorrowings = BookBorrowing::whereNull('returned_date')->count();
        $overdue = BookBorrowing::whereNull('returned_date')->where('due_date', '<', today())->count();

        $issuedToday = BookBorrowing::whereDate('borrowed_date', today())->count();
        $returnedToday = BookBorrowing::whereDate('returned_date', today())->count();
        $issuedThisMonth = BookBorrowing::whereMonth('borrowed_date', now()->month)->whereYear('borrowed_date', now()->year)->count();

        $overdueBooks = BookBorrowing::whereNull('returned_date')
            ->where('due_date', '<', today())
            ->with(['book', 'student'])
            ->orderBy('due_date')
            ->limit(10)->get();

        $recentActivity = BookBorrowing::with(['book', 'student'])
            ->orderByDesc('created_at')
            ->limit(10)->get();

        $popularBooks = Book::withCount('borrowings')
            ->orderByDesc('borrowings_count')
            ->limit(8)->get();

        $lowStock = Book::where('quantity', '<=', 2)->orderBy('quantity')->limit(10)->get();

        $monthlyStats = BookBorrowing::selectRaw("DATE_FORMAT(borrowed_date, '%Y-%m') as month, COUNT(*) as count")
            ->where('borrowed_date', '>=', now()->subMonths(6))
            ->groupBy('month')->orderBy('month')->pluck('count', 'month');

        $categoryBreakdown = Book::selectRaw('COALESCE(category, "Uncategorized") as cat, COUNT(*) as count, SUM(quantity) as copies')
            ->groupBy('cat')->orderByDesc('count')->limit(8)->get();

        // ── Trend deltas ──────────────────────────────────────────────────
        $issuedYesterday = BookBorrowing::whereDate('borrowed_date', today()->subDay())->count();
        $issuedLastMonth = BookBorrowing::whereMonth('borrowed_date', now()->subMonth()->month)
            ->whereYear('borrowed_date', now()->subMonth()->year)->count();
        $overdueLastWeek = BookBorrowing::whereNull('returned_date')
            ->where('due_date', '<', today()->subDays(7))->where('due_date', '>=', today()->subDays(14))->count();

        $trends = [
            'issued_today' => $this->pctDelta($issuedToday, $issuedYesterday),
            'issued_month' => $this->pctDelta($issuedThisMonth, $issuedLastMonth),
            'overdue' => $this->pctDelta($overdue, $overdueLastWeek),
        ];

        // ── Last 7 days issued/returned, for a small chart ──────────────────
        $last7 = collect(range(6, 0))->map(function ($daysAgo) {
            $date = today()->subDays($daysAgo);

            return [
                'label' => $date->format('D'),
                'issued' => BookBorrowing::whereDate('borrowed_date', $date)->count(),
                'returned' => BookBorrowing::whereDate('returned_date', $date)->count(),
            ];
        });

        // ── Borrower mix (student vs staff), active loans ───────────────────
        $borrowerMix = BookBorrowing::whereNull('returned_date')
            ->selectRaw('borrower_type, COUNT(*) as count')
            ->groupBy('borrower_type')->pluck('count', 'borrower_type');

        // ── Average loan duration (returned items, last 90 days) ────────────
        $avgLoanDays = (float) BookBorrowing::whereNotNull('returned_date')
            ->where('returned_date', '>=', now()->subDays(90))
            ->selectRaw('AVG(DATEDIFF(returned_date, borrowed_date)) as avg_days')
            ->value('avg_days') ?? 0;

        // ── Pending reservations awaiting pickup/queue ──────────────────────
        $pendingReservations = BookReservation::whereIn('status', ['waiting', 'ready'])
            ->with(['book:id,title', 'student:id,full_name'])
            ->orderByDesc('created_at')
            ->limit(6)->get();
        $reservationsCount = BookReservation::whereIn('status', ['waiting', 'ready'])->count();

        return compact(
            'totalBooks', 'totalCopies', 'activeBorrowings', 'overdue',
            'issuedToday', 'returnedToday', 'issuedThisMonth',
            'overdueBooks', 'recentActivity', 'popularBooks', 'lowStock',
            'monthlyStats', 'categoryBreakdown', 'trends', 'last7',
            'borrowerMix', 'avgLoanDays', 'pendingReservations', 'reservationsCount'
        );
    }

    private function pctDelta(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    public function healthData(): array
    {
        $totalRecords = HealthRecord::count();
        $conditions = HealthRecord::whereNotNull('medical_conditions')->where('medical_conditions', '!=', '')->count();
        $allergies = HealthRecord::whereNotNull('allergies')->where('allergies', '!=', '')->count();

        $incidents = HealthIncident::whereMonth('created_at', now()->month)->count();
        $recentIncidents = HealthIncident::with('student')->latest()->limit(5)->get();

        return compact('totalRecords', 'conditions', 'allergies', 'incidents', 'recentIncidents');
    }

    public function ptaData(): array
    {
        $totalMembers = PtaMember::where('status', 'active')->count();
        $executives = PtaMember::where('status', 'active')->where('role', '!=', 'member')->with('user')->get();

        $nextMeeting = PtaMeeting::where('meeting_date', '>=', today())->where('status', 'scheduled')->orderBy('meeting_date')->first();
        $upcomingMeetings = PtaMeeting::where('meeting_date', '>=', today())->where('status', 'scheduled')->orderBy('meeting_date')->limit(5)
            ->withCount(['attendances', 'attendances as rsvp_yes_count' => fn ($q) => $q->where('rsvp_status', 'yes')])->get();

        $duesIncome = (float) PtaDue::sum('paid_amount');
        $duesTarget = (float) PtaDue::sum('amount');
        $duesPct = $duesTarget > 0 ? round($duesIncome / $duesTarget * 100) : 0;
        $donationsTotal = (float) PtaDonation::sum('amount');
        // Rejected expenses were never spent
        $expenses = (float) PtaExpense::where('approval_status', '!=', 'rejected')->sum('amount');
        $balance = $duesIncome + $donationsTotal - $expenses;
        $owingAmount = (float) PtaDue::whereIn('status', ['unpaid', 'partial'])->sum(DB::raw('amount - paid_amount'));
        $owingCount = PtaDue::whereIn('status', ['unpaid', 'partial'])->distinct()->count('member_id');
        $pendingExpenses = PtaExpense::where('approval_status', 'pending')->count();

        $activeProjects = PtaProject::where('status', 'active')->count();
        $projects = PtaProject::whereIn('status', ['approved', 'active'])->orderByDesc('progress_percent')->limit(4)->get();
        // Resolutions have no school_id: scope them through their meeting
        $pendingResolutions = PtaResolution::whereHas('meeting')->where('status', 'pending')->count();
        $recentDonations = PtaDonation::latest('donation_date')->limit(5)->get();

        return compact(
            'totalMembers', 'executives', 'nextMeeting', 'upcomingMeetings',
            'duesIncome', 'duesTarget', 'duesPct', 'expenses', 'balance',
            'activeProjects', 'pendingResolutions', 'recentDonations',
            'donationsTotal', 'owingAmount', 'owingCount', 'pendingExpenses', 'projects'
        );
    }
}
