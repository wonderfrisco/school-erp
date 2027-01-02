<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\RemarkTemplate;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use App\Services\RemarkSuggestionService;
use App\Services\ReportCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ReportCardController extends Controller
{
    public function __construct(private ReportCardService $service) {}

    public function index(Request $request)
    {
        $this->authorize('generate_reports');
        $activeYear = AcademicYear::current();
        $activeTerm = Term::where('is_active', true)->first();

        // Classes ordered by level so band grouping is consistent
        $classes = SchoolClass::where('is_active', true)
            ->orderByRaw("FIELD(level, 'primary', 'jhs', 'shs')")
            ->orderBy('level_number')->orderBy('name')->get();

        $bands         = $classes->map(fn($c) => ['key' => $c->bandKey(), 'label' => $c->bandLabel(), 'order' => $c->bandOrder()])
                             ->unique('key')->sortBy('order')->values();
        $classesByBand = $classes->groupBy(fn($c) => $c->bandKey());

        $years = AcademicYear::orderByDesc('start_date')->get(['id', 'name', 'is_active']);

        // Derive selected year: explicit param → inferred from selected term → active year
        $selectedTermId  = $request->term_id  ?? $activeTerm?->id;
        $selectedClassId = $request->class_id;
        $selectedYearId  = $request->year_id
            ?? ($selectedTermId ? Term::find($selectedTermId)?->academic_year_id : null)
            ?? $activeYear?->id;

        // When a year is selected only show that year's terms; otherwise all terms
        $terms = $selectedYearId
            ? Term::where('academic_year_id', $selectedYearId)->with('academicYear')->orderBy('name')->get()
            : Term::with('academicYear')->orderByDesc('id')->get();

        $reportCards = collect();
        $stats       = ['total' => 0, 'generated' => 0, 'published' => 0, 'pending' => 0];

        $search = ''; // kept for view compat; filtering is now client-side

        if ($selectedClassId && $selectedTermId) {
            $termObj = Term::find($selectedTermId);
            $yearId  = $termObj?->academic_year_id ?? $activeYear?->id;

            // Year-scoped student lookup — mirrors the same logic as grade entry:
            // If any students in the class are already tagged with this year
            // (academic_year_id matches), show only those (year has been rolled over).
            // Otherwise fall back to all active students in the class.
            // Always include students with existing report cards for this year (legacy safety).
            $schoolId = current_school()->id;

            $yearRolledOver = Student::where('school_id', $schoolId)
                ->where('class_id', $selectedClassId)
                ->where('academic_year_id', $yearId)
                ->where('is_active', true)
                ->exists();

            $studentQuery = Student::where('school_id', $schoolId)
                ->where(function ($q) use ($selectedClassId, $yearId, $yearRolledOver) {
                    if ($yearRolledOver) {
                        $q->where(fn($a) => $a
                            ->where('class_id', $selectedClassId)
                            ->where('academic_year_id', $yearId)
                        );
                    } else {
                        $q->where(fn($a) => $a->where('class_id', $selectedClassId));
                    }
                    $q->orWhereHas('enrolments', fn($e) => $e
                        ->where('class_id', $selectedClassId)
                        ->where('academic_year_id', $yearId)
                    );
                    $q->orWhereHas('grades', fn($g) => $g
                        ->where('class_id', $selectedClassId)
                        ->where('academic_year_id', $yearId)
                    );
                });

            $students   = $studentQuery->get();
            $studentIds = $students->pluck('id')->all();

            foreach ($students as $stu) {
                ReportCard::firstOrCreate(
                    ['student_id' => $stu->id, 'term_id' => $selectedTermId, 'academic_year_id' => $yearId],
                    ['school_id'  => $stu->school_id, 'class_id' => $selectedClassId]
                );
            }

            $reportCards = ReportCard::where('class_id', $selectedClassId)
                ->where('term_id', $selectedTermId)
                ->where('academic_year_id', $yearId)
                ->whereIn('student_id', $studentIds)
                ->with(['student', 'publishedBy'])
                ->when($search, fn($q) => $q->whereHas('student', fn($sq) =>
                    $sq->where('full_name', 'like', "%{$search}%")
                       ->orWhere('index_number', 'like', "%{$search}%")
                ))
                ->get()
                ->sortBy(fn($rc) => $rc->student?->full_name)
                ->values();

            $stats = [
                'total'     => $reportCards->count(),
                'generated' => $reportCards->whereNotNull('file_path')->count(),
                'published' => $reportCards->whereNotNull('published_at')->count(),
                'pending'   => $reportCards->whereNull('file_path')->count(),
            ];
        }

        // Remark templates from DB, falling back to config defaults if none set
        $dbCtTemplates = RemarkTemplate::forType('class_teacher')->pluck('body')->toArray();
        $dbHmTemplates = RemarkTemplate::forType('headmaster')->pluck('body')->toArray();

        // Use DB templates if any exist, otherwise use the hardcoded config defaults
        $ctTemplates = !empty($dbCtTemplates) ? $dbCtTemplates : [
            'A hardworking and dedicated student who consistently gives their best.',
            'A well-behaved and enthusiastic learner who participates actively in class.',
            'Shows great potential and has made commendable progress this term.',
            'A brilliant student who excels academically and demonstrates strong leadership.',
            'An enthusiastic learner who brings positive energy to the classroom.',
            'Shows improvement but must work harder and be more consistent.',
            'Needs to improve focus and dedication to achieve better academic results.',
            'Must spend more time on studies and seek help where necessary.',
        ];
        $hmTemplates = !empty($dbHmTemplates) ? $dbHmTemplates : [
            'An outstanding performance. The school is proud of your achievements.',
            'Keep up the excellent work and continue striving for greatness.',
            'A commendable effort this term. Maintain this standard going forward.',
            'You have demonstrated remarkable growth. We are pleased with your progress.',
            'Your dedication is noted. Continue to put in your best effort each day.',
            'There is room for improvement. Please be more focused and committed.',
            'We expect better results next term. Put in more effort and seek guidance.',
            'You must be more disciplined and consistent in your academic work.',
        ];

        return view('admin.reports.index', compact(
            'classes', 'terms', 'years', 'activeYear', 'activeTerm',
            'bands', 'classesByBand',
            'reportCards', 'stats',
            'selectedTermId', 'selectedClassId', 'selectedYearId',
            'ctTemplates', 'hmTemplates', 'search'
        ));
    }

    public function updateRemarks(Request $request, ReportCard $reportCard)
    {
        $this->authorize('generate_reports');
        $data = $request->validate([
            'class_teacher_remark' => 'nullable|string|max:500',
            'headmaster_remark'    => 'nullable|string|max:500',
        ]);
        $reportCard->update($data);
        return back()->with('success', 'Remarks saved.');
    }

    /** Suggested remarks for one card (JSON) — the teacher edits before saving. */
    public function suggestRemarks(ReportCard $reportCard, RemarkSuggestionService $suggest)
    {
        $this->authorize('generate_reports');
        $student = $reportCard->student;
        abort_unless($student, 404);

        return response()->json($suggest->suggest($student, (int) $reportCard->term_id, (int) $reportCard->academic_year_id));
    }

    /** Fill EMPTY remarks in a class with suggestions (never overwrites typed remarks). */
    public function bulkSuggestRemarks(Request $request, RemarkSuggestionService $suggest)
    {
        $this->authorize('generate_reports');
        $request->validate([
            'class_id'         => 'required|exists:classes,id',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'fill'             => 'required|in:class_teacher,headmaster,both',
        ]);

        $cards = ReportCard::with('student.school')
            ->where('class_id', $request->class_id)
            ->where('term_id', $request->term_id)
            ->where('academic_year_id', $request->academic_year_id)
            ->where(function ($q) use ($request) {
                if ($request->fill !== 'headmaster') $q->orWhereNull('class_teacher_remark')->orWhere('class_teacher_remark', '');
                if ($request->fill !== 'class_teacher') $q->orWhereNull('headmaster_remark')->orWhere('headmaster_remark', '');
            })
            ->get();

        $filled = 0;
        foreach ($cards as $card) {
            if (!$card->student) continue;
            $s = $suggest->suggest($card->student, (int) $card->term_id, (int) $card->academic_year_id);
            $data = [];
            if ($request->fill !== 'headmaster' && blank($card->class_teacher_remark) && $s['class_teacher_remark'] !== '') {
                $data['class_teacher_remark'] = $s['class_teacher_remark'];
            }
            if ($request->fill !== 'class_teacher' && blank($card->headmaster_remark) && $s['headmaster_remark'] !== '') {
                $data['headmaster_remark'] = $s['headmaster_remark'];
            }
            if ($data) { $card->update($data); $filled++; }
        }

        return back()->with('success', $filled
            ? "Suggested remarks added to {$filled} report card(s). Read them through and edit any that don't fit."
            : 'No empty remarks to fill (or no scores entered yet).');
    }

    public function generate(Request $request, Student $student)
    {
        $this->authorize('generate_reports');
        $request->validate([
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        $this->service->generateSingle($student, $request->term_id, $request->academic_year_id);
        return back()->with('success', "Report card generated for {$student->full_name}.");
    }

    public function generateBulk(Request $request)
    {
        $this->authorize('generate_reports');
        $request->validate([
            'class_id'         => 'required|exists:classes,id',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        $this->service->generateBulkForClass(
            $request->class_id,
            $request->term_id,
            $request->academic_year_id
        );

        return back()->with('success', 'Bulk report card generation queued. Refresh in a few minutes.');
    }

    public function publish(Request $request)
    {
        $this->authorize('publish_report_cards');
        $request->validate([
            'class_id'         => 'required|exists:classes,id',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        $studentIds = Student::where('class_id', $request->class_id)
            ->where('is_active', true)->pluck('id')->toArray();

        $count = $this->service->publish($studentIds, $request->term_id, $request->academic_year_id);
        return back()->with('success', "{$count} report card(s) published to student portal.");
    }

    public function download(ReportCard $reportCard)
    {
        $this->authorize('generate_reports');
        $reportCard->load('student');

        $name = "{$reportCard->student->index_number}_report_card.pdf";

        // Serve stored file if it exists
        if ($reportCard->file_path && Storage::exists($reportCard->file_path)) {
            return Storage::download($reportCard->file_path, $name);
        }

        // No stored file — render on-demand and stream directly (no disk write)
        $pdfBytes = $this->service->renderOnDemand($reportCard);
        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$name}\"",
            'Cache-Control'       => 'private, no-store',
        ]);
    }

    public function preview(ReportCard $reportCard)
    {
        $this->authorize('generate_reports');
        $reportCard->load('student');

        $name         = "{$reportCard->student->index_number}_report_card.pdf";
        $safeFilename = rawurlencode($name);
        $headers      = [
            'Content-Type'           => 'application/pdf',
            'Content-Disposition'    => "inline; filename=\"{$name}\"; filename*=UTF-8''{$safeFilename}",
            'Cache-Control'          => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // Serve stored file if it exists
        if ($reportCard->file_path && Storage::exists($reportCard->file_path)) {
            return response()->stream(function () use ($reportCard) {
                $stream = Storage::readStream($reportCard->file_path);
                fpassthru($stream);
                if (is_resource($stream)) fclose($stream);
            }, 200, $headers);
        }

        // No stored file — render on-demand, stream inline (no disk write)
        $pdfBytes = $this->service->renderOnDemand($reportCard);
        return response($pdfBytes, 200, $headers);
    }

    public function publishSelected(Request $request)
    {
        $this->authorize('publish_report_cards');
        $request->validate(['report_card_ids' => 'required|array', 'report_card_ids.*' => 'exists:report_cards,id']);
        $count = ReportCard::whereIn('id', $request->report_card_ids)
            ->update(['published_at' => now(), 'published_by' => auth()->user()?->id]);
        return back()->with('success', "{$count} report card(s) published to students.");
    }

    public function unpublishSelected(Request $request)
    {
        $this->authorize('publish_report_cards');
        $request->validate(['report_card_ids' => 'required|array', 'report_card_ids.*' => 'exists:report_cards,id']);

        $cards = ReportCard::whereIn('id', $request->report_card_ids)->get();
        foreach ($cards as $card) {
            $this->service->deleteStoredFile($card);
        }

        ReportCard::whereIn('id', $request->report_card_ids)
            ->update(['published_at' => null, 'published_by' => null, 'file_path' => null, 'generated_at' => null]);

        return back()->with('success', "{$cards->count()} report card(s) hidden and PDF files removed.");
    }

    public function bulkRemarks(Request $request)
    {
        $this->authorize('generate_reports');
        $request->validate([
            'class_id'             => 'required|exists:classes,id',
            'term_id'              => 'required|exists:terms,id',
            'academic_year_id'     => 'required|exists:academic_years,id',
            'class_teacher_remark' => 'nullable|string|max:500',
            'headmaster_remark'    => 'nullable|string|max:500',
            'apply_mode'           => 'required|in:empty_only,all',
        ]);

        $studentIds = Student::where('class_id', $request->class_id)->where('is_active', true)->pluck('id');
        $base = ReportCard::whereIn('student_id', $studentIds)
            ->where('term_id', $request->term_id)
            ->where('academic_year_id', $request->academic_year_id);

        $updated = 0;
        if ($request->apply_mode === 'empty_only') {
            if ($request->class_teacher_remark) {
                $updated += (clone $base)->whereNull('class_teacher_remark')
                    ->update(['class_teacher_remark' => $request->class_teacher_remark]);
            }
            if ($request->headmaster_remark) {
                $updated += (clone $base)->whereNull('headmaster_remark')
                    ->update(['headmaster_remark' => $request->headmaster_remark]);
            }
        } else {
            $data = array_filter([
                'class_teacher_remark' => $request->class_teacher_remark,
                'headmaster_remark'    => $request->headmaster_remark,
            ]);
            if ($data) $updated = $base->update($data);
        }

        return back()->with('success', "Default remarks applied to {$updated} record(s).");
    }

    public function bulkDownload(Request $request)
    {
        $this->authorize('generate_reports');
        $cacheKey = "bulk_reports_{$request->class_id}_{$request->term_id}_" . auth()->user()?->id;
        $result   = Cache::get($cacheKey);

        if (!$result || !$result['done'] || !file_exists($result['zip'])) {
            return back()->withErrors(['error' => 'Bulk download not ready yet. Please wait and try again.']);
        }

        return response()->download($result['zip'], 'report_cards_bulk.zip')
            ->deleteFileAfterSend(false);
    }
}
