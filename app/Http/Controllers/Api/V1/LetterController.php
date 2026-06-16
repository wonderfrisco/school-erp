<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\Letter;
use Illuminate\Http\Request;

class LetterController extends Controller {
    public function index(Request $request) {
        return response()->json(Letter::when($request->status, fn($q)=>$q->where('status',$request->status))
            ->orderByDesc('received_date')->paginate(config('school-erp.pagination', 20)));
    }
    public function show(Letter $letter) { return response()->json($letter->load(['receivedBy','assignedTo','attachments'])); }
}
