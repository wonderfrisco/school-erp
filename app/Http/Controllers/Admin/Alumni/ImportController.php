<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AuditLog;
use App\Services\AlumniImportService;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function __construct(private AlumniImportService $importer) {}

    public function index(): View
    {
        $this->authorize('manage_alumni');

        $schoolId = (int) current_school_id();
        $records  = Alumni::confirmed();
        $total    = (clone $records)->count();

        // Where records came from.
        $labels  = [
            Alumni::SOURCE_GRADUATION  => 'Graduated in the system',
            Alumni::SOURCE_IMPORT      => 'Imported from a sheet',
            Alumni::SOURCE_SELF_SIGNUP => 'Signed up on the portal',
            Alumni::SOURCE_MANUAL      => 'Added by staff',
        ];
        $bySource = (clone $records)->selectRaw('signup_source, COUNT(*) as n')->groupBy('signup_source')->pluck('n', 'signup_source');
        $sources  = collect($labels)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'count' => (int) ($bySource[$key] ?? 0)])->values();

        // How imported people are doing since.
        $imported = Alumni::where('signup_source', Alumni::SOURCE_IMPORT);
        $importStats = [
            'total'     => (clone $imported)->count(),
            'signed_in' => (clone $imported)->whereNotNull('last_login_at')->count(),
            'phone'     => (clone $imported)->whereNotNull('phone_number')->where('phone_number', '!=', '')->count(),
            'confirmed' => (clone $imported)->whereNotNull('contact_verified_at')->count(),
        ];

        // Year groups between the oldest and newest on record that have nobody yet.
        $years = (clone $records)->select('graduation_year')->distinct()->pluck('graduation_year')
            ->map(fn ($y) => (int) $y)->filter(fn ($y) => $y >= 1900)->sort()->values();
        $gaps = $years->isEmpty() ? collect() : collect(range($years->first(), $years->last()))->diff($years)->values();

        $history = AuditLog::with('user:id,name')
            ->where('school_id', $schoolId)->where('action', 'alumni.imported')
            ->latest()->limit(8)->get();

        return view('admin.alumni.import.index', [
            'columns'     => array_keys(AlumniImportService::COLUMNS),
            'max'         => AlumniImportService::MAX_ROWS,
            'result'      => session('import_result'),
            'fileName'    => session('import_file'),
            'total'       => $total,
            'sources'     => $sources,
            'importStats' => $importStats,
            'yearRange'   => $years->isEmpty() ? null : [$years->first(), $years->last(), $years->count()],
            'gaps'        => $gaps,
            'history'     => $history,
        ]);
    }

    public function template(): StreamedResponse
    {
        $this->authorize('manage_alumni');

        $book = $this->importer->template();

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), 'alumni-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage_alumni');

        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120']);

        try {
            $result = $this->importer->import($request->file('file'), (int) current_school_id());
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => 'That file could not be read. Save it as .xlsx or .csv and try again.']);
        }

        if ($result['created'] > 0) {
            try {
                app(AuditService::class)->log('alumni.imported', null, null, [
                    'created' => $result['created'], 'skipped' => count($result['skipped']), 'errors' => count($result['errors']),
                    'file'    => mb_substr($request->file('file')->getClientOriginalName(), 0, 120),
                ], "Imported {$result['created']} alumni from a spreadsheet");
            } catch (\Throwable $e) {}
        }

        return redirect()->route('admin.alumni.import.index')
            ->with('import_result', $result)
            ->with('import_file', $request->file('file')->getClientOriginalName());
    }
}
