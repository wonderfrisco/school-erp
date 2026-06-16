<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{TransportRoute,StudentTransportAllocation};
use App\Services\AuditService;
use Illuminate\Http\Request;

class TransportController extends Controller {
    public function __construct(private AuditService $audit) {}

    public function index() {
        $this->authorize('view_transport');
        $routes = TransportRoute::where('is_active',true)
            ->withCount('allocations')->orderBy('route_name')->get();
        return view('admin.transport.index', compact('routes'));
    }

    public function allocate(Request $request) {
        $this->authorize('manage_transport');
        $data = $request->validate([
            'student_id'           => 'required|exists:students,id',
            'transport_route_id'   => 'required|exists:transport_routes,id',
            'academic_year_id'     => 'required|exists:academic_years,id',
            'pickup_stop'          => 'nullable|string|max:150',
        ]);
        StudentTransportAllocation::updateOrCreate(
            ['student_id'=>$data['student_id'],'academic_year_id'=>$data['academic_year_id']],
            array_merge($data, ['school_id'=>auth()->user()->school_id])
        );
        return back()->with('success','Student allocated to route.');
    }

    public function unallocated() {
        $this->authorize('view_transport');
        $activeYear = \App\Models\AcademicYear::current();
        $students = \App\Models\Student::where('status','Day')->where('is_active',true)
            ->whereDoesntHave('transportAllocation', fn($q)=>$q->where('academic_year_id',$activeYear?->id))
            ->orderBy('full_name')->paginate(config('school-erp.pagination', 20));
        $routes = TransportRoute::where('is_active',true)->get();
        return view('admin.transport.unallocated', compact('students','routes','activeYear'));
    }
}

