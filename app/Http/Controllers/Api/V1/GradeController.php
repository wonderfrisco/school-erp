<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\{Grade,SchoolClass,Term};
use Illuminate\Http\Request;

class GradeController extends Controller {
    public function index(Request $request) {
        $grades = Grade::with(['student','subject','term'])
            ->when($request->student_id, fn($q)=>$q->where('student_id',$request->student_id))
            ->when($request->term_id, fn($q)=>$q->where('term_id',$request->term_id))
            ->when($request->class_id, fn($q)=>$q->where('class_id',$request->class_id))
            ->paginate($request->per_page ?? 50);
        return response()->json($grades);
    }
    public function show(Grade $grade) { return response()->json($grade->load(['student','subject','term'])); }
    public function classResults(SchoolClass $class, Term $term) {
        $grades = Grade::where('class_id',$class->id)->where('term_id',$term->id)
            ->with(['student','subject'])->get();
        $byStudent = $grades->groupBy('student_id')->map(fn($g)=>[
            'student' => $g->first()->student,
            'aggregate' => $g->sum('total_score'),
            'subjects' => $g->map(fn($r)=>['subject'=>$r->subject?->name,'score'=>$r->total_score,'grade'=>$r->grade]),
        ])->sortByDesc('aggregate')->values();
        return response()->json(['class'=>$class->name,'term'=>$term->name,'results'=>$byStudent]);
    }
}
