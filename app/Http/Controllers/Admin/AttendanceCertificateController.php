<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, Attendance, Student, Term};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceCertificateController extends Controller
{
    public function download(Request $request)
    {
        $this->authorize('export_attendance');
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'term_id'    => 'required|exists:terms,id',
        ]);

        $student = Student::with('class')->findOrFail($request->student_id);
        $term    = Term::with('academicYear')->findOrFail($request->term_id);
        $school  = current_school();

        // School days from the academic calendar (weekdays in term, less holidays and breaks).
        $termDays  = $term->total_school_days;
        $totalDays = $termDays > 0
            ? $termDays
            : (int) (DB::table('attendances')
                ->where('term_id', $term->id)->where('attendee_type', 'student')->where('period', 0)
                ->selectRaw('COUNT(DISTINCT date) as days')->value('days') ?? 0);

        $records = Attendance::where('student_id', $student->id)
            ->where('term_id', $term->id)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->orderBy('date')
            ->get();

        $present = $records->where('status', 'present')->count();
        $absent  = $records->where('status', 'absent')->count();
        $late    = $records->where('status', 'late')->count();
        $excused = $records->where('status', 'excused')->count();
        $pct     = $totalDays > 0 ? round(($present / $totalDays) * 100) : 0;

        $logoPath = null;
        if ($school->logo) {
            $path = storage_path('app/public/' . $school->logo);
            if (file_exists($path)) {
                $logoPath = 'data:image/' . pathinfo($path, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($path));
            }
        }

        $pdf = Pdf::loadView('admin.attendance.certificate-pdf', compact(
            'student', 'term', 'school', 'records',
            'present', 'absent', 'late', 'excused', 'pct', 'totalDays', 'logoPath'
        ))->setPaper('A4', 'portrait');

        $filename = "attendance-certificate-{$student->index_number}-{$term->name}.pdf";
        return $pdf->download($filename);
    }
}
