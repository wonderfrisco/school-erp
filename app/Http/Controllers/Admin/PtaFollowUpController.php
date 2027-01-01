<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\PtaAccess;
use App\Http\Controllers\Controller;
use App\Services\CsvExportService;
use App\Services\PtaFollowUpService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Parents who keep owing or keep missing meetings: the list, CSV and printed letters (no texts). */
class PtaFollowUpController extends Controller
{
    use PtaAccess;

    /** More letters than this in one go is a print job, not a page. */
    private const MAX_LETTERS = 300;

    public function __construct(private PtaFollowUpService $followUp)
    {
        $this->requirePtaAccess();
    }

    public function index(Request $request): View
    {
        $schoolId = auth()->user()->school_id;
        $f = $this->followUp->filters($request->query());
        $rows = $this->followUp->query($schoolId, $f)->paginate(30)->withQueryString();
        $rows->setCollection($this->followUp->details($schoolId, $rows->getCollection(), $f));

        return view('admin.pta.follow-ups', [
            'f' => $f, 'rows' => $rows,
            'meetings' => $this->followUp->recentMeetings($schoolId, $f['last']),
            'activeTerm' => $this->followUp->activeTermId($schoolId),
        ]);
    }

    public function export(Request $request)
    {
        $schoolId = auth()->user()->school_id;
        $f = $this->followUp->filters($request->query());
        $rows = $this->followUp->details($schoolId, $this->followUp->query($schoolId, $f)->get(), $f);
        $cur = school_currency();

        [$head, $map] = $f['list'] === 'absent'
            ? [['Parent', 'Phone', 'Children', 'Invited', 'Missed', 'Meetings missed'],
                fn ($r) => [$r->name, $r->phone, implode('; ', $r->children), $r->invited, $r->missed,
                    collect($r->meetings)->map(fn ($m) => $m->title.' ('.$m->meeting_date->format('j M Y').')')->implode('; ')]]
            : [['Parent', 'Phone', 'Children', 'Owed ('.$cur.')', 'Terms owing', 'Last payment'],
                fn ($r) => [$r->name, $r->phone, implode('; ', $r->children), round((float) $r->owed, 2), $r->terms,
                    $r->last_paid ? \Carbon\Carbon::parse($r->last_paid)->format('Y-m-d') : 'Never']];

        return CsvExportService::download($rows->map($map), $head, 'pta-follow-up-'.$f['list'].'-'.now()->format('Y-m-d').'.csv');
    }

    /** Printable letters, one per page: for the ticked parents, or everyone the filters match. */
    public function letters(Request $request): View
    {
        $data = $request->validate([
            'ids' => 'nullable|array', 'ids.*' => 'integer',
            'note' => 'nullable|string|max:1000',
            'signed' => 'nullable|string|max:80',
        ]);
        $schoolId = auth()->user()->school_id;
        $f = $this->followUp->filters($request->all());
        $rows = $this->followUp->query($schoolId, $f)
            ->when(! empty($data['ids']), fn ($q) => $q->whereIn('m.id', $data['ids']))
            ->limit(self::MAX_LETTERS)->get();

        return view('pta.follow-up-letters', [
            'f' => $f, 'school' => current_school(),
            'rows' => $this->followUp->details($schoolId, $rows, $f),
            'note' => trim((string) ($data['note'] ?? '')),
            'signed' => trim((string) ($data['signed'] ?? '')) ?: ($f['list'] === 'absent' ? 'PTA Secretary' : 'PTA Treasurer'),
            'next' => $f['list'] === 'absent' ? $this->followUp->nextMeeting($schoolId) : null,
            'meetings' => $this->followUp->recentMeetings($schoolId, $f['last']),
            'activeTerm' => $this->followUp->activeTermId($schoolId),
            'capped' => $rows->count() >= self::MAX_LETTERS,
            'back' => route('admin.pta.follow-ups', array_filter(array_diff_key($f, ['q' => 1]) + ['q' => $f['q']])),
        ]);
    }
}
