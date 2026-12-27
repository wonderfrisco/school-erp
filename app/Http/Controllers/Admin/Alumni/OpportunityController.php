<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\AlumniOpportunity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Jobs, internships and scholarships: staff approve what alumni post, or post their own. */
class OpportunityController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('manage_alumni');

        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected'], true) ? $request->query('status') : 'pending';

        return view('admin.alumni.opportunities.index', [
            'status'        => $status,
            'counts'        => AlumniOpportunity::query()->groupBy('status')->selectRaw('status, COUNT(*) as total')->pluck('total', 'status'),
            'opportunities' => AlumniOpportunity::where('status', $status)
                                   ->with('alumni:id,full_name,graduation_year', 'poster:id,name', 'reviewer:id,name')
                                   ->latest()->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('manage_alumni');

        return view('admin.alumni.opportunities.form', ['opportunity' => new AlumniOpportunity(['type' => 'job', 'audience' => 'both'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage_alumni');

        // Staff posts need no review.
        AlumniOpportunity::create(self::rules($request) + [
            'posted_by'   => $request->user()->id,
            'status'      => 'approved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.alumni.opportunities.index', ['status' => 'approved'])->with('success', 'Opportunity published.');
    }

    public function edit(AlumniOpportunity $opportunity): View
    {
        $this->authorize('manage_alumni');

        return view('admin.alumni.opportunities.form', compact('opportunity'));
    }

    public function update(Request $request, AlumniOpportunity $opportunity): RedirectResponse
    {
        $this->authorize('manage_alumni');

        $opportunity->update(self::rules($request));

        return redirect()->route('admin.alumni.opportunities.index', ['status' => $opportunity->status])->with('success', 'Opportunity updated.');
    }

    public function review(Request $request, AlumniOpportunity $opportunity): RedirectResponse
    {
        $this->authorize('manage_alumni');

        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'note'   => 'nullable|string|max:255|required_if:status,rejected',
        ], ['note.required_if' => 'Give a reason so the poster knows what to change.']);

        $opportunity->update([
            'status'      => $data['status'],
            'review_note' => $data['note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', $data['status'] === 'approved' ? "“{$opportunity->title}” is now live." : "“{$opportunity->title}” was rejected.");
    }

    public function destroy(AlumniOpportunity $opportunity): RedirectResponse
    {
        $this->authorize('manage_alumni');

        $opportunity->delete();

        return back()->with('success', 'Opportunity deleted.');
    }

    /** Shared by staff and the alumni portal. */
    public static function rules(Request $request): array
    {
        return $request->validate([
            'type'         => ['required', Rule::in(array_keys(AlumniOpportunity::TYPES))],
            'title'        => 'required|string|max:150',
            'organisation' => 'required|string|max:150',
            'location'     => 'nullable|string|max:120',
            'description'  => 'required|string|max:5000',
            'how_to_apply' => 'nullable|string|max:2000',
            'apply_url'    => ['nullable', 'url:https,http', 'max:255'],
            'deadline'     => 'nullable|date|after_or_equal:today',
            'audience'     => ['required', Rule::in(array_keys(AlumniOpportunity::AUDIENCES))],
        ]);
    }
}
