<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\SchoolEvent;
use Illuminate\Http\Request;

class EventController extends Controller {
    public function index(Request $request) {
        return response()->json(SchoolEvent::when($request->upcoming, fn($q)=>$q->where('event_date','>=',today()))
            ->when($request->audience, fn($q)=>$q->whereIn('audience',[$request->audience,'all']))
            ->orderBy('event_date')->paginate(config('school-erp.pagination', 20)));
    }
    public function show(SchoolEvent $event) { return response()->json($event); }
}
