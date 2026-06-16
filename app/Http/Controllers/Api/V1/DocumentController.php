<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;

class DocumentController extends Controller {
    public function index(Request $request) {
        return response()->json(Document::with(['student','documentType'])
            ->when($request->student_id, fn($q)=>$q->where('student_id',$request->student_id))
            ->when($request->status, fn($q)=>$q->where('status',$request->status))
            ->paginate(25));
    }
    public function show(Document $document) { return response()->json($document->load(['student','documentType','reviewedBy'])); }
}
