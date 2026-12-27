<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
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

        return view('admin.alumni.import.index', [
            'columns' => array_keys(AlumniImportService::COLUMNS),
            'max'     => AlumniImportService::MAX_ROWS,
            'result'  => session('import_result'),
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
                ], "Imported {$result['created']} alumni from a spreadsheet");
            } catch (\Throwable $e) {}
        }

        return redirect()->route('admin.alumni.import.index')->with('import_result', $result);
    }
}
