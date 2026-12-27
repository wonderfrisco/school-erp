<?php

namespace App\Http\Controllers\Student;

use App\Models\AlumniOpportunity;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Jobs, internships and scholarships posted by alumni and approved by staff. */
class OpportunityController extends BaseStudentPortalController
{
    public function index(Request $request): View
    {
        $student = $this->getStudent();
        $type    = array_key_exists((string) $request->query('type'), AlumniOpportunity::TYPES) ? $request->query('type') : null;

        return view('student.opportunities.index', [
            'student'       => $student,
            'type'          => $type,
            'opportunities' => AlumniOpportunity::live()->forStudents()
                                   ->when($type, fn ($q) => $q->where('type', $type))
                                   ->with('alumni:id,full_name,graduation_year')
                                   ->orderByRaw('deadline IS NULL')->orderBy('deadline')->latest()
                                   ->paginate(20)->withQueryString(),
        ]);
    }
}
