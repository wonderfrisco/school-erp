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
    private const TABS = ['pending', 'approved', 'expired', 'rejected'];

    public function index(Request $request): View
    {
        $this->authorize('manage_alumni');

        $status   = in_array($request->query('status'), self::TABS, true) ? $request->query('status') : 'pending';
        $q        = trim((string) $request->query('q', ''));
        $type     = array_key_exists((string) $request->query('type'), AlumniOpportunity::TYPES) ? (string) $request->query('type') : '';
        $audience = array_key_exists((string) $request->query('audience'), AlumniOpportunity::AUDIENCES) ? (string) $request->query('audience') : '';

        $expired = fn ($w) => $w->where('status', 'approved')->whereNotNull('deadline')->whereDate('deadline', '<', today());
        $tab = fn ($key) => match ($key) {
            'approved' => AlumniOpportunity::live(),
            'expired'  => $expired(AlumniOpportunity::query()),
            default    => AlumniOpportunity::where('status', $key),
        };

        $counts = collect(self::TABS)->mapWithKeys(fn ($k) => [$k => $tab($k)->count()]);

        $opportunities = $tab($status)
            ->with('alumni:id,full_name,graduation_year', 'poster:id,name', 'reviewer:id,name')
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('title', 'like', "%{$q}%")
                ->orWhere('organisation', 'like', "%{$q}%")->orWhere('location', 'like', "%{$q}%")))
            ->when($type !== '', fn ($w) => $w->where('type', $type))
            ->when($audience !== '', fn ($w) => $w->where('audience', $audience))
            ->when($status === 'approved', fn ($w) => $w->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')->orderBy('deadline'))
            ->latest()->paginate(20)->withQueryString();

        $live = AlumniOpportunity::live()->get(['id', 'type', 'audience', 'deadline', 'alumni_id', 'title', 'organisation']);

        return view('admin.alumni.opportunities.index', [
            'status'        => $status,
            'q'             => $q,
            'type'          => $type,
            'audience'      => $audience,
            'counts'        => $counts,
            'opportunities' => $opportunities,
            'stats'         => [
                'live'          => $live->count(),
                'closing'       => $live->filter(fn ($o) => $o->deadline && $o->deadline->lte(today()->addDays(7)))->count(),
                'for_students'  => $live->whereIn('audience', ['both', 'students'])->count(),
                'from_alumni'   => $live->whereNotNull('alumni_id')->count(),
                'posted_90'     => AlumniOpportunity::where('created_at', '>=', now()->subDays(90))->count(),
            ],
            'byType'        => $live->countBy('type')->sortDesc(),
            'closingSoon'   => $live->filter(fn ($o) => $o->deadline && $o->deadline->lte(today()->addDays(14)))->sortBy('deadline')->take(6)->values(),
            'topPosters'    => AlumniOpportunity::where('status', 'approved')->whereNotNull('alumni_id')
                                   ->groupBy('alumni_id')->selectRaw('alumni_id, COUNT(*) as total')->orderByDesc('total')->limit(5)
                                   ->with('alumni:id,full_name,graduation_year')->get(),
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
