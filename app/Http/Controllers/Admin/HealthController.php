<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{HealthRecord, HealthVisit, VaccinationRecord, Student, SchoolClass};
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HealthController extends Controller {
    public function __construct(private AuditService $audit) {}

    /* ── Dashboard / Overview ── */
    public function index(Request $request): View|\Illuminate\Http\Response {
        $this->authorize('view_health');

        $visits = HealthVisit::with(['student.class', 'recordedBy'])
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

        $admitted = HealthVisit::where('admitted_to_sick_bay', true)
            ->whereNull('discharge_date')
            ->with(['student.class', 'student.healthRecord'])
            ->orderByDesc('visit_date')
            ->get();

        $stats = $this->buildStats();
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $studentsJson = $this->studentsJson();

        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->view('admin.health.index',
                compact('visits', 'admitted', 'stats', 'classes', 'studentsJson'));
        }
        return view('admin.health.index',
            compact('visits', 'admitted', 'stats', 'classes', 'studentsJson'));
    }

    /* ── Sick Bay ── */
    public function sickBayLog(Request $request): View {
        $this->authorize('view_health');

        $admitted = HealthVisit::where('admitted_to_sick_bay', true)
            ->whereNull('discharge_date')
            ->with(['student.class', 'student.healthRecord'])
            ->orderByDesc('visit_date')
            ->get();

        $todayVisits = HealthVisit::whereDate('visit_date', today())
            ->with(['student.class'])
            ->orderByDesc('id')
            ->get();

        $stats   = $this->buildStats();
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $studentsJson = $this->studentsJson();

        return view('admin.health.sick-bay',
            compact('admitted', 'todayVisits', 'stats', 'classes', 'studentsJson'));
    }

    /* ── Analytics ── */
    public function analytics(): View {
        $this->authorize('view_health');

        $stats = $this->buildStats();

        // Daily visits — last 30 days
        $daily = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = today()->subDays($i);
            $daily[] = [
                'label' => $d->format('d M'),
                'count' => HealthVisit::whereDate('visit_date', $d)->count(),
            ];
        }
        $dailyMax = max(array_column($daily, 'count')) ?: 1;

        // By visit type
        $byType = HealthVisit::selectRaw('visit_type, count(*) as total')
            ->groupBy('visit_type')
            ->pluck('total', 'visit_type')
            ->toArray();

        // By class (this term — approx last 120 days)
        $byClass = HealthVisit::selectRaw('students.class_id, classes.name as class_name, count(*) as total')
            ->join('students', 'students.id', '=', 'sick_bay_visits.student_id')
            ->join('classes', 'classes.id', '=', 'students.class_id')
            ->whereDate('sick_bay_visits.visit_date', '>=', today()->subDays(120))
            ->groupBy('students.class_id', 'classes.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $byClassMax = $byClass->max('total') ?: 1;

        // Referred this month
        $referredThisMonth = HealthVisit::where('referred_to_hospital', true)
            ->whereDate('visit_date', '>=', today()->startOfMonth())
            ->count();

        // Sick bay stats
        $avgStayDays = HealthVisit::where('admitted_to_sick_bay', true)
            ->whereNotNull('discharge_date')
            ->selectRaw('AVG(DATEDIFF(discharge_date, visit_date)) as avg_days')
            ->value('avg_days');

        return view('admin.health.analytics', compact(
            'stats', 'daily', 'dailyMax', 'byType', 'byClass', 'byClassMax',
            'referredThisMonth', 'avgStayDays'
        ));
    }

    /* ── Student profile ── */
    public function show(Student $student): View {
        $this->authorize('view_health');
        $student->load(['healthRecord', 'class', 'primaryGuardian']);

        $visits = HealthVisit::where('student_id', $student->id)
            ->orderByDesc('visit_date')->orderByDesc('id')
            ->paginate(config('school-erp.pagination.default', 20));

        $vaccinations = VaccinationRecord::where('student_id', $student->id)
            ->orderByDesc('date_given')->get();

        $studentsJson  = '[]';
        return view('admin.health.show', compact('student', 'visits', 'vaccinations', 'studentsJson'));
    }

    /* ── Store / update health record ── */
    public function storeRecord(Request $request, Student $student) {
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

    /* ── Log a clinic visit ── */
    public function storeVisit(Request $request, Student $student) {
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
            'attended_by_name'     => 'nullable|string|max:200',
            'notes'                => 'nullable|string|max:1000',
        ]);
        $data['admitted_to_sick_bay'] = (bool) ($data['admitted_to_sick_bay'] ?? false);
        $data['referred_to_hospital'] = (bool) ($data['referred_to_hospital'] ?? false);
        $data['student_id']  = $student->id;
        $data['school_id']   = $student->school_id;
        $data['recorded_by'] = auth()->id();

        $visit = HealthVisit::create($data);
        $this->audit->log('health.visit_logged', $visit);
        return back()->with('success', 'Visit recorded successfully.');
    }

    /* ── Discharge ── */
    public function discharge(Request $request, HealthVisit $visit) {
        $this->authorize('manage_health');
        $data = $request->validate([
            'discharge_notes'   => 'nullable|string|max:1000',
            'discharge_outcome' => 'nullable|in:recovered,referred,collected_by_parent,other',
        ]);
        $visit->update(array_merge($data, ['discharge_date' => today()->toDateString()]));
        $this->audit->log('health.discharged', $visit);
        return back()->with('success', 'Student discharged from sick bay.');
    }

    /* ── Delete visit ── */
    public function destroyVisit(HealthVisit $visit) {
        $this->authorize('manage_health');
        $this->audit->log('health.visit_deleted', $visit);
        $visit->delete();
        return back()->with('success', 'Visit record deleted.');
    }

    /* ── Log vaccination ── */
    public function storeVaccination(Request $request, Student $student) {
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

    /* ── Delete vaccination ── */
    public function destroyVaccination(VaccinationRecord $vaccination) {
        $this->authorize('manage_health');
        $vaccination->delete();
        return back()->with('success', 'Vaccination record deleted.');
    }

    /* ── Sick note PDF ── */
    public function sickNote(HealthVisit $visit) {
        $this->authorize('view_health');
        $visit->load('student.class', 'student.primaryGuardian', 'recordedBy');
        $school = current_school();
        $pdf = Pdf::loadView('admin.health.sick-note', compact('visit', 'school'))
            ->setPaper('a4', 'portrait');
        return $pdf->stream("sick-note-{$visit->student?->index_number}-{$visit->visit_date->format('Y-m-d')}.pdf");
    }

    /* ── Helpers ── */
    private function buildStats(): array {
        return [
            'today'    => HealthVisit::whereDate('visit_date', today())->count(),
            'admitted' => HealthVisit::where('admitted_to_sick_bay', true)->whereNull('discharge_date')->count(),
            'month'    => HealthVisit::whereDate('visit_date', '>=', today()->startOfMonth())->count(),
            'referred' => HealthVisit::where('referred_to_hospital', true)
                          ->whereDate('visit_date', '>=', today()->startOfMonth())->count(),
        ];
    }

    private function studentsJson(): string {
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
}
