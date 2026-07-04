<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Events\DisciplineRecordCreated;
use App\Models\{DisciplineRecord, DisciplineOffense, DisciplineReward, Student, SchoolClass};
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class DisciplineController extends Controller {
    public function __construct(private AuditService $audit) {}

    // ── Index ─────────────────────────────────────────────────────────────────

    public function index(Request $request) {
        $this->authorize('view_discipline');

        $records = DisciplineRecord::with(['student.class', 'offense', 'reportedBy'])
            ->when($request->student_id, fn($q) => $q->where('student_id', $request->student_id))
            ->when(!$request->student_id && $request->search, fn($q) => $q->whereHas('student', fn($s) => $s->where('full_name', 'like', "%{$request->search}%")))
            ->when($request->severity, fn($q) => $q->where('severity', $request->severity))
            ->when($request->status,   fn($q) => $q->where('status',   $request->status))
            ->when($request->class_id, fn($q) => $q->whereHas('student', fn($s) => $s->where('class_id', $request->class_id)))
            ->when($request->notified === 'yes', fn($q) => $q->where('parent_notified', true))
            ->when($request->notified === 'no',  fn($q) => $q->where('parent_notified', false))
            ->orderByDesc('incident_date')
            ->paginate(config('school-erp.pagination.default', 20))
            ->withQueryString();

        $offenses = DisciplineOffense::where('is_active', true)->orderBy('name')->get();
        $classes  = SchoolClass::where('is_active', true)->orderBy('name')->get();

        $mapStudent = fn($s) => [
            'id'    => $s->id,
            'name'  => $s->full_name,
            'index' => $s->index_number,
            'class' => $s->class?->name ?? '',
        ];

        $studentsJson = Student::where('is_active', true)
            ->select('id', 'full_name', 'index_number', 'class_id')
            ->with('class:id,name')
            ->orderBy('full_name')
            ->get()
            ->map($mapStudent)
            ->values()
            ->toJson();

        $disciplineStudentsJson = Student::where('is_active', true)
            ->whereHas('disciplineRecords')
            ->select('id', 'full_name', 'index_number', 'class_id')
            ->with('class:id,name')
            ->orderBy('full_name')
            ->get()
            ->map($mapStudent)
            ->values()
            ->toJson();

        $total      = DisciplineRecord::count();
        $openCount  = DisciplineRecord::where('status', 'open')->orWhereNull('status')->count();
        $grossCount = DisciplineRecord::where('severity', 'gross_misconduct')->count();
        $notifTotal = DisciplineRecord::where('parent_notified', true)->count();
        $notifRate  = $total > 0 ? round(($notifTotal / $total) * 100) : 0;

        return view('admin.discipline.index', compact(
            'records', 'offenses', 'classes', 'studentsJson', 'disciplineStudentsJson',
            'total', 'openCount', 'grossCount', 'notifRate'
        ));
    }

    // ── Bulk Actions ──────────────────────────────────────────────────────────

    public function bulkAction(Request $request) {
        $this->authorize('manage_discipline');
        $ids    = array_filter(array_map('intval', $request->input('ids', [])));
        $action = $request->input('action', '');

        if (empty($ids)) return back()->with('error', 'No records selected.');

        if ($action === 'delete') {
            DisciplineRecord::whereIn('id', $ids)->delete();
            return back()->with('success', count($ids) . ' record(s) deleted.');
        }

        if ($action === 'notify') {
            DisciplineRecord::whereIn('id', $ids)->update(['parent_notified' => true]);
            return back()->with('success', 'Parent notification marked for ' . count($ids) . ' record(s).');
        }

        if (str_starts_with($action, 'status:')) {
            $status = substr($action, 7);
            $valid  = ['open', 'under_review', 'action_taken', 'closed'];
            if (!in_array($status, $valid)) return back()->with('error', 'Invalid status.');
            DisciplineRecord::whereIn('id', $ids)->update(['status' => $status]);
            return back()->with('success', count($ids) . ' record(s) updated to "' . ucfirst(str_replace('_', ' ', $status)) . '".');
        }

        return back()->with('error', 'Unknown action.');
    }

    // ── Bulk Offense Actions ──────────────────────────────────────────────────

    public function bulkOffenseAction(Request $request) {
        $this->authorize('manage_discipline');
        $ids    = array_filter(array_map('intval', $request->input('ids', [])));
        $action = $request->input('action', '');

        if (empty($ids)) return back()->with('error', 'No offense types selected.');

        if ($action === 'activate') {
            DisciplineOffense::whereIn('id', $ids)->update(['is_active' => true]);
            return back()->with('success', count($ids) . ' offense type(s) activated.');
        }

        if ($action === 'deactivate') {
            DisciplineOffense::whereIn('id', $ids)->update(['is_active' => false]);
            return back()->with('success', count($ids) . ' offense type(s) deactivated.');
        }

        if ($action === 'delete') {
            $withRecords = DisciplineOffense::whereIn('id', $ids)->whereHas('records')->count();
            DisciplineOffense::whereIn('id', $ids)->whereDoesntHave('records')->delete();
            $deleted = count($ids) - $withRecords;
            $msg = $deleted . ' offense type(s) deleted.';
            if ($withRecords > 0) $msg .= ' ' . $withRecords . ' skipped (have attached records).';
            return back()->with('success', $msg);
        }

        return back()->with('error', 'Unknown action.');
    }

    // ── Records CRUD ──────────────────────────────────────────────────────────

    public function storeRecord(Request $request) {
        $this->authorize('manage_discipline');
        $data = $request->validate([
            'student_id'            => 'required|exists:students,id',
            'discipline_offense_id' => 'required|exists:discipline_offenses,id',
            'severity'              => 'required|in:minor,moderate,serious,gross_misconduct',
            'incident_date'         => 'required|date|before_or_equal:today',
            'time_of_incident'      => 'nullable|date_format:H:i,H:i:s',
            'location'              => 'nullable|string|max:200',
            'description'           => 'required|string|min:10',
            'action_taken'          => 'nullable|string',
            'sanction_type'         => 'nullable|in:none,verbal_warning,written_warning,detention,suspension,community_service,counselling,expulsion,deboardenisation',
            'sanction_start_date'   => 'nullable|date',
            'sanction_end_date'     => 'nullable|date|after_or_equal:sanction_start_date',
            'sanctions'             => 'nullable|string',
            'witnessed_by'          => 'nullable|string|max:200',
        ]);
        $data['reported_by'] = auth()->id();
        $data['status']      = 'open';
        $record = DisciplineRecord::create($data);
        event(new DisciplineRecordCreated($record));
        $this->audit->log('discipline.record_created', $record);

        if (in_array($data['severity'], ['serious', 'gross_misconduct'])) {
            $student = \App\Models\Student::find($data['student_id']);
            \App\Services\NotificationService::sendToSchoolAdmins('discipline_action', 'Discipline: ' . ucfirst(str_replace('_', ' ', $data['severity'])),
                ($student?->full_name ?? 'A student') . ' has been reported for a ' . str_replace('_', ' ', $data['severity']) . ' offense.',
                ['priority' => $data['severity'] === 'gross_misconduct' ? 'danger' : 'warning', 'module' => 'discipline', 'icon' => 'shield']);
        }

        return back()->with('success', 'Incident logged successfully.');
    }

    public function updateRecord(Request $request, DisciplineRecord $record) {
        $this->authorize('manage_discipline');
        $data = $request->validate([
            'discipline_offense_id' => 'required|exists:discipline_offenses,id',
            'severity'              => 'required|in:minor,moderate,serious,gross_misconduct',
            'incident_date'         => 'required|date|before_or_equal:today',
            'time_of_incident'      => 'nullable|date_format:H:i,H:i:s',
            'location'              => 'nullable|string|max:200',
            'description'           => 'required|string|min:10',
            'action_taken'          => 'nullable|string',
            'sanction_type'         => 'nullable|in:none,verbal_warning,written_warning,detention,suspension,community_service,counselling,expulsion,deboardenisation',
            'sanction_start_date'   => 'nullable|date',
            'sanction_end_date'     => 'nullable|date|after_or_equal:sanction_start_date',
            'sanction_completed'    => 'nullable|boolean',
            'sanctions'             => 'nullable|string',
            'witnessed_by'          => 'nullable|string|max:200',
        ]);
        $data['sanction_completed'] = $request->boolean('sanction_completed');
        $record->update($data);
        return back()->with('success', 'Record updated.');
    }

    public function destroyRecord(DisciplineRecord $record) {
        $this->authorize('manage_discipline');
        $record->delete();
        return back()->with('success', 'Record deleted.');
    }

    public function updateStatus(Request $request, DisciplineRecord $record) {
        $this->authorize('manage_discipline');
        $validated = $request->validate(['status' => 'required|in:open,under_review,action_taken,closed']);
        $record->update([
            'status'      => $validated['status'],
            'resolved_at' => $validated['status'] === 'closed' ? now() : null,
            'resolved_by' => $validated['status'] === 'closed' ? auth()->id() : null,
        ]);
        return back()->with('success', 'Status updated.');
    }

    public function resendNotification(DisciplineRecord $record) {
        $this->authorize('manage_discipline');
        event(new DisciplineRecordCreated($record));
        $record->increment('notification_attempts');
        return back()->with('success', 'Notification queued for resend.');
    }

    public function generateLetter(DisciplineRecord $record) {
        $this->authorize('view_discipline');
        $record->load(['student.class', 'student.primaryGuardian', 'offense', 'reportedBy']);
        $school = current_school();
        $pdf = Pdf::loadView('admin.discipline.letter', compact('record', 'school'))
                  ->setPaper('A4', 'portrait')
                  ->setOptions([
                      'margin_top'           => 0,
                      'margin_right'         => 0,
                      'margin_bottom'        => 0,
                      'margin_left'          => 0,
                      'isHtml5ParserEnabled' => true,
                      'isRemoteEnabled'      => true,
                  ]);
        $filename = 'Discipline_Letter_' . $record->student->index_number . '_' . $record->incident_date->format('Ymd') . '.pdf';
        return $pdf->stream($filename);
    }

    // ── Rewards ───────────────────────────────────────────────────────────────

    public function storeReward(Request $request) {
        $this->authorize('manage_discipline');
        $data = $request->validate([
            'student_id'  => 'required|exists:students,id',
            'reward_type' => 'required|string|max:150',
            'description' => 'required|string',
            'award_date'  => 'required|date',
        ]);
        DisciplineReward::create(array_merge($data, ['awarded_by' => auth()->id()]));
        return back()->with('success', 'Commendation recorded.');
    }

    // ── Offense Types ─────────────────────────────────────────────────────────

    public function offenses() {
        $this->authorize('manage_discipline');
        $offenses = DisciplineOffense::withCount('records')->orderBy('name')->get();
        $counts = [
            'total'    => $offenses->count(),
            'active'   => $offenses->where('is_active', true)->count(),
            'minor'    => $offenses->where('severity', 'minor')->count(),
            'moderate' => $offenses->where('severity', 'moderate')->count(),
            'serious'  => $offenses->where('severity', 'serious')->count(),
            'gross'    => $offenses->where('severity', 'gross_misconduct')->count(),
        ];
        return view('admin.discipline.offenses', compact('offenses', 'counts'));
    }

    public function storeOffense(Request $request) {
        $this->authorize('manage_discipline');
        $data = $request->validate([
            'name'        => 'required|string|max:200',
            'description' => 'nullable|string',
            'severity'    => 'required|in:minor,moderate,serious,gross_misconduct',
        ]);
        DisciplineOffense::create(array_merge($data, ['is_active' => true]));
        return back()->with('success', 'Offense type added.');
    }

    public function updateOffense(Request $request, DisciplineOffense $offense) {
        $this->authorize('manage_discipline');
        $data = $request->validate([
            'name'        => 'required|string|max:200',
            'description' => 'nullable|string',
            'severity'    => 'required|in:minor,moderate,serious,gross_misconduct',
        ]);
        $offense->update($data);
        return back()->with('success', 'Offense type updated.');
    }

    public function destroyOffense(DisciplineOffense $offense) {
        $this->authorize('manage_discipline');
        if ($offense->records()->exists()) {
            return back()->with('error', 'Cannot delete: this offense type has existing records attached to it.');
        }
        $offense->delete();
        return back()->with('success', 'Offense type deleted.');
    }

    public function toggleOffense(DisciplineOffense $offense) {
        $this->authorize('manage_discipline');
        $offense->update(['is_active' => !$offense->is_active]);
        return back()->with('success', $offense->is_active ? 'Offense deactivated.' : 'Offense activated.');
    }

    // ── Student History ───────────────────────────────────────────────────────

    public function studentHistory(Student $student) {
        $this->authorize('view_discipline');
        $records = DisciplineRecord::where('student_id', $student->id)
            ->with(['offense', 'reportedBy', 'resolvedBy'])
            ->orderByDesc('incident_date')
            ->get();
        $rewards = DisciplineReward::where('student_id', $student->id)
            ->with('awardedBy')
            ->orderByDesc('award_date')
            ->get();
        $offenses           = DisciplineOffense::where('is_active', true)->orderBy('name')->get();
        $isRepeatOffender   = $records->count() >= 3;
        $openCount          = $records->where('status', 'open')->count() + $records->whereNull('status')->count();
        $pendingSanctions   = $records->filter(fn($r) => ($r->sanction_type ?? 'none') !== 'none' && !$r->sanction_completed)->count();
        return view('admin.discipline.student', compact(
            'student', 'records', 'rewards', 'offenses',
            'isRepeatOffender', 'openCount', 'pendingSanctions'
        ));
    }

    // ── Export ────────────────────────────────────────────────────────────────

    public function exportExcel(Request $request)
    {
        $this->authorize('view_discipline');

        $records = DisciplineRecord::with(['student.class', 'offense', 'reportedBy'])
            ->when($request->student_id, fn($q) => $q->where('student_id', $request->student_id))
            ->when(!$request->student_id && $request->search, fn($q) => $q->whereHas('student', fn($s) => $s->where('full_name', 'like', "%{$request->search}%")))
            ->when($request->severity, fn($q) => $q->where('severity', $request->severity))
            ->when($request->status,   fn($q) => $q->where('status',   $request->status))
            ->when($request->class_id, fn($q) => $q->whereHas('student', fn($s) => $s->where('class_id', $request->class_id)))
            ->when($request->notified === 'yes', fn($q) => $q->where('parent_notified', true))
            ->when($request->notified === 'no',  fn($q) => $q->where('parent_notified', false))
            ->orderByDesc('incident_date')
            ->limit(2000)
            ->get();

        $school = current_school();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Discipline Records');
        $sheet->setShowGridlines(false);

        $lastCol = 'J';

        // Row 1: School name banner
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($school->name ?? 'SCHOOL'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        // Row 2: Subtitle strip
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Discipline Records Report     |     Generated: ' . now()->format('d M Y, H:i') . '     |     ' . $records->count() . ' records');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '065F46']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']],
            'alignment' => ['horizontal' => 'center'],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Row 3: Spacer
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Row 4: Headers
        $headers = ['#', 'Incident Date', 'Student', 'Class', 'Offense', 'Severity', 'Status', 'Sanction', 'Parent Notified', 'Reported By'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue(chr(65 + $i) . '4', $h);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F2937']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);
        $sheet->freezePane('B5');

        // Column widths
        $widths = [5, 14, 25, 15, 22, 16, 14, 18, 16, 20];
        foreach ($widths as $i => $w) $sheet->getColumnDimension(chr(65 + $i))->setWidth($w);

        // Data rows
        $row = 5;
        foreach ($records as $i => $r) {
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $r->incident_date?->format('d M Y'));
            $sheet->setCellValue("C{$row}", $r->student?->full_name);
            $sheet->setCellValue("D{$row}", $r->student?->class?->name);
            $sheet->setCellValue("E{$row}", $r->offense?->name);
            $sheet->setCellValue("F{$row}", ucfirst(str_replace('_', ' ', $r->severity ?? '')));
            $sheet->setCellValue("G{$row}", ucfirst(str_replace('_', ' ', $r->status ?? 'open')));
            $sheet->setCellValue("H{$row}", ucfirst(str_replace('_', ' ', $r->sanction_type ?? 'none')));
            $sheet->setCellValue("I{$row}", $r->parent_notified ? 'Yes' : 'No');
            $sheet->setCellValue("J{$row}", $r->reportedBy?->name);

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F0FDF4']],
                ]);
            }
            $row++;
        }

        // Styling
        $sheet->getStyle("A5:{$lastCol}" . max($row - 1, 5))->getFont()->setSize(9);
        $sheet->getStyle("A4:{$lastCol}" . max($row - 1, 5))->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => 'E5E7EB']],
                'outline'    => ['borderStyle' => 'medium', 'color' => ['rgb' => '059669']],
            ],
        ]);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            'discipline-records-' . now()->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    // ── Analytics ─────────────────────────────────────────────────────────────

    public function analytics() {
        $this->authorize('view_discipline');

        $bySeverity = DisciplineRecord::selectRaw('severity, COUNT(*) as count')
            ->groupBy('severity')->pluck('count', 'severity');

        $byStatus = DisciplineRecord::selectRaw('COALESCE(status,\'open\') as status, COUNT(*) as count')
            ->groupBy('status')->pluck('count', 'status');

        $byClass = DisciplineRecord::join('students', 'discipline_records.student_id', '=', 'students.id')
            ->join('classes', 'students.class_id', '=', 'classes.id')
            ->where('discipline_records.school_id', auth()->user()->school_id)
            ->selectRaw('classes.name as class_name, COUNT(*) as count')
            ->groupBy('classes.name')->orderByDesc('count')->limit(10)->get();

        $byOffense = DisciplineRecord::join('discipline_offenses', 'discipline_records.discipline_offense_id', '=', 'discipline_offenses.id')
            ->where('discipline_records.school_id', auth()->user()->school_id)
            ->selectRaw('discipline_offenses.name as offense_name, COUNT(*) as count')
            ->groupBy('discipline_offenses.name')->orderByDesc('count')->limit(10)->get();

        $repeatOffenders = DisciplineRecord::with('student.class')
            ->selectRaw('student_id, COUNT(*) as incident_count')
            ->groupBy('student_id')->having('incident_count', '>=', 3)
            ->orderByDesc('incident_count')->limit(10)->get();

        $monthlyTrend = DisciplineRecord::selectRaw("DATE_FORMAT(incident_date, '%Y-%m') as month, COUNT(*) as count")
            ->where('incident_date', '>=', now()->subMonths(12))
            ->groupBy('month')->orderBy('month')->get();

        $total       = DisciplineRecord::count();
        $openCount   = DisciplineRecord::where(fn($q) => $q->where('status', 'open')->orWhereNull('status'))->count();
        $closedCount = DisciplineRecord::where('status', 'closed')->count();
        $grossCount  = DisciplineRecord::where('severity', 'gross_misconduct')->count();

        return view('admin.discipline.analytics', compact(
            'bySeverity', 'byStatus', 'byClass', 'byOffense',
            'repeatOffenders', 'monthlyTrend',
            'total', 'openCount', 'closedCount', 'grossCount'
        ));
    }
}
