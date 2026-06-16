<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends Controller {
    public function index(Request $request) {
        return response()->json(Announcement::where('published_at','<=',now())
            ->when($request->audience, fn($q)=>$q->where('audience',$request->audience))
            ->orderByDesc('published_at')->paginate(config('school-erp.pagination', 20)));
    }
    public function show(Announcement $announcement) { return response()->json($announcement); }
}
