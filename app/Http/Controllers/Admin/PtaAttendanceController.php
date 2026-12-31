<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\House;
use App\Models\PtaMeeting;
use App\Models\PtaMeetingAttendance;
use App\Models\PtaMember;
use App\Models\SchoolClass;
use App\Services\PtaAttendanceService;
use App\Services\PtaMinutesWriter;
use App\Services\PtaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PTA meeting attendance: the smart list, gate check-in mode, the projector
 * screen, the self check-in poster, live stats, bulk marking with undo,
 * reminders, the absentee follow-up, exports and AI help with the minutes.
 */
class PtaAttendanceController extends Controller
{
    public function __construct(private PtaAttendanceService $attendance)
    {
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()->canAny(['manage_pta', 'view_pta']), 403);

            return $next($request);
        });
    }

    // ── Data ────────────────────────────────────────────────────────────────

    public function data(Request $request, PtaMeeting $meeting): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $per = min(100, max(10, (int) $request->query('per', 40)));

        return response()->json($this->attendance->rows($meeting, $this->filters($request), $page, $per));
    }

    public function stats(PtaMeeting $meeting): JsonResponse
    {
        return response()->json($this->attendance->stats($meeting));
    }

    // ── Checking in ─────────────────────────────────────────────────────────

    public function checkIn(Request $request, PtaMeeting $meeting, PtaMeetingAttendance $attendance): JsonResponse
    {
        abort_unless($attendance->meeting_id === $meeting->id, 404);
        $method = in_array($request->input('method'), ['staff', 'qr'], true) ? $request->input('method') : 'staff';
        $new = $this->attendance->checkIn($attendance, $method, $request->user()->id);
        $this->markOngoing($meeting);

        return $this->rowResponse($meeting, $attendance, $new ? 'checked_in' : 'already');
    }

    /** Check in by invitation code: typed at the gate, read from a QR, or from the invite page. */
    public function checkInCode(Request $request, PtaMeeting $meeting): JsonResponse|RedirectResponse
    {
        $code = strtoupper(trim((string) $request->input('code')));
        // a scanned QR holds the whole invitation link
        if (preg_match('~/pta/i/([A-Z0-9]{6,16})~i', $code, $m)) {
            $code = strtoupper($m[1]);
        }
        $attendance = PtaMeetingAttendance::where('meeting_id', $meeting->id)->where('token', $code)->first();

        if (! $attendance) {
            return $request->expectsJson()
                ? response()->json(['status' => 'unknown', 'message' => 'No invitation with that code for this meeting.'], 404)
                : back()->with('error', 'No invitation with that code for this meeting.');
        }
        $new = $this->attendance->checkIn($attendance, 'qr', $request->user()->id);
        $this->markOngoing($meeting);

        if (! $request->expectsJson()) {
            return back()->with('success', $new ? 'Checked in.' : 'Already checked in.');
        }

        return $this->rowResponse($meeting, $attendance, $new ? 'checked_in' : 'already');
    }

    /** PTA members who aren't on this meeting's list, for a parent who turns up uninvited. */
    public function outsiders(Request $request, PtaMeeting $meeting): JsonResponse
    {
        return response()->json(['members' => $this->attendance->outsiders($meeting, (string) $request->query('q', ''))]);
    }

    /** Add an uninvited member to the list and check them in. */
    public function walkIn(Request $request, PtaMeeting $meeting): JsonResponse
    {
        abort_if(in_array($meeting->status, ['completed', 'cancelled'], true), 422, 'This meeting is '.$meeting->status.'.');
        $data = $request->validate(['member_id' => 'required|integer']);
        $member = PtaMember::where('status', 'active')->findOrFail($data['member_id']);
        $attendance = $this->attendance->walkIn($meeting, $member, $request->user()->id);
        $this->markOngoing($meeting);

        return $this->rowResponse($meeting, $attendance, 'checked_in');
    }

    public function undo(PtaMeeting $meeting, PtaMeetingAttendance $attendance): JsonResponse
    {
        abort_unless($attendance->meeting_id === $meeting->id, 404);
        $this->attendance->undo($attendance);

        return $this->rowResponse($meeting, $attendance, 'undone');
    }

    /** Several check-ins saved while the device was offline. */
    public function sync(Request $request, PtaMeeting $meeting): JsonResponse
    {
        $data = $request->validate(['ids' => 'required|array|max:500', 'ids.*' => 'integer']);
        $done = 0;
        foreach (PtaMeetingAttendance::where('meeting_id', $meeting->id)->whereIn('id', $data['ids'])->get() as $a) {
            $done += (int) $this->attendance->checkIn($a, 'staff', $request->user()->id);
        }
        $this->markOngoing($meeting);

        return response()->json(['synced' => $done, 'stats' => $this->attendance->stats($meeting, full: false)]);
    }

    /** Mark everyone the current filter shows, across every page. */
    public function bulk(Request $request, PtaMeeting $meeting): JsonResponse
    {
        $present = $request->boolean('present');
        $ids = $this->attendance->bulk($meeting, $this->filters($request), $present, $request->user()->id);
        Cache::put($this->undoKey($meeting), ['ids' => $ids, 'present' => $present], now()->addHour());

        return response()->json(['changed' => count($ids), 'present' => $present, 'stats' => $this->attendance->stats($meeting)]);
    }

    public function bulkUndo(PtaMeeting $meeting): JsonResponse
    {
        $last = Cache::pull($this->undoKey($meeting));
        $n = $last ? $this->attendance->revert($meeting, $last['ids'], ! $last['present']) : 0;

        return response()->json(['reverted' => $n, 'stats' => $this->attendance->stats($meeting)]);
    }

    // ── Screens ─────────────────────────────────────────────────────────────

    public function checkinMode(PtaMeeting $meeting): View
    {
        $this->attendance->syncRoster($meeting);

        return view('admin.pta.checkin', ['meeting' => $meeting, 'stats' => $this->attendance->stats($meeting)]);
    }

    public function screen(PtaMeeting $meeting): View
    {
        return view('admin.pta.screen', ['meeting' => $meeting, 'stats' => $this->attendance->stats($meeting)]);
    }

    public function poster(PtaMeeting $meeting): View
    {
        $url = route('pta.venue', $meeting->ensureCheckinToken());

        return view('admin.pta.poster', compact('meeting', 'url'));
    }

    // ── Before and after ────────────────────────────────────────────────────

    public function settings(Request $request, PtaMeeting $meeting): RedirectResponse
    {
        $data = $request->validate([
            'auto_reminders' => 'nullable|boolean',
            'agenda' => 'nullable|string|max:5000',
            'quorum_percentage' => 'nullable|integer|min:1|max:100',
        ]);
        $meeting->update(array_filter([
            'auto_reminders' => $request->has('auto_reminders') ? $request->boolean('auto_reminders') : null,
            'agenda' => $request->has('agenda') ? array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $data['agenda'])))) : null,
            'quorum_percentage' => $data['quorum_percentage'] ?? null,
        ], fn ($v) => $v !== null));

        return back()->with('success', 'Meeting settings saved.');
    }

    public function followUp(Request $request, PtaMeeting $meeting, PtaService $pta): RedirectResponse
    {
        $data = $request->validate(['message' => 'required|string|max:600']);
        if (! Cache::add("pta-sms:followup-{$meeting->id}", 1, now()->addMinutes(5))) {
            return back()->with('error', 'This follow-up is already being sent. Please wait a few minutes.');
        }
        $queued = $pta->sendAbsenteeFollowUp($meeting, $data['message']);

        return back()->with($queued ? 'success' : 'error', $queued
            ? 'Follow-up is being sent to '.number_format($queued).' members who missed the meeting, each with their own link to the minutes.'
            : 'Nobody to send to: everyone came, or absent members have no phone number.');
    }

    public function ai(Request $request, PtaMeeting $meeting, PtaMinutesWriter $writer): JsonResponse
    {
        $data = $request->validate([
            'action' => 'required|in:minutes,summary',
            'notes' => 'nullable|string|max:10000',
            'language' => 'nullable|in:'.implode(',', array_keys(PtaMinutesWriter::LANGUAGES)),
        ]);
        $stats = $this->attendance->stats($meeting);
        try {
            $result = $data['action'] === 'minutes'
                ? $writer->draftMinutes($meeting, $stats, $data['notes'] ?? null)
                : $writer->absenteeSummary($meeting, $stats, $data['language'] ?? null);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($result);
    }

    public function insights(PtaMeeting $meeting): JsonResponse
    {
        return response()->json($this->attendance->insights($meeting));
    }

    // ── Exports ─────────────────────────────────────────────────────────────

    /** Signed-register style PDF: who came, or a blank sign-in sheet for everyone. */
    public function register(Request $request, PtaMeeting $meeting)
    {
        @set_time_limit(180);
        $everyone = $request->boolean('all');
        $items = $meeting->attendances()->with(['member:id,user_id,role', 'member.user:id,name,phone'])
            ->when(! $everyone, fn ($q) => $q->where('attended', true))
            ->get();
        $rows = collect($this->attendance->present($meeting, $items))->sortBy(fn ($r) => strtolower($r['name']))->values();
        $school = current_school();
        $stats = $this->attendance->stats($meeting);

        return Pdf::loadView('admin.pta.register-pdf', compact('meeting', 'rows', 'school', 'everyone', 'stats'))
            ->setPaper('A4', 'portrait')
            ->stream('pta-register-'.$meeting->meeting_date->format('Y-m-d').($everyone ? '-sign-in-sheet' : '').'.pdf');
    }

    public function export(PtaMeeting $meeting): StreamedResponse
    {
        $name = 'pta-attendance-'.$meeting->meeting_date->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($meeting) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel reads UTF-8 with a BOM
            fputcsv($out, ['Name', 'Phone', 'Role', 'Children', 'Classes', 'RSVP', 'Present', 'Time in', 'Late', 'How', 'Code']);
            $meeting->attendances()->with(['member:id,user_id,role', 'member.user:id,name,phone'])
                ->chunkById(500, function ($chunk) use ($meeting, $out) {
                    foreach ($this->attendance->present($meeting, $chunk) as $r) {
                        fputcsv($out, [
                            $r['name'], $r['phone'], $r['role'], collect($r['children'])->pluck('name')->implode('; '),
                            collect($r['children'])->pluck('class')->filter()->implode('; '),
                            $r['rsvp'], $r['attended'] ? 'Yes' : 'No', $r['time'], $r['late'] ? 'Yes' : '',
                            PtaMeetingAttendance::METHODS[$r['method']] ?? '', $r['code'],
                        ]);
                    }
                });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /** Filter options for the list (classes, forms, houses). */
    public static function filterOptions(): array
    {
        return [
            'classes' => SchoolClass::where('is_active', true)->orderBy('level_number')->orderBy('name')->get(['id', 'name']),
            'levels' => SchoolClass::where('is_active', true)->whereNotNull('level_number')->distinct()->orderBy('level_number')->pluck('level_number'),
            'houses' => House::orderBy('name')->get(['id', 'name']),
        ];
    }

    private function filters(Request $request): array
    {
        return [
            'q' => $request->input('q'),
            'tab' => array_key_exists((string) $request->input('tab'), PtaAttendanceService::TABS) ? $request->input('tab') : 'all',
            'rsvp' => $request->input('rsvp'),
            'class_id' => $request->integer('class_id') ?: null,
            'level' => $request->integer('level') ?: null,
            'house_id' => $request->integer('house_id') ?: null,
            'owing' => $request->boolean('owing'),
            'first_time' => $request->boolean('first_time'),
        ];
    }

    private function rowResponse(PtaMeeting $meeting, PtaMeetingAttendance $attendance, string $status): JsonResponse
    {
        $attendance->refresh()->load(['member:id,user_id,role', 'member.user:id,name,phone']);

        return response()->json([
            'status' => $status,
            'row' => $this->attendance->present($meeting, collect([$attendance]))[0],
            'stats' => $this->attendance->stats($meeting, full: false),
        ]);
    }

    /** The first check-in on the day starts the meeting. */
    private function markOngoing(PtaMeeting $meeting): void
    {
        if ($meeting->status === 'scheduled' && $meeting->meeting_date->isToday()) {
            $meeting->update(['status' => 'ongoing']);
        }
    }

    private function undoKey(PtaMeeting $meeting): string
    {
        return 'pta-bulk-undo:'.$meeting->id.':'.auth()->id();
    }
}
