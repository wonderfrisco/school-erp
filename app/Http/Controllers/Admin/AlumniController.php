<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\Program;
use App\Services\SmsService;
use Illuminate\Http\Request;

class AlumniController extends Controller
{
    public function __construct(private SmsService $sms) {}

    public function index(Request $request)
    {
        $this->authorize('view_alumni');

        $search    = trim($request->input('search', ''));
        $yearFilter = $request->input('year');
        $progFilter = $request->input('program');

        $query = Alumni::query()
            ->when($search,     fn($q) => $q->where('full_name',    'like', "%{$search}%")
                                            ->orWhere('index_number','like', "%{$search}%"))
            ->when($yearFilter, fn($q) => $q->where('graduation_year', $yearFilter))
            ->when($progFilter, fn($q) => $q->where('program', $progFilter))
            ->orderByDesc('graduation_year')
            ->orderBy('full_name');

        // JSON branch for live search
        if ($request->ajax()) {
            $rows = $query->limit(50)->get(['id','full_name','index_number','graduation_year','program','phone_number','email','current_occupation']);
            return response()->json($rows->map(fn($a) => [
                'id'                 => $a->id,
                'full_name'          => $a->full_name,
                'initial'            => strtoupper(substr($a->full_name, 0, 1)),
                'index_number'       => $a->index_number,
                'graduation_year'    => $a->graduation_year,
                'program'            => $a->program,
                'phone_number'              => $a->phone,
                'current_occupation' => $a->current_occupation,
                'show_url'           => route('admin.alumni.show', $a),
                'edit_url'           => route('admin.alumni.edit', $a),
            ]));
        }

        $alumni = $query->paginate(config('school-erp.pagination', 20))->withQueryString();

        // Stats
        $total      = Alumni::count();
        $thisYear   = date('Y');
        $cohortSize = Alumni::where('graduation_year', $thisYear)->count();
        $withPhone  = Alumni::whereNotNull('phone_number')->where('phone_number', '!=', '')->count();

        // Cohort years for tab bar
        $years = Alumni::selectRaw('graduation_year')
            ->distinct()
            ->orderByDesc('graduation_year')
            ->pluck('graduation_year');

        // Programmes for filter dropdown
        $programmes = Alumni::selectRaw('program')
            ->whereNotNull('program')
            ->distinct()
            ->orderBy('program')
            ->pluck('program');

        return view('admin.alumni.index', compact(
            'alumni', 'search', 'yearFilter', 'progFilter',
            'total', 'cohortSize', 'withPhone', 'years', 'programmes'
        ));
    }

    public function create()
    {
        $this->authorize('manage_alumni');
        $programs = Program::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        return view('admin.alumni.create', compact('programs'));
    }

    public function store(Request $request)
    {
        $this->authorize('manage_alumni');
        $data = $request->validate([
            'full_name'          => 'required|string|max:200',
            'index_number'       => 'required|string|max:50',
            'graduation_year'    => 'required|integer|min:1980|max:' . (date('Y') + 1),
            'program'            => 'nullable|string|max:100',
            'phone_number'              => 'nullable|string|max:20',
            'email'              => 'nullable|email|max:255',
            'current_occupation' => 'nullable|string|max:255',
            'current_location'   => 'nullable|string|max:255',
        ]);
        Alumni::create(array_merge($data, ['status' => 'active']));
        return redirect()->route('admin.alumni.index')->with('success', 'Alumni record added.');
    }

    public function show(Alumni $alumni)
    {
        $this->authorize('view_alumni');
        return view('admin.alumni.show', compact('alumni'));
    }

    public function edit(Alumni $alumni)
    {
        $this->authorize('manage_alumni');
        $programs = Program::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        return view('admin.alumni.edit', compact('alumni', 'programs'));
    }

    public function update(Request $request, Alumni $alumni)
    {
        $this->authorize('manage_alumni');
        $alumni->update($request->validate([
            'full_name'          => 'required',
            'graduation_year'    => 'required|integer',
            'program'            => 'nullable|string',
            'phone_number'              => 'nullable',
            'email'              => 'nullable|email',
            'current_occupation' => 'nullable',
            'current_location'   => 'nullable',
        ]));
        return redirect()->route('admin.alumni.show', $alumni)->with('success', 'Alumni updated.');
    }

    public function bulkSms(Request $request)
    {
        $this->authorize('manage_alumni');
        $request->validate(['message' => 'required|string|min:5|max:320', 'year' => 'nullable|integer']);
        $query = Alumni::whereNotNull('phone_number')->where('phone_number', '!=', '');
        if ($request->year) $query->where('graduation_year', $request->year);
        $phones = $query->pluck('phone_number')->toArray();
        $sent   = $this->sms->sendBulk($phones, $request->message, current_school());
        return back()->with('success', "SMS sent to {$sent} alumni.");
    }
}
