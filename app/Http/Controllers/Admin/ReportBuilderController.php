<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, SchoolClass, Student, Staff, FinancePayment, Grade, Attendance, Term};
use App\Services\CsvExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportBuilderController extends Controller
{
    public const SOURCES = [
        'students' => ['label' => 'Students', 'fields' => [
            'full_name' => 'Full Name', 'index_number' => 'Index Number', 'student_id_number' => 'Student ID',
            'gender' => 'Gender', 'date_of_birth' => 'Date of Birth', 'contact' => 'Contact',
            'email' => 'Email', 'admission_status' => 'Admission Status', 'status' => 'Day/Boarding',
            'nationality' => 'Nationality', 'religion' => 'Religion', 'hometown' => 'Hometown',
            'aggregate' => 'Aggregate', 'raw_score' => 'Raw Score', 'basic_school' => 'Basic School',
            'class_name' => 'Class', 'program_name' => 'Programme', 'house_name' => 'House',
            'guardian_name' => 'Guardian Name', 'guardian_phone' => 'Guardian Phone', 'guardian_email' => 'Guardian Email',
            'created_at' => 'Enrolled Date',
        ]],
        'staff' => ['label' => 'Staff', 'fields' => [
            'full_name' => 'Full Name', 'staff_number' => 'Staff Number', 'gender' => 'Gender',
            'phone_number' => 'Phone', 'email' => 'Email', 'employment_type' => 'Employment Type',
            'specialization' => 'Specialization', 'department_name' => 'Department',
            'joining_date' => 'Joining Date', 'status' => 'Status',
        ]],
        'payments' => ['label' => 'Payments', 'fields' => [
            'receipt_number' => 'Receipt #', 'payer_name' => 'Payer Name', 'amount' => 'Amount',
            'payment_method' => 'Method', 'payment_date' => 'Date', 'category_name' => 'Category',
            'term_name' => 'Term', 'notes' => 'Notes',
        ]],
        'grades' => ['label' => 'Grades', 'fields' => [
            'student_name' => 'Student', 'subject_name' => 'Subject', 'class_name' => 'Class',
            'class_score' => 'Class Score', 'exam_score' => 'Exam Score', 'total_score' => 'Total',
            'grade' => 'Grade', 'remark' => 'Remark', 'term_name' => 'Term',
        ]],
        'attendance' => ['label' => 'Attendance', 'fields' => [
            'student_name' => 'Student', 'class_name' => 'Class', 'date' => 'Date',
            'status' => 'Status', 'term_name' => 'Term',
        ]],
    ];

    public function index(): View
    {
        $this->authorize('generate_reports');
        $sources = self::SOURCES;
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $years = AcademicYear::orderByDesc('start_date')->get(['id', 'name']);
        $terms = Term::orderByDesc('start_date')->get(['id', 'name']);

        return view('admin.reports.builder', compact('sources', 'classes', 'years', 'terms'));
    }

    public function generate(Request $request)
    {
        $this->authorize('generate_reports');
        $request->validate([
            'source' => 'required|in:' . implode(',', array_keys(self::SOURCES)),
            'fields' => 'required|array|min:1',
            'format' => 'required|in:preview,csv',
        ]);

        $source = $request->source;
        $fields = $request->fields;
        $filters = $request->input('filters', []);

        $query = $this->buildQuery($source, $fields, $filters);
        $rows = $query->limit(5000)->get();

        $headers = collect($fields)->map(fn($f) => self::SOURCES[$source]['fields'][$f] ?? $f)->toArray();

        if ($request->format === 'csv') {
            $csvRows = $rows->map(fn($r) => collect($fields)->map(fn($f) => $r->$f ?? '')->toArray());
            return CsvExportService::download($csvRows, $headers, "{$source}-report-" . date('Y-m-d') . '.csv');
        }

        return view('admin.reports.preview', compact('source', 'fields', 'headers', 'rows', 'filters'));
    }

    private function buildQuery(string $source, array $fields, array $filters)
    {
        switch ($source) {
            case 'students':
                $q = Student::query()
                    ->leftJoin('classes', 'students.class_id', '=', 'classes.id')
                    ->leftJoin('programs', 'students.program_id', '=', 'programs.id')
                    ->leftJoin('houses', 'students.house_id', '=', 'houses.id')
                    ->leftJoin('guardians', function ($j) {
                        $j->on('guardians.student_id', '=', 'students.id')
                          ->where('guardians.priority', '=', 'primary');
                    })
                    ->select('students.*',
                        DB::raw('classes.name as class_name'),
                        DB::raw('programs.name as program_name'),
                        DB::raw('houses.name as house_name'),
                        DB::raw('guardians.name as guardian_name'),
                        DB::raw('guardians.phone_number as guardian_phone'),
                        DB::raw('guardians.email as guardian_email')
                    );
                if (!empty($filters['class_id'])) $q->where('students.class_id', $filters['class_id']);
                if (!empty($filters['status'])) $q->where('students.admission_status', $filters['status']);
                if (!empty($filters['gender'])) $q->where('students.gender', $filters['gender']);
                $q->where('students.is_active', true)->orderBy('students.full_name');
                return $q;

            case 'staff':
                $q = Staff::query()
                    ->leftJoin('departments', 'staff.department_id', '=', 'departments.id')
                    ->select('staff.*', DB::raw('departments.name as department_name'));
                if (!empty($filters['status'])) $q->where('staff.status', $filters['status']);
                if (!empty($filters['gender'])) $q->where('staff.gender', $filters['gender']);
                return $q->orderBy('staff.full_name');

            case 'payments':
                $q = FinancePayment::query()
                    ->leftJoin('finance_categories', 'finance_payments.finance_category_id', '=', 'finance_categories.id')
                    ->leftJoin('terms', 'finance_payments.term_id', '=', 'terms.id')
                    ->select('finance_payments.*',
                        DB::raw('finance_categories.name as category_name'),
                        DB::raw('terms.name as term_name')
                    )->whereNull('finance_payments.voided_at');
                if (!empty($filters['date_from'])) $q->whereDate('finance_payments.payment_date', '>=', $filters['date_from']);
                if (!empty($filters['date_to'])) $q->whereDate('finance_payments.payment_date', '<=', $filters['date_to']);
                if (!empty($filters['term_id'])) $q->where('finance_payments.term_id', $filters['term_id']);
                return $q->orderByDesc('finance_payments.payment_date');

            case 'grades':
                $q = Grade::query()
                    ->join('students', 'grades.student_id', '=', 'students.id')
                    ->join('subjects', 'grades.subject_id', '=', 'subjects.id')
                    ->leftJoin('classes', 'grades.class_id', '=', 'classes.id')
                    ->leftJoin('terms', 'grades.term_id', '=', 'terms.id')
                    ->select('grades.*',
                        DB::raw('students.full_name as student_name'),
                        DB::raw('subjects.name as subject_name'),
                        DB::raw('classes.name as class_name'),
                        DB::raw('terms.name as term_name')
                    );
                if (!empty($filters['class_id'])) $q->where('grades.class_id', $filters['class_id']);
                if (!empty($filters['term_id'])) $q->where('grades.term_id', $filters['term_id']);
                return $q->orderBy('students.full_name');

            case 'attendance':
                $q = Attendance::query()
                    ->join('students', 'attendances.student_id', '=', 'students.id')
                    ->leftJoin('classes', 'students.class_id', '=', 'classes.id')
                    ->leftJoin('terms', 'attendances.term_id', '=', 'terms.id')
                    ->select('attendances.*',
                        DB::raw('students.full_name as student_name'),
                        DB::raw('classes.name as class_name'),
                        DB::raw('terms.name as term_name')
                    );
                if (!empty($filters['class_id'])) $q->where('students.class_id', $filters['class_id']);
                if (!empty($filters['date_from'])) $q->whereDate('attendances.date', '>=', $filters['date_from']);
                if (!empty($filters['date_to'])) $q->whereDate('attendances.date', '<=', $filters['date_to']);
                return $q->orderByDesc('attendances.date');

            default:
                abort(400, 'Invalid source');
        }
    }
}
