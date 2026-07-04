<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Events\HealthVisitRecorded;
use App\Models\{HealthRecord, HealthVisit, HealthIncident, HealthScreening, HealthScreeningResult, ClinicMedication, ClinicStockMovement, VisitMedication, VaccinationRecord, Student, SchoolClass};
use App\Services\{AuditService, HealthService};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class HealthController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private HealthService $health,
    ) {}

    // ── Dashboard / Overview ──────────────────────────────────────────────

    public function index(Request $request): View|\Illuminate\Http\Response
    {
        $this->authorize('view_health');

        $visits = HealthVisit::with(['student.class', 'recordedBy', 'attendingStaff'])
            ->when($request->student_id, fn($q) => $q->where('student_id', $request->student_id))
            ->when(!$request->student_id && $request->search, fn($q) =>
                $q->whereHas('student', fn($s) =>
                    $s->where('full_name', 'like', "%{$request->search}%")
                      ->orWhere('index_number', 'like', "%{$request->search}%")
                ))
            ->when($request->type,      fn($q) => $q->where('visit_type', $request->type))
            ->when($request->class_id,  fn($q) => $q->whereHas('student', fn($s) => $s->where('class_id', $request->class_id)))
            ->when($request->date_from, fn($q) => $q->whereDate('visit_date', '>=', $request->date_from))
            ->when($request->date_to,   fn($q) => $q->whereDate('visit_date', '<=', $request->date_to))
            ->orderByDesc('visit_date')->orderByDesc('id')
            ->paginate(config('school-erp.pagination.default', 20))
            ->withQueryString();

        $admitted   = $this->health->admittedStudents();
        $stats      = $this->health->buildStats();
        $followUps  = $this->health->dueFollowUps();
        $classes    = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $staffList  = $this->health->staffList();
        $studentsJson       = $this->studentsJson();
        $filterStudentsJson = $this->filterStudentsJson();

        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->view('admin.health.index',
                compact('visits', 'admitted', 'stats', 'followUps', 'classes', 'staffList', 'studentsJson', 'filterStudentsJson'));
        }
        return view('admin.health.index',
            compact('visits', 'admitted', 'stats', 'followUps', 'classes', 'staffList', 'studentsJson', 'filterStudentsJson'));
    }

    // ── Sick Bay ──────────────────────────────────────────────────────────

    public function sickBayLog(Request $request): View
    {
        $this->authorize('view_health');

        $admitted    = $this->health->admittedStudents();
        $todayVisits = HealthVisit::whereDate('visit_date', today())
            ->with(['student.class'])->orderByDesc('id')->get();
        $occupancy   = $this->health->sickBayOccupancy();
        $stats       = $this->health->buildStats();
        $classes     = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $staffList   = $this->health->staffList();
        $studentsJson = $this->studentsJson();

        return view('admin.health.sick-bay',
            compact('admitted', 'todayVisits', 'occupancy', 'stats', 'classes', 'staffList', 'studentsJson'));
    }

    // ── Analytics ─────────────────────────────────────────────────────────

    public function analytics(): View
    {
        $this->authorize('view_health');

        $stats             = $this->health->buildStats();
        $daily             = $this->health->dailyVisits(30);
        $byType            = $this->health->visitsByType();
        $byClass           = $this->health->visitsByClass();
        $byClassMax        = $byClass->max('total') ?: 1;
        $referredThisMonth = $stats['referred'];
        $avgStayDays       = $this->health->avgSickBayStay();
        $peakDay           = $this->health->peakDay();
        $monthComparison   = $this->health->monthlyComparison();
        $repeatVisitors    = $this->health->repeatVisitors();
        $topConditions     = $this->health->topConditions();
        $vaccCoverage      = $this->health->vaccinationCoverage();
        $occupancy         = $this->health->sickBayOccupancy();

        return view('admin.health.analytics', compact(
            'stats', 'daily', 'byType', 'byClass', 'byClassMax',
            'referredThisMonth', 'avgStayDays', 'peakDay',
            'monthComparison', 'repeatVisitors', 'topConditions',
            'vaccCoverage', 'occupancy'
        ));
    }

    // ── Health Records (Master Register) ─────────────────────────────────

    public function recordsIndex(Request $request): View
    {
        $this->authorize('view_health');

        $students = Student::where('is_active', true)
            ->with(['class', 'healthRecord'])
            ->when($request->class_id, fn($q) => $q->where('class_id', $request->class_id))
            ->when($request->search, fn($q) =>
                $q->where('full_name', 'like', "%{$request->search}%")
                  ->orWhere('index_number', 'like', "%{$request->search}%"))
            ->when($request->filter === 'no_record', fn($q) => $q->whereDoesntHave('healthRecord'))
            ->when($request->filter === 'has_allergies', fn($q) => $q->whereHas('healthRecord', fn($hr) => $hr->whereNotNull('allergies')->where('allergies', '!=', '')))
            ->when($request->filter === 'has_conditions', fn($q) => $q->whereHas('healthRecord', fn($hr) => $hr->whereNotNull('known_conditions')->where('known_conditions', '!=', '')))
            ->when($request->blood_group, fn($q) => $q->whereHas('healthRecord', fn($hr) => $hr->where('blood_group', $request->blood_group)))
            ->orderBy('full_name')
            ->paginate(30)
            ->withQueryString();

        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();

        $totalActive    = Student::where('is_active', true)->count();
        $withRecord     = HealthRecord::distinct('student_id')->count('student_id');
        $withoutRecord  = $totalActive - $withRecord;
        $withAllergies  = HealthRecord::whereNotNull('allergies')->where('allergies', '!=', '')->count();
        $withConditions = HealthRecord::whereNotNull('known_conditions')->where('known_conditions', '!=', '')->count();

        $recordStats = compact('totalActive', 'withRecord', 'withoutRecord', 'withAllergies', 'withConditions');

        return view('admin.health.records', compact('students', 'classes', 'recordStats'));
    }

    public function recordsExportExcel(Request $request)
    {
        $this->authorize('view_health');

        $students = Student::where('is_active', true)
            ->with(['class', 'healthRecord'])
            ->when($request->class_id, fn($q) => $q->where('class_id', $request->class_id))
            ->when($request->filter === 'no_record', fn($q) => $q->whereDoesntHave('healthRecord'))
            ->orderBy('full_name')
            ->limit(2000)
            ->get();

        $school = current_school();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Health Records');
        $sheet->setShowGridlines(false);

        $lastCol = 'K';

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($school->name ?? 'SCHOOL'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Student Health Records     |     Generated: ' . now()->format('d M Y, H:i') . '     |     ' . $students->count() . ' students');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '065F46']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']],
            'alignment' => ['horizontal' => 'center'],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);
        $sheet->getRowDimension(3)->setRowHeight(8);

        $headers = ['#', 'Student', 'Index No.', 'Class', 'Blood Group', 'Allergies', 'Conditions', 'Medications', 'Height(cm)', 'Weight(kg)', 'BMI'];
        foreach ($headers as $i => $h) $sheet->setCellValue(chr(65 + $i) . '4', $h);
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F2937']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);
        $sheet->freezePane('B5');

        $widths = [5, 28, 18, 16, 12, 25, 25, 25, 10, 10, 8];
        foreach ($widths as $i => $w) $sheet->getColumnDimension(chr(65 + $i))->setWidth($w);

        $row = 5;
        foreach ($students as $i => $s) {
            $hr = $s->healthRecord;
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $s->full_name);
            $sheet->setCellValue("C{$row}", $s->index_number);
            $sheet->setCellValue("D{$row}", $s->class?->name);
            $sheet->setCellValue("E{$row}", $hr?->blood_group ?? '—');
            $sheet->setCellValue("F{$row}", $hr?->allergies ?? '—');
            $sheet->setCellValue("G{$row}", $hr?->known_conditions ?? '—');
            $sheet->setCellValue("H{$row}", $hr?->current_medications ?? '—');
            $sheet->setCellValue("I{$row}", $hr?->height_cm ?? '—');
            $sheet->setCellValue("J{$row}", $hr?->weight_kg ?? '—');
            $sheet->setCellValue("K{$row}", $hr?->bmi() ?? '—');

            if (!$hr) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'FEF2F2']],
                ]);
            } elseif ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F0FDF4']],
                ]);
            }
            $row++;
        }

        $sheet->getStyle("A5:{$lastCol}" . ($row - 1))->getFont()->setSize(9);
        $sheet->getStyle("F5:H" . ($row - 1))->getAlignment()->setWrapText(true)->setVertical('top');
        $sheet->getStyle("A4:{$lastCol}" . ($row - 1))->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => 'E5E7EB']],
                'outline'    => ['borderStyle' => 'medium', 'color' => ['rgb' => '059669']],
            ],
        ]);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            'health-records-' . now()->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    // ── Student Profile ───────────────────────────────────────────────────

    public function show(Student $student): View
    {
        $this->authorize('view_health');
        $student->load(['healthRecord', 'class', 'primaryGuardian']);

        $visits = HealthVisit::where('student_id', $student->id)
            ->with(['attendingStaff', 'recordedBy', 'dispensedMedications.medication'])
            ->orderByDesc('visit_date')->orderByDesc('id')
            ->paginate(config('school-erp.pagination.default', 20));

        $vaccinations = VaccinationRecord::where('student_id', $student->id)
            ->orderByDesc('date_given')->get();

        $incidents = HealthIncident::where('student_id', $student->id)
            ->orderByDesc('incident_datetime')->limit(10)->get();

        $visitCount    = HealthVisit::where('student_id', $student->id)->count();
        $admissionCount = HealthVisit::where('student_id', $student->id)->where('admitted_to_sick_bay', true)->count();
        $referralCount = HealthVisit::where('student_id', $student->id)->where('referred_to_hospital', true)->count();

        $medications   = ClinicMedication::where('is_active', true)->orderBy('name')->get(['id', 'name', 'unit', 'quantity_in_stock']);
        $staffList     = $this->health->staffList();
        $studentsJson  = '[]';

        return view('admin.health.show', compact(
            'student', 'visits', 'vaccinations', 'incidents',
            'visitCount', 'admissionCount', 'referralCount',
            'medications', 'staffList', 'studentsJson'
        ));
    }

    // ── Store / Update Health Record ──────────────────────────────────────

    public function storeRecord(Request $request, Student $student)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'blood_group'         => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'known_conditions'    => 'nullable|string|max:1000',
            'allergies'           => 'nullable|string|max:500',
            'current_medications' => 'nullable|string|max:500',
            'disabilities'        => 'nullable|string|max:500',
            'height_cm'           => 'nullable|numeric|min:0|max:300',
            'weight_kg'           => 'nullable|numeric|min:0|max:300',
            'vision_notes'        => 'nullable|string|max:500',
            'hearing_notes'       => 'nullable|string|max:500',
            'emergency_notes'     => 'nullable|string|max:1000',
            'family_doctor_name'  => 'nullable|string|max:200',
            'family_doctor_phone' => 'nullable|string|max:50',
            'last_physical_exam'  => 'nullable|date',
        ]);
        $data['updated_by'] = auth()->id();

        HealthRecord::updateOrCreate(
            ['student_id' => $student->id, 'school_id' => $student->school_id],
            array_merge($data, ['school_id' => $student->school_id])
        );

        $this->audit->log('health.record_updated', $student);
        return back()->with('success', 'Health record updated.');
    }

    // ── Log a Clinic Visit ────────────────────────────────────────────────

    public function storeVisit(Request $request, Student $student)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'visit_date'           => 'required|date',
            'visit_time'           => 'nullable|date_format:H:i,H:i:s',
            'visit_type'           => 'required|in:illness,injury,mental_health,routine,other',
            'complaint'            => 'required|string|max:1000',
            'diagnosis'            => 'nullable|string|max:1000',
            'treatment_given'      => 'nullable|string|max:1000',
            'medication'           => 'nullable|string|max:500',
            'admitted_to_sick_bay' => 'nullable|boolean',
            'referred_to_hospital' => 'nullable|boolean',
            'hospital_name'        => 'nullable|string|max:200',
            'attending_staff_id'   => 'nullable|exists:staff,id',
            'attended_by_name'     => 'nullable|string|max:200',
            'follow_up_date'       => 'nullable|date|after_or_equal:today',
            'notes'                => 'nullable|string|max:1000',
            'attachment'           => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $data['admitted_to_sick_bay'] = (bool) ($data['admitted_to_sick_bay'] ?? false);
        $data['referred_to_hospital'] = (bool) ($data['referred_to_hospital'] ?? false);
        $data['student_id']  = $student->id;
        $data['school_id']   = $student->school_id;
        $data['recorded_by'] = auth()->id();

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store("health/{$student->school_id}/attachments", 'private');
            $data['attachments'] = [$path];
        }
        unset($data['attachment']);

        $visit = HealthVisit::create($data);
        event(new HealthVisitRecorded($visit));
        $this->audit->log('health.visit_logged', $visit);
        return back()->with('success', 'Visit recorded successfully.');
    }

    // ── Edit/Update Visit ─────────────────────────────────────────────────

    public function updateVisit(Request $request, HealthVisit $visit)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'visit_type'           => 'required|in:illness,injury,mental_health,routine,other',
            'complaint'            => 'required|string|max:1000',
            'diagnosis'            => 'nullable|string|max:1000',
            'treatment_given'      => 'nullable|string|max:1000',
            'medication'           => 'nullable|string|max:500',
            'admitted_to_sick_bay' => 'nullable|boolean',
            'referred_to_hospital' => 'nullable|boolean',
            'hospital_name'        => 'nullable|string|max:200',
            'attending_staff_id'   => 'nullable|exists:staff,id',
            'attended_by_name'     => 'nullable|string|max:200',
            'follow_up_date'       => 'nullable|date',
            'notes'                => 'nullable|string|max:1000',
            'attachment'           => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $data['admitted_to_sick_bay'] = (bool) ($data['admitted_to_sick_bay'] ?? false);
        $data['referred_to_hospital'] = (bool) ($data['referred_to_hospital'] ?? false);

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store("health/{$visit->school_id}/attachments", 'private');
            $existing = $visit->attachments ?? [];
            $existing[] = $path;
            $data['attachments'] = $existing;
        }
        unset($data['attachment']);

        $old = $visit->only(['complaint', 'diagnosis', 'treatment_given', 'medication', 'visit_type']);
        $visit->update($data);
        $this->audit->log('health.visit_updated', $visit, $old, $visit->only(['complaint', 'diagnosis', 'treatment_given', 'medication', 'visit_type']));

        return back()->with('success', 'Visit updated.');
    }

    // ── Discharge ─────────────────────────────────────────────────────────

    public function discharge(Request $request, HealthVisit $visit)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'discharge_notes'   => 'nullable|string|max:1000',
            'discharge_outcome' => 'nullable|in:recovered,referred,collected_by_parent,other',
        ]);
        $visit->update(array_merge($data, ['discharge_date' => today()->toDateString()]));
        $this->audit->log('health.discharged', $visit);
        return back()->with('success', 'Student discharged from sick bay.');
    }

    // ── Delete Visit ──────────────────────────────────────────────────────

    public function destroyVisit(HealthVisit $visit)
    {
        $this->authorize('manage_health');
        $this->audit->log('health.visit_deleted', $visit, [
            'student' => $visit->student?->full_name,
            'date'    => $visit->visit_date->format('d M Y'),
            'type'    => $visit->visitTypeLabel(),
        ]);
        $visit->delete();
        return back()->with('success', 'Visit record deleted.');
    }

    // ── Vaccinations ──────────────────────────────────────────────────────

    public function storeVaccination(Request $request, Student $student)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'vaccine_name'  => 'required|string|max:200',
            'date_given'    => 'required|date',
            'next_due_date' => 'nullable|date|after:date_given',
            'given_by'      => 'nullable|string|max:200',
            'batch_number'  => 'nullable|string|max:100',
            'notes'         => 'nullable|string|max:500',
        ]);
        $data['student_id']  = $student->id;
        $data['school_id']   = $student->school_id;
        $data['recorded_by'] = auth()->id();
        VaccinationRecord::create($data);
        return back()->with('success', 'Vaccination recorded.');
    }

    public function destroyVaccination(VaccinationRecord $vaccination)
    {
        $this->authorize('manage_health');
        $vaccination->delete();
        return back()->with('success', 'Vaccination record deleted.');
    }

    // ── Sick Note PDF ─────────────────────────────────────────────────────

    public function sickNote(HealthVisit $visit)
    {
        $this->authorize('view_health');
        $visit->load('student.class', 'student.primaryGuardian', 'recordedBy');
        $school = current_school();
        $pdf = Pdf::loadView('admin.health.sick-note', compact('visit', 'school'))
            ->setPaper('a4', 'portrait');
        return $pdf->stream("sick-note-{$visit->student?->index_number}-{$visit->visit_date->format('Y-m-d')}.pdf");
    }

    // ── Health Card PDF ───────────────────────────────────────────────────

    public function healthCard(Student $student)
    {
        $this->authorize('view_health');
        $student->load(['healthRecord', 'class']);
        $visits = HealthVisit::where('student_id', $student->id)
            ->orderByDesc('visit_date')->limit(20)->get();
        $vaccinations = VaccinationRecord::where('student_id', $student->id)
            ->orderByDesc('date_given')->get();
        $school = current_school();

        $pdf = Pdf::loadView('admin.health.health-card-pdf', compact('student', 'visits', 'vaccinations', 'school'))
            ->setPaper('a4', 'portrait');
        return $pdf->stream("health-card-{$student->index_number}.pdf");
    }

    // ── Export ─────────────────────────────────────────────────────────────

    public function exportExcel(Request $request)
    {
        $this->authorize('view_health');

        $visits = HealthVisit::with(['student.class', 'attendingStaff', 'recordedBy'])
            ->when($request->type,      fn($q) => $q->where('visit_type', $request->type))
            ->when($request->class_id,  fn($q) => $q->whereHas('student', fn($s) => $s->where('class_id', $request->class_id)))
            ->when($request->date_from, fn($q) => $q->whereDate('visit_date', '>=', $request->date_from))
            ->when($request->date_to,   fn($q) => $q->whereDate('visit_date', '<=', $request->date_to))
            ->orderByDesc('visit_date')
            ->limit(2000)
            ->get();

        $school = current_school();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Clinic Visits');
        $sheet->setShowGridlines(false);

        $lastCol = 'J';

        // Banner
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($school->name ?? 'SCHOOL'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Clinic Visit Report     |     Generated: ' . now()->format('d M Y, H:i') . '     |     ' . $visits->count() . ' records');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '065F46']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']],
            'alignment' => ['horizontal' => 'center'],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);
        $sheet->getRowDimension(3)->setRowHeight(8);

        $headers = ['#', 'Date', 'Student', 'Class', 'Type', 'Complaint', 'Diagnosis', 'Treatment', 'Status', 'Attended By'];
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

        $widths = [5, 14, 25, 15, 14, 30, 30, 30, 12, 20];
        foreach ($widths as $i => $w) $sheet->getColumnDimension(chr(65 + $i))->setWidth($w);

        $row = 5;
        foreach ($visits as $i => $v) {
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $v->visit_date->format('d M Y'));
            $sheet->setCellValue("C{$row}", $v->student?->full_name);
            $sheet->setCellValue("D{$row}", $v->student?->class?->name);
            $sheet->setCellValue("E{$row}", $v->visitTypeLabel());
            $sheet->setCellValue("F{$row}", $v->complaint);
            $sheet->setCellValue("G{$row}", $v->diagnosis);
            $sheet->setCellValue("H{$row}", $v->treatment_given);
            $sheet->setCellValue("I{$row}", $v->statusLabel());
            $sheet->setCellValue("J{$row}", $v->attendingStaff?->full_name ?? $v->attended_by_name);

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F0FDF4']],
                ]);
            }
            $row++;
        }

        $sheet->getStyle("A5:{$lastCol}" . ($row - 1))->getFont()->setSize(9);
        $sheet->getStyle("F5:H" . ($row - 1))->getAlignment()->setWrapText(true)->setVertical('top');
        $sheet->getStyle("A4:{$lastCol}" . ($row - 1))->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => 'E5E7EB']],
                'outline'    => ['borderStyle' => 'medium', 'color' => ['rgb' => '059669']],
            ],
        ]);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            'clinic-visits-' . now()->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function exportPdf(Request $request)
    {
        $this->authorize('view_health');

        $visits = HealthVisit::with(['student.class', 'attendingStaff'])
            ->when($request->type,      fn($q) => $q->where('visit_type', $request->type))
            ->when($request->class_id,  fn($q) => $q->whereHas('student', fn($s) => $s->where('class_id', $request->class_id)))
            ->when($request->date_from, fn($q) => $q->whereDate('visit_date', '>=', $request->date_from))
            ->when($request->date_to,   fn($q) => $q->whereDate('visit_date', '<=', $request->date_to))
            ->orderByDesc('visit_date')
            ->limit(500)
            ->get();

        $school = current_school();
        $pdf = Pdf::loadView('admin.health.exports.visits-pdf', compact('visits', 'school'))
            ->setPaper('A4', 'landscape')
            ->setOptions(['isHtml5ParserEnabled' => true]);

        return $pdf->download('clinic-visits-' . now()->format('Y-m-d') . '.pdf');
    }

    // ── View Attachment ────────────────────────────────────────────────────

    public function viewAttachment(HealthVisit $visit, int $index)
    {
        $this->authorize('view_health');
        $attachments = $visit->attachments ?? [];

        if (!isset($attachments[$index]) || !Storage::disk('private')->exists($attachments[$index])) {
            abort(404);
        }

        return response()->file(
            Storage::disk('private')->path($attachments[$index]),
            ['Content-Type' => mime_content_type(Storage::disk('private')->path($attachments[$index]))]
        );
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    private function studentsJson(): string
    {
        return Student::where('is_active', true)
            ->select('id', 'full_name', 'index_number', 'class_id')
            ->with('class:id,name')
            ->orderBy('full_name')
            ->get()
            ->map(fn($s) => [
                'id'    => $s->id,
                'name'  => $s->full_name,
                'index' => $s->index_number,
                'class' => $s->class?->name ?? '',
            ])
            ->values()
            ->toJson();
    }

    private function filterStudentsJson(): string
    {
        return Student::where('is_active', true)
            ->whereHas('sickBayVisits')
            ->select('id', 'full_name', 'index_number', 'class_id')
            ->with('class:id,name')
            ->orderBy('full_name')
            ->get()
            ->map(fn($s) => [
                'id'    => $s->id,
                'name'  => $s->full_name,
                'index' => $s->index_number,
                'class' => $s->class?->name ?? '',
            ])
            ->values()
            ->toJson();
    }

    // ══════════════════════════════════════════════════════════════
    //  MEDICATION STOCK
    // ══════════════════════════════════════════════════════════════

    public function stockIndex(Request $request): View
    {
        $this->authorize('view_health');

        $medications = ClinicMedication::query()
            ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->when($request->stock === 'low', fn($q) => $q->whereColumn('quantity_in_stock', '<=', 'reorder_level'))
            ->when($request->stock === 'expired', fn($q) => $q->where('expiry_date', '<', today()))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $lowStockCount  = ClinicMedication::whereColumn('quantity_in_stock', '<=', 'reorder_level')->where('is_active', true)->count();
        $expiredCount   = ClinicMedication::where('expiry_date', '<', today())->count();
        $totalItems     = ClinicMedication::where('is_active', true)->count();
        $totalValue     = ClinicMedication::where('is_active', true)->selectRaw('SUM(quantity_in_stock * COALESCE(unit_cost, 0)) as val')->value('val') ?? 0;

        return view('admin.health.stock', compact('medications', 'lowStockCount', 'expiredCount', 'totalItems', 'totalValue'));
    }

    public function stockStore(Request $request)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'name'              => 'required|string|max:200',
            'category'          => 'required|in:' . implode(',', array_keys(ClinicMedication::CATEGORIES)),
            'unit'              => 'required|in:' . implode(',', ClinicMedication::UNITS),
            'quantity_in_stock' => 'required|integer|min:0',
            'reorder_level'     => 'required|integer|min:0',
            'expiry_date'       => 'nullable|date',
            'batch_number'      => 'nullable|string|max:100',
            'supplier'          => 'nullable|string|max:200',
            'unit_cost'         => 'nullable|numeric|min:0',
            'notes'             => 'nullable|string|max:500',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        $data['added_by']  = auth()->id();

        $med = ClinicMedication::create($data);

        if ($data['quantity_in_stock'] > 0) {
            ClinicStockMovement::create([
                'school_id'     => $data['school_id'],
                'medication_id' => $med->id,
                'type'          => 'in',
                'quantity'      => $data['quantity_in_stock'],
                'balance_after' => $data['quantity_in_stock'],
                'reason'        => 'Initial stock entry',
                'recorded_by'   => auth()->id(),
            ]);
        }

        $this->audit->log('health.medication_added', $med, null, ['name' => $med->name, 'qty' => $med->quantity_in_stock]);
        return back()->with('success', "'{$med->name}' added to stock.");
    }

    public function stockAdjust(Request $request, ClinicMedication $medication)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'type'     => 'required|in:in,out,adjustment,expired',
            'quantity' => 'required|integer|min:1',
            'reason'   => 'required|string|max:500',
        ]);

        $qty = $data['type'] === 'in' ? $data['quantity'] : -$data['quantity'];
        $newBalance = max(0, $medication->quantity_in_stock + $qty);
        $medication->update(['quantity_in_stock' => $newBalance]);

        ClinicStockMovement::create([
            'school_id'     => $medication->school_id,
            'medication_id' => $medication->id,
            'type'          => $data['type'],
            'quantity'      => $data['quantity'],
            'balance_after' => $newBalance,
            'reason'        => $data['reason'],
            'recorded_by'   => auth()->id(),
        ]);

        $this->audit->log('health.stock_adjusted', $medication, null, [
            'type' => $data['type'], 'qty' => $data['quantity'], 'balance' => $newBalance,
        ]);

        return back()->with('success', "Stock updated. New balance: {$newBalance} {$medication->unit}.");
    }

    public function stockExportExcel(Request $request)
    {
        $this->authorize('view_health');

        $medications = ClinicMedication::query()
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->when($request->stock === 'low', fn($q) => $q->whereColumn('quantity_in_stock', '<=', 'reorder_level'))
            ->when($request->stock === 'expired', fn($q) => $q->where('expiry_date', '<', today()))
            ->orderBy('name')->limit(2000)->get();

        $school = current_school();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Medication Stock');
        $sheet->setShowGridlines(false);
        $lastCol = 'I';

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($school->name ?? 'SCHOOL'));
        $sheet->getStyle('A1')->applyFromArray(['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '059669']], 'alignment' => ['horizontal' => 'center']]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Medication Stock Report     |     ' . now()->format('d M Y, H:i') . '     |     ' . $medications->count() . ' items');
        $sheet->getStyle('A2')->applyFromArray(['font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '065F46']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']], 'alignment' => ['horizontal' => 'center']]);
        $sheet->getRowDimension(2)->setRowHeight(22);
        $sheet->getRowDimension(3)->setRowHeight(8);

        $headers = ['#', 'Medication', 'Category', 'Unit', 'In Stock', 'Reorder Level', 'Expiry Date', 'Supplier', 'Unit Cost'];
        foreach ($headers as $i => $h) $sheet->setCellValue(chr(65 + $i) . '4', $h);
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray(['font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F2937']], 'alignment' => ['horizontal' => 'center']]);
        $sheet->getRowDimension(4)->setRowHeight(22);
        $sheet->freezePane('B5');

        $widths = [5, 30, 18, 10, 10, 12, 14, 22, 12];
        foreach ($widths as $i => $w) $sheet->getColumnDimension(chr(65 + $i))->setWidth($w);

        $row = 5;
        foreach ($medications as $i => $m) {
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $m->name);
            $sheet->setCellValue("C{$row}", ClinicMedication::CATEGORIES[$m->category] ?? $m->category);
            $sheet->setCellValue("D{$row}", ucfirst($m->unit));
            $sheet->setCellValue("E{$row}", $m->quantity_in_stock);
            $sheet->setCellValue("F{$row}", $m->reorder_level);
            $sheet->setCellValue("G{$row}", $m->expiry_date?->format('d M Y') ?? '—');
            $sheet->setCellValue("H{$row}", $m->supplier ?? '—');
            $sheet->setCellValue("I{$row}", $m->unit_cost ? number_format($m->unit_cost, 2) : '—');

            if ($m->isExpired()) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray(['fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'FEF2F2']]]);
            } elseif ($m->isLowStock()) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray(['fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'FFFBEB']]]);
            } elseif ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray(['fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F0FDF4']]]);
            }
            $row++;
        }

        $sheet->getStyle("A5:{$lastCol}" . ($row - 1))->getFont()->setSize(9);
        $sheet->getStyle("A4:{$lastCol}" . ($row - 1))->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => 'E5E7EB']], 'outline' => ['borderStyle' => 'medium', 'color' => ['rgb' => '059669']]]]);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        return response()->streamDownload(fn() => $writer->save('php://output'), 'medication-stock-' . now()->format('Y-m-d') . '.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function stockHistory(ClinicMedication $medication): View
    {
        $this->authorize('view_health');
        $movements = $medication->movements()->with(['recordedBy', 'student'])->orderByDesc('created_at')->paginate(30);
        return view('admin.health.stock-history', compact('medication', 'movements'));
    }

    public function dispenseMedication(Request $request, HealthVisit $visit)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'medication_id'     => 'required|exists:clinic_medications,id',
            'dosage'            => 'required|string|max:100',
            'frequency'         => 'nullable|string|max:100',
            'duration'          => 'nullable|string|max:100',
            'quantity_dispensed' => 'required|integer|min:1',
            'instructions'      => 'nullable|string|max:500',
        ]);

        $med = ClinicMedication::findOrFail($data['medication_id']);
        if ($med->quantity_in_stock < $data['quantity_dispensed']) {
            return back()->withErrors(['medication' => "Insufficient stock for {$med->name}. Available: {$med->quantity_in_stock} {$med->unit}."]);
        }

        VisitMedication::create(array_merge($data, ['visit_id' => $visit->id]));

        $newBalance = $med->quantity_in_stock - $data['quantity_dispensed'];
        $med->update(['quantity_in_stock' => $newBalance]);

        ClinicStockMovement::create([
            'school_id'     => $med->school_id,
            'medication_id' => $med->id,
            'type'          => 'out',
            'quantity'      => $data['quantity_dispensed'],
            'balance_after' => $newBalance,
            'visit_id'      => $visit->id,
            'student_id'    => $visit->student_id,
            'reason'        => "Dispensed for visit #{$visit->id}",
            'recorded_by'   => auth()->id(),
        ]);

        return back()->with('success', "{$data['quantity_dispensed']} {$med->unit} of {$med->name} dispensed.");
    }

    // ══════════════════════════════════════════════════════════════
    //  INCIDENT REPORTS
    // ══════════════════════════════════════════════════════════════

    public function incidentIndex(Request $request): View
    {
        $this->authorize('view_health');

        $incidents = HealthIncident::with(['student.class', 'reportedBy'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->severity, fn($q) => $q->where('severity', $request->severity))
            ->when($request->search, fn($q) => $q->where(function($qq) use ($request) {
                $qq->where('description', 'like', "%{$request->search}%")
                   ->orWhereHas('student', fn($s) => $s->where('full_name', 'like', "%{$request->search}%"));
            }))
            ->orderByDesc('incident_datetime')
            ->paginate(20)
            ->withQueryString();

        $openCount = HealthIncident::whereIn('status', ['open', 'investigating'])->count();
        $studentsJson = $this->studentsJson();

        return view('admin.health.incidents', compact('incidents', 'openCount', 'studentsJson'));
    }

    public function incidentStore(Request $request)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'student_id'          => 'required|exists:students,id',
            'incident_datetime'   => 'required|date',
            'location'            => 'required|string|max:200',
            'severity'            => 'required|in:minor,moderate,serious,critical',
            'incident_type'       => 'required|in:' . implode(',', array_keys(HealthIncident::INCIDENT_TYPES)),
            'description'         => 'required|string|max:2000',
            'witnesses'           => 'nullable|string|max:500',
            'first_aid_given'     => 'nullable|string|max:1000',
            'action_taken'        => 'nullable|string|max:1000',
            'parent_notified'     => 'nullable|boolean',
            'headmaster_notified' => 'nullable|boolean',
            'referred_to_hospital'=> 'nullable|boolean',
            'hospital_name'       => 'nullable|string|max:200',
            'photos.*'            => 'nullable|image|max:5120',
        ]);

        $data['school_id']            = auth()->user()->school_id;
        $data['reported_by']          = auth()->id();
        $data['parent_notified']      = (bool) ($data['parent_notified'] ?? false);
        $data['headmaster_notified']  = (bool) ($data['headmaster_notified'] ?? false);
        $data['referred_to_hospital'] = (bool) ($data['referred_to_hospital'] ?? false);

        if ($request->hasFile('photos')) {
            $paths = [];
            foreach ($request->file('photos') as $photo) {
                $paths[] = $photo->store("health/{$data['school_id']}/incidents", 'private');
            }
            $data['photos'] = $paths;
        }

        $incident = HealthIncident::create($data);
        $this->audit->log('health.incident_reported', $incident, null, [
            'student'  => $incident->student?->full_name,
            'severity' => $incident->severity,
            'type'     => $incident->incidentTypeLabel(),
        ]);

        return back()->with('success', 'Incident report filed.');
    }

    public function incidentUpdate(Request $request, HealthIncident $incident)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'status'           => 'required|in:' . implode(',', array_keys(HealthIncident::STATUSES)),
            'action_taken'     => 'nullable|string|max:1000',
            'resolution_notes' => 'nullable|string|max:1000',
        ]);

        if ($data['status'] === 'resolved' || $data['status'] === 'closed') {
            $data['resolved_by'] = auth()->id();
            $data['resolved_at'] = now();
        }

        $incident->update($data);
        $this->audit->log('health.incident_updated', $incident, null, ['status' => $data['status']]);

        return back()->with('success', 'Incident updated.');
    }

    public function incidentShow(HealthIncident $incident): View
    {
        $this->authorize('view_health');
        $incident->load(['student.class', 'reportedBy', 'resolvedBy', 'visit']);
        return view('admin.health.incident-show', compact('incident'));
    }

    // ══════════════════════════════════════════════════════════════
    //  HEALTH SCREENINGS
    // ══════════════════════════════════════════════════════════════

    public function screeningIndex(Request $request): View
    {
        $this->authorize('view_health');

        $screenings = HealthScreening::with(['class_', 'conductedBy'])
            ->withCount('results')
            ->when($request->screening_type, fn($q) => $q->where('screening_type', $request->screening_type))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->class_id, fn($q) => $q->where('class_id', $request->class_id))
            ->orderByDesc('screening_date')
            ->paginate(20)
            ->withQueryString();

        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();

        return view('admin.health.screenings', compact('screenings', 'classes'));
    }

    public function screeningStore(Request $request)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'name'           => 'required|string|max:200',
            'screening_type' => 'required|in:' . implode(',', array_keys(HealthScreening::TYPES)),
            'class_id'       => 'nullable|exists:classes,id',
            'term_id'        => 'nullable|exists:terms,id',
            'screening_date' => 'required|date',
            'notes'          => 'nullable|string|max:500',
        ]);

        $data['school_id']    = auth()->user()->school_id;
        $data['conducted_by'] = auth()->id();

        $screening = HealthScreening::create($data);

        // Pre-populate results with students from the class
        if ($data['class_id']) {
            $students = Student::where('class_id', $data['class_id'])->where('is_active', true)->pluck('id');
            foreach ($students as $sid) {
                HealthScreeningResult::create([
                    'screening_id' => $screening->id,
                    'student_id'   => $sid,
                    'result'       => 'absent',
                ]);
            }
        }

        $this->audit->log('health.screening_created', $screening, null, [
            'name' => $screening->name,
            'type' => $screening->screening_type,
        ]);

        return redirect()->route('admin.health.screening.show', $screening)
            ->with('success', "Screening '{$screening->name}' created. Enter results below.");
    }

    public function screeningShow(HealthScreening $screening): View
    {
        $this->authorize('view_health');
        $screening->load(['class_', 'conductedBy']);
        $results = $screening->results()->with('student')->orderBy('student_id')->get();

        return view('admin.health.screening-show', compact('screening', 'results'));
    }

    public function screeningSaveResults(Request $request, HealthScreening $screening)
    {
        $this->authorize('manage_health');
        $data = $request->validate([
            'results'                  => 'required|array',
            'results.*.student_id'     => 'required|exists:students,id',
            'results.*.result'         => 'required|in:pass,fail,referral,absent',
            'results.*.notes'          => 'nullable|string|max:500',
            'results.*.follow_up_needed' => 'nullable|boolean',
        ]);

        foreach ($data['results'] as $row) {
            HealthScreeningResult::updateOrCreate(
                ['screening_id' => $screening->id, 'student_id' => $row['student_id']],
                [
                    'result'           => $row['result'],
                    'notes'            => $row['notes'] ?? null,
                    'follow_up_needed' => (bool) ($row['follow_up_needed'] ?? false),
                ]
            );
        }

        $screening->update(['status' => 'completed']);
        $this->audit->log('health.screening_completed', $screening);

        return back()->with('success', 'Screening results saved.');
    }
}
