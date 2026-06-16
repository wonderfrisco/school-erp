<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Http\Request;

class StaffController extends Controller {
    public function index(Request $request) {
        return response()->json(Staff::with(['class','house'])
            ->when($request->employment_type, fn($q)=>$q->where('employment_type',$request->employment_type))
            ->when($request->status, fn($q)=>$q->where('status',$request->status))
            ->paginate($request->per_page ?? 20));
    }
    public function show(Staff $staff) { return response()->json($staff->load(['class','house','subjects'])); }
    public function store(Request $request) { $this->authorize('manage_staff'); return response()->json(Staff::create($request->all()), 201); }
    public function update(Request $request, Staff $staff) { $this->authorize('manage_staff'); $staff->update($request->all()); return response()->json($staff); }
    public function destroy(Staff $staff) { $this->authorize('manage_staff'); $staff->delete(); return response()->json(['message'=>'Deleted.']); }
}
