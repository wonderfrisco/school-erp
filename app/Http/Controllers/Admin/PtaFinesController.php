<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\PtaAccess;
use App\Http\Controllers\Controller;
use App\Models\PtaDue;
use App\Models\PtaMeeting;
use App\Models\PtaMeetingAttendance;
use App\Services\CsvExportService;
use App\Services\PtaFineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Fines for missing or coming late to PTA meetings: charge, review and excuse, waive, cancel, report. */
class PtaFinesController extends Controller
{
    use PtaAccess;

    public function __construct(private PtaFineService $fines)
    {
        $this->requirePtaAccess();
    }

    /** Charge the meeting fines (absent / late) set under PTA → Settings as PTA dues. */
    public function charge(PtaMeeting $meeting)
    {
        $this->requireManagePta();
        $plan = $this->fines->plan($meeting);
        if (! $plan['applies']) {
            return back()->with('error', $plan['reason']);
        }
        if (! $plan['absent'] && ! $plan['late']) {
            return back()->with('error', 'There is nobody left to fine for this meeting.');
        }
        $done = Cache::lock('pta-fines-'.$meeting->id, 60)->get(fn () => $this->fines->charge($meeting));
        if (! $done) {
            return back()->with('error', 'Fines for this meeting are already being charged. Refresh in a moment.');
        }
        $parts = array_filter([
            $done['absent'] ? number_format($done['absent']).' absent' : null,
            $done['late'] ? number_format($done['late']).' late' : null,
        ]);

        return back()->with('success', 'Fined '.implode(' and ', $parts).' '.Str::plural('parent', $done['absent'] + $done['late']).', '
            .school_currency().' '.number_format($done['total'], 2).' in all. The fines are on their PTA dues and show in the parent portal.');
    }

    /** Undo a round of fines: every fine for the meeting that nobody has paid or had waived goes. */
    public function cancel(PtaMeeting $meeting)
    {
        $this->requireManagePta();
        $n = $this->fines->cancelUnpaid($meeting);

        return back()->with($n ? 'success' : 'error', $n
            ? 'Cancelled '.number_format($n).' unpaid '.Str::plural('fine', $n).'. You can charge them again after correcting the attendance.'
            : 'No unpaid fines to cancel.');
    }

    /** Parents the meeting's fines concern, for the review list. */
    public function roster(PtaMeeting $meeting): JsonResponse
    {
        return response()->json(['rows' => $this->fines->roster($meeting)]);
    }

    /** Excuse a parent (permission, illness, travel…): no fine, and an unpaid fine already charged is waived. */
    public function excuse(Request $request, PtaMeeting $meeting, PtaMeetingAttendance $attendance): JsonResponse
    {
        $this->requireManagePta();
        abort_unless($attendance->meeting_id === $meeting->id, 404);
        $data = $request->validate(['reason' => 'nullable|string|max:150']);
        $this->fines->excuse($attendance, (string) ($data['reason'] ?? ''), auth()->id());

        return response()->json(['ok' => true]);
    }

    public function unexcuse(PtaMeeting $meeting, PtaMeetingAttendance $attendance): JsonResponse
    {
        $this->requireManagePta();
        abort_unless($attendance->meeting_id === $meeting->id, 404);
        $this->fines->unexcuse($attendance);

        return response()->json(['ok' => true]);
    }

    /** Let a parent off an unpaid fine, keeping a record of it (Finance → Waive). */
    public function waive(Request $request, PtaDue $due)
    {
        $this->requireManagePta();
        if (! $due->fine) {
            return back()->with('error', 'Only meeting fines can be waived here.');
        }
        if ($due->paid_amount > 0 || $due->isWaived()) {
            return back()->with('error', 'This fine has a payment on it or was already waived.');
        }
        $due->waive(auth()->id(), $request->input('reason'));

        return back()->with('success', 'Fine waived for '.($due->member?->user?->name ?? 'the parent').'.');
    }

    /** Fines per meeting: charged, paid, waived and still owed. */
    public function report(): View
    {
        $rows = $this->fines->report(auth()->user()->school_id);

        return view('admin.pta.fines-report', ['rows' => $rows, 'types' => PtaMeeting::TYPES, 'fines' => current_school()->ptaFines()]);
    }

    public function reportExport()
    {
        $rows = $this->fines->report(auth()->user()->school_id)->map(fn ($r) => [
            \Carbon\Carbon::parse($r->meeting_date)->format('d/m/Y'), $r->title, PtaMeeting::TYPES[$r->type] ?? $r->type,
            $r->absent, $r->late, $r->charged, $r->paid, $r->waived, $r->owed,
        ]);

        return CsvExportService::download($rows, ['Date', 'Meeting', 'Type', 'Absent', 'Late', 'Charged', 'Paid', 'Waived', 'Owed'],
            'pta-meeting-fines-'.now()->format('Y-m-d').'.csv');
    }
}
