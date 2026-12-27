<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Admin\Alumni\OpportunityController as AdminOpportunityController;
use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniOpportunity;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpportunityController extends Controller
{
    public function index(Request $request, School $school): View
    {
        $alumni = $this->alumni($request);
        $type   = array_key_exists((string) $request->query('type'), AlumniOpportunity::TYPES) ? $request->query('type') : null;

        return view('alumni.opportunities', [
            'school'        => $school,
            'alumni'        => $alumni,
            'type'          => $type,
            'opportunities' => AlumniOpportunity::live()->forAlumni()->when($type, fn ($q) => $q->where('type', $type))
                                   ->with('alumni:id,full_name,graduation_year')
                                   ->orderByRaw('deadline IS NULL')->orderBy('deadline')->latest()->paginate(20)->withQueryString(),
            'mine'          => AlumniOpportunity::where('alumni_id', $alumni->id)->latest()->get(),
        ]);
    }

    public function store(Request $request, School $school): RedirectResponse
    {
        $alumni = $this->alumni($request);

        $openPosts = AlumniOpportunity::where('alumni_id', $alumni->id)->where('status', 'pending')->count();
        if ($openPosts >= 5) {
            return back()->withInput()->withErrors(['title' => 'You have 5 posts waiting for approval. Please wait for those to be checked.']);
        }

        AlumniOpportunity::create(AdminOpportunityController::rules($request) + [
            'school_id' => $alumni->school_id,
            'alumni_id' => $alumni->id,
            'status'    => 'pending',
        ]);

        return back()->with('success', 'Thank you! The school will check your post before it is shown.');
    }

    public function destroy(Request $request, School $school, AlumniOpportunity $opportunity): RedirectResponse
    {
        abort_unless($opportunity->alumni_id === $this->alumni($request)->id, 404);

        $opportunity->delete();

        return back()->with('success', 'Post removed.');
    }

    private function alumni(Request $request): Alumni
    {
        return $request->attributes->get('alumni');
    }
}
