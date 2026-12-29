<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\GhanaRegion;
use App\Models\Program;
use App\Services\AlumniService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DirectoryController extends Controller
{
    public function __construct(private AlumniService $alumni) {}

    /** Views, sorts and filters the directory understands, read from the query string. */
    public const VIEWS = [
        ''           => 'Everyone',
        'verified'   => 'Phone confirmed',
        'unverified' => 'Phone not confirmed',
        'no_phone'   => 'No phone',
        'portal'     => 'Used the portal',
        'never'      => 'Never signed in',
        'recent'     => 'Added in 30 days',
    ];

    public const SORTS = [
        ''       => 'Newest class first',
        'oldest' => 'Oldest class first',
        'name'   => 'Name A–Z',
        'added'  => 'Recently added',
        'active' => 'Recently active',
    ];

    private function filters(Request $request): array
    {
        $view = (string) $request->input('view', '');
        $sort = (string) $request->input('sort', '');

        return [
            'search'   => trim((string) $request->input('search', '')),
            'year'     => $request->input('year') ?: null,
            'program'  => $request->input('program') ?: null,
            'industry' => $request->input('industry') ?: null,
            'removal'  => $request->boolean('removal'),
            'view'     => array_key_exists($view, self::VIEWS) ? $view : '',
            'sort'     => array_key_exists($sort, self::SORTS) ? $sort : '',
        ];
    }

    public function index(Request $request)
    {
        $this->authorize('view_alumni');

        $filters = $this->filters($request);
        $query = $this->alumni->filteredQuery($filters);

        // JSON branch for live search (kept for API-style callers)
        if ($request->ajax() && ! $request->boolean('_partial')) {
            $rows = $query->limit(50)->get(['id', 'full_name', 'index_number', 'graduation_year', 'program', 'phone_number']);

            return response()->json($rows->map(fn (Alumni $a) => [
                'id'              => $a->id,
                'full_name'       => $a->full_name,
                'initial'         => strtoupper(substr($a->full_name, 0, 1)),
                'index_number'    => $a->index_number,
                'graduation_year' => $a->graduation_year,
                'program'         => $a->program,
                'phone_number'    => $a->phone_number,
                'show_url'        => route('admin.alumni.directory.show', $a),
                'edit_url'        => route('admin.alumni.directory.edit', $a),
            ]));
        }

        $perPage = in_array((int) $request->input('per'), [25, 50, 100], true) ? (int) $request->input('per') : 25;
        $alumni = $query
            ->with('region:id,name')
            ->withCount('education')
            ->paginate($perPage)
            ->withQueryString();

        $data = [
            'alumni'  => $alumni,
            'filters' => $filters,
            'perPage' => $perPage,
        ];

        // Instant search: just the results block
        if ($request->boolean('_partial')) {
            return view('admin.alumni.directory._results', $data);
        }

        // How many alumni each quick view holds, given the other filters
        $base = array_merge($filters, ['view' => '', 'sort' => '']);
        $viewCounts = collect(self::VIEWS)->keys()
            ->mapWithKeys(fn ($v) => [$v => $this->alumni->filteredQuery(array_merge($base, ['view' => $v]))->reorder()->count()])
            ->all();

        return view('admin.alumni.directory.index', $data + [
            'viewCounts' => $viewCounts,
            'stats'      => $this->alumni->stats(),
            'years'      => \App\Models\Alumni::confirmed()->selectRaw('graduation_year, COUNT(*) as total')
                ->groupBy('graduation_year')->orderByDesc('graduation_year')->pluck('total', 'graduation_year'),
            'programmes' => $this->alumni->programmes(),
            'industries' => \App\Models\Alumni::confirmed()->whereNotNull('industry')->where('industry', '!=', '')
                ->distinct()->orderBy('industry')->pluck('industry'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('manage_alumni');

        return view('admin.alumni.directory.create', [
            'programs' => $this->programs(),
            'regions'  => GhanaRegion::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage_alumni');

        $alumni = Alumni::create(array_merge($request->validate($this->rules()), [
            'status'        => Alumni::STATUS_ACTIVE,
            'signup_source' => Alumni::SOURCE_MANUAL,
        ]));

        return redirect()->route('admin.alumni.directory.show', $alumni)->with('success', 'Alumni record added.');
    }

    public function show(Alumni $alumni): View
    {
        $this->authorize('view_alumni');
        $alumni->load(['student:id,full_name', 'house:id,name', 'region:id,name', 'education', 'mentor', 'offices']);

        $canFinance = auth()->user()->can('manage_alumni_finance');

        $dues = $canFinance ? app(\App\Services\AlumniDuesService::class)->duesFor($alumni) : collect();
        $payments = $canFinance
            ? $alumni->duePayments()->successful()->with('due:id,title')->latest('paid_at')->limit(10)->get()
            : collect();
        $gifts = $canFinance
            ? $alumni->donations()->successful()->with('project:id,title')->latest('paid_at')->limit(10)->get()
            : collect();
        $opportunities = $alumni->opportunities()->latest()->limit(5)->get(['id', 'title', 'type', 'status', 'created_at']);

        // Profile gaps, in the order that matters most to the school
        $checks = [
            'Phone confirmed'          => $alumni->isContactVerified(),
            'Email address'            => filled($alumni->email),
            'Photo'                    => filled($alumni->profile_photo),
            'Job or occupation'        => filled($alumni->job_title ?: $alumni->current_occupation),
            'Industry'                 => filled($alumni->industry),
            'Where they live'          => filled($alumni->current_location) || filled($alumni->region_id) || filled($alumni->country),
            'Education after school'   => $alumni->education->isNotEmpty(),
        ];

        // Records that may be the same person: same phone, or same name in a nearby class
        $possibleDuplicates = Alumni::confirmed()
            ->where('id', '!=', $alumni->id)
            ->where(function ($q) use ($alumni) {
                if ($alumni->phone_number) {
                    $q->orWhere('phone_number', $alumni->phone_number);
                }
                $q->orWhere(fn ($n) => $n->whereRaw('LOWER(full_name) = ?', [mb_strtolower(trim($alumni->full_name))])
                    ->whereBetween('graduation_year', [(string) ((int) $alumni->graduation_year - 1), (string) ((int) $alumni->graduation_year + 1)]));
            })
            ->limit(3)
            ->get(['id', 'full_name', 'index_number', 'graduation_year', 'phone_number']);

        $classmates = Alumni::confirmed()->where('id', '!=', $alumni->id)->where('graduation_year', $alumni->graduation_year);
        $network = [
            'class'     => (clone $classmates)->count(),
            'programme' => $alumni->program ? (clone $classmates)->where('program', $alumni->program)->count() : 0,
            'industry'  => $alumni->industry ? Alumni::confirmed()->where('id', '!=', $alumni->id)->where('industry', $alumni->industry)->count() : 0,
            'sample'    => (clone $classmates)
                ->when($alumni->program, fn ($q) => $q->orderByRaw('program = ? DESC', [$alumni->program]))
                ->orderByRaw('last_login_at IS NULL')->orderByDesc('last_login_at')
                ->limit(5)->get(['id', 'full_name', 'program', 'job_title', 'current_occupation', 'employer', 'profile_photo']),
        ];

        return view('admin.alumni.directory.show', [
            'alumni'             => $alumni,
            'canFinance'         => $canFinance,
            'dues'               => $dues,
            'payments'           => $payments,
            'gifts'              => $gifts,
            'givenTotal'         => $canFinance ? round((float) $alumni->donations()->successful()->sum('amount'), 2) : 0,
            'opportunities'      => $opportunities,
            'checks'             => $checks,
            'possibleDuplicates' => $possibleDuplicates,
            'network'            => $network,
            'timeline'           => $this->timeline($alumni, $payments, $gifts, $opportunities),
            'currency'           => school_currency(),
        ]);
    }

    /** One alumnus's history, newest first. */
    private function timeline(Alumni $alumni, $payments, $gifts, $opportunities): \Illuminate\Support\Collection
    {
        $source = [
            Alumni::SOURCE_GRADUATION => 'Became an alumnus on graduating',
            Alumni::SOURCE_SELF_SIGNUP => 'Joined through the alumni sign-up page',
            Alumni::SOURCE_IMPORT => 'Imported from a spreadsheet',
            Alumni::SOURCE_MANUAL => 'Added by staff',
        ];
        $events = collect([
            ['at' => $alumni->created_at, 'icon' => 'joined', 'text' => $source[$alumni->signup_source] ?? 'Record created'],
            ['at' => $alumni->consent_at, 'icon' => 'shield', 'text' => 'Agreed to how the school uses their details'],
            ['at' => $alumni->contact_verified_at, 'icon' => 'check', 'text' => 'Confirmed their phone number with an SMS code'],
            ['at' => $alumni->last_login_at, 'icon' => 'login', 'text' => 'Last signed in to the alumni portal'],
            ['at' => $alumni->removal_requested_at, 'icon' => 'alert', 'text' => 'Asked for their data to be removed'],
            ['at' => $alumni->mentor?->created_at, 'icon' => 'mentor', 'text' => 'Offered to mentor students ('.strtolower(\App\Models\AlumniMentor::STATUSES[$alumni->mentor?->status] ?? '').')'],
        ]);
        foreach ($payments as $p) {
            $events->push(['at' => $p->paid_at, 'icon' => 'money', 'text' => 'Paid '.school_currency().' '.number_format((float) $p->amount, 2).' towards '.($p->due?->title ?? 'dues')]);
        }
        foreach ($gifts as $g) {
            $events->push(['at' => $g->paid_at, 'icon' => 'gift', 'text' => 'Gave '.school_currency().' '.number_format((float) $g->amount, 2).' to '.($g->project?->title ?? 'an appeal').($g->is_anonymous ? ' (anonymously)' : '')]);
        }
        foreach ($opportunities as $o) {
            $events->push(['at' => $o->created_at, 'icon' => 'work', 'text' => 'Posted an opportunity: '.$o->title]);
        }
        foreach ($alumni->offices as $o) {
            $events->push(['at' => $o->starts_on ?? $o->created_at, 'icon' => 'star', 'text' => 'Became '.$o->position.($o->graduation_year ? ' for the class of '.$o->graduation_year : ' of the association')]);
        }

        return $events->filter(fn ($e) => $e['at'])->sortByDesc('at')->values();
    }

    public function edit(Alumni $alumni): View|RedirectResponse
    {
        $this->authorize('manage_alumni');
        if ($alumni->isPending()) {
            return redirect()->route('admin.alumni.signups.index')->with('info', 'Approve or reject this sign-up first.');
        }

        return view('admin.alumni.directory.edit', [
            'alumni'   => $alumni,
            'programs' => $this->programs(),
            'regions'  => GhanaRegion::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Alumni $alumni): RedirectResponse
    {
        $this->authorize('manage_alumni');
        abort_if($alumni->isPending(), 422, 'Approve or reject this sign-up first.');

        $alumni->fill($request->validate($this->rules(updating: true)));
        // A number typed in by staff has not been confirmed by the alumnus.
        if ($alumni->isDirty('phone_number')) {
            $alumni->contact_verified_at = null;
        }
        $alumni->save();

        return redirect()->route('admin.alumni.directory.show', $alumni)->with('success', 'Alumni record updated.');
    }

    public function destroy(Alumni $alumni): RedirectResponse
    {
        $this->authorize('manage_alumni');

        $name = $alumni->full_name;
        $this->alumni->deleteAlumni($alumni);

        return redirect()->route('admin.alumni.directory.index')->with('success', "Alumni record for {$name} deleted.");
    }

    public function exportExcel(Request $request)
    {
        $this->authorize('view_alumni');

        $filters = $this->filters($request);
        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        if ($ids) {
            $filters = ['ids' => array_slice($ids, 0, 2000)];
        }
        $alumni = $this->alumni->filteredQuery($filters)->limit(2000)->get();

        // Exports carry phone numbers: keep a record of who took one.
        try {
            app(\App\Services\AuditService::class)->log('alumni.exported', null, null, [
                'rows' => $alumni->count(), 'filters' => array_filter($filters),
            ], "Exported {$alumni->count()} alumni records to Excel");
        } catch (\Throwable $e) {}

        $school = current_school();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Alumni');
        $sheet->setShowGridlines(false);

        $lastCol = 'I';

        // Row 1: School name banner
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($school->name ?? 'SCHOOL'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        // Row 2: Subtitle strip
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Alumni Directory     |     Generated: '.now()->format('d M Y, H:i').'     |     '.$alumni->count().' records');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '065F46']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']],
            'alignment' => ['horizontal' => 'center'],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Row 4: Headers
        $headers = ['#', 'Full Name', 'Index Number', 'Graduation Year', 'Programme', 'Phone', 'Email', 'Occupation', 'Location'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue(chr(65 + $i).'4', $h);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F2937']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);
        $sheet->freezePane('B5');

        foreach ([5, 28, 16, 16, 22, 16, 28, 22, 22] as $i => $w) {
            $sheet->getColumnDimension(chr(65 + $i))->setWidth($w);
        }

        $row = 5;
        foreach ($alumni as $i => $a) {
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $a->full_name);
            $sheet->setCellValueExplicit("C{$row}", (string) $a->index_number, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("D{$row}", $a->graduation_year);
            $sheet->setCellValue("E{$row}", $a->program);
            $sheet->setCellValueExplicit("F{$row}", (string) $a->phone_number, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("G{$row}", $a->email);
            $sheet->setCellValue("H{$row}", $a->current_occupation);
            $sheet->setCellValue("I{$row}", $a->current_location);

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F0FDF4']],
                ]);
            }
            $row++;
        }

        $sheet->getStyle("A5:{$lastCol}".max($row - 1, 5))->getFont()->setSize(9);
        $sheet->getStyle("A4:{$lastCol}".max($row - 1, 5))->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => 'E5E7EB']],
                'outline'    => ['borderStyle' => 'medium', 'color' => ['rgb' => '059669']],
            ],
        ]);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'alumni-directory-'.now()->format('Y-m-d').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /** One rule set for create and edit, so edit is no longer weaker than create. */
    private function rules(bool $updating = false): array
    {
        return [
            'full_name'          => 'required|string|max:200',
            // Records created before index numbers were stored may lack one; allow editing them.
            'index_number'       => ($updating ? 'nullable' : 'required').'|string|max:50',
            'graduation_year'    => 'required|integer|min:1950|max:'.(now()->year + 1),
            'program'            => 'nullable|string|max:100',
            'phone_number'       => 'nullable|string|max:20',
            'email'              => 'nullable|email|max:255',
            'current_occupation' => 'nullable|string|max:255',
            'current_location'   => 'nullable|string|max:255',
            'employer'           => 'nullable|string|max:255',
            'job_title'          => 'nullable|string|max:255',
            'industry'           => ['nullable', Rule::in(config('school-erp.alumni.industries'))],
            'country'            => 'nullable|string|max:80',
            'region_id'          => 'nullable|integer|exists:ghana_regions,id',
            'linkedin_url'       => ['nullable', 'url', 'max:255', 'regex:#^https?://([a-z]+\.)?linkedin\.com/#i'],
            'status'             => ($updating ? 'required' : 'nullable').'|in:active,inactive',
        ];
    }

    /** Profile photo for staff (the file lives on the private disk). */
    public function photo(Alumni $alumni)
    {
        $this->authorize('view_alumni');
        abort_unless($alumni->profile_photo && Storage::disk('private')->exists($alumni->profile_photo), 404);

        return Storage::disk('private')->response($alumni->profile_photo);
    }

    private function programs()
    {
        return Program::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
    }

    // ── Merge duplicates ─────────────────────────────────────────

    /** Side-by-side check before folding `other` (by index number) into this record. */
    public function mergePreview(Request $request, Alumni $alumni): View|RedirectResponse
    {
        $this->authorize('manage_alumni');
        abort_if($alumni->isPending(), 404);

        $index = strtoupper(trim((string) $request->query('other', '')));
        $other = $index !== '' ? Alumni::confirmed()->where('index_number', $index)->first() : null;
        if (! $other || $other->id === $alumni->id) {
            return redirect()->route('admin.alumni.directory.show', $alumni)
                ->withErrors(['other' => $index === '' ? 'Enter the index number of the duplicate record.' : 'No other alumni record has that index number.']);
        }

        $counts = fn (Alumni $a) => [
            'Dues payments' => $a->duePayments()->count(),
            'Donations'     => $a->donations()->count(),
            'Education'     => $a->education()->count(),
            'Offices held'  => $a->offices()->count(),
        ];

        return view('admin.alumni.directory.merge', [
            'keep'       => $alumni,
            'duplicate'  => $other,
            'keepCounts' => $counts($alumni),
            'dupCounts'  => $counts($other),
        ]);
    }

    public function merge(Alumni $alumni, Alumni $duplicate, \App\Services\AlumniMergeService $merger): RedirectResponse
    {
        $this->authorize('manage_alumni');
        abort_if($alumni->isPending() || $duplicate->isPending(), 404);

        $name = $duplicate->full_name;
        $kept = $merger->merge($alumni, $duplicate);

        return redirect()->route('admin.alumni.directory.show', $kept)->with('success', "{$name}'s duplicate record was merged into this one.");
    }
}
