<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\{Attendance,Grade,Student,Document};
use Illuminate\Http\Request;

class StudentController extends Controller {
    public function index(Request $request) {
        $students = Student::with(['class','stream','house'])
            ->when($request->status, fn($q)=>$q->where('admission_status',$request->status))
            ->when($request->class_id, fn($q)=>$q->where('class_id',$request->class_id))
            ->when($request->search, fn($q)=>$q->where('full_name','like',"%{$request->search}%")->orWhere('index_number','like',"%{$request->search}%"))
            ->paginate($request->per_page ?? 20);
        return response()->json($students);
    }
    public function show(Student $student) {
        return response()->json($student->load(['class','stream','house','guardians','healthRecord']));
    }
    public function store(Request $request) {
        $this->authorize('create_students');
        $student = Student::create($request->validate(['full_name'=>'required','gender'=>'required|in:male,female','index_number'=>'required|unique:students']));
        return response()->json($student, 201);
    }
    public function update(Request $request, Student $student) {
        $this->authorize('edit_students');
        $student->update($request->validated());
        return response()->json($student);
    }
    public function destroy(Student $student) {
        $this->authorize('delete_students');
        $student->delete();
        return response()->json(['message'=>'Deleted.']);
    }
    public function grades(Request $request, Student $student) {
        $grades = Grade::where('student_id',$student->id)->with(['subject','term.academicYear'])
            ->when($request->term_id, fn($q)=>$q->where('term_id',$request->term_id))
            ->get();
        return response()->json($grades);
    }
    public function attendance(Request $request, Student $student) {
        $records = Attendance::where('student_id',$student->id)
            ->when($request->term_id, fn($q)=>$q->where('term_id',$request->term_id))
            ->selectRaw('status, COUNT(*) as count')->groupBy('status')->get();
        return response()->json($records);
    }
    public function documents(Student $student) {
        return response()->json($student->documents()->with('documentType')->get());
    }
}
