<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\PtaMeeting;
use App\Models\PtaMeetingAttendance;
use App\Models\School;
use App\Services\LoginCodeService;
use App\Services\PtaAttendanceService;
use App\Services\PtaFineService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Public PTA meeting pages, reached from links in SMS and the venue poster.
 *
 * - /pta/i/{token}: a parent's personal invitation. RSVP in one tap, the
 *   entry pass (QR + code) to show at the gate, the agenda and last
 *   meeting's minutes; after the meeting, its minutes and resolutions.
 *   Staff signed in with PTA access see "Check in this parent" instead,
 *   so scanning the QR with any phone camera checks the parent in.
 * - /pta/here/{checkin_token}: the poster at the venue. The parent confirms
 *   their phone with a one-time SMS code and checks themselves in.
 *
 * The token is the only key, so each page shows one parent's own meeting and
 * nothing else; tokens are random and unguessable.
 */
class PtaInviteController extends Controller
{
    private const VENUE_SESSION = 'pta_venue';
    private const PURPOSE = 'pta_checkin';

    public function __construct(private PtaAttendanceService $attendance) {}

    public function show(Request $request, string $token): View
    {
        $a = $this->find($token);
        $meeting = $a->meeting;
        $school = School::find($meeting->school_id);
        $row = $this->attendance->present($meeting, collect([$a->load(['member:id,user_id,role', 'member.user:id,name,phone'])]))[0];
        $previous = PtaMeeting::withoutGlobalScopes()->where('school_id', $meeting->school_id)->where('status', 'completed')
            ->where('meeting_date', '<', $meeting->meeting_date)->whereNotNull('minutes')->orderByDesc('meeting_date')->first();
        $qr = QrCode::format('svg')->size(220)->margin(1)->errorCorrection('M')->generate(route('pta.invite', $a->token));

        $staff = $request->user();
        $staffCanCheckIn = $staff && $staff->school_id === $meeting->school_id && $staff->canAny(['manage_pta', 'view_pta']);
        $atVenue = in_array($meeting->id, (array) $request->session()->get(self::VENUE_SESSION, []), true);
        $meeting->load('resolutions');

        $opts = $school->ptaOptions();
        $fineNotice = app(PtaFineService::class)->notice($meeting, $school);

        return view('pta.invite', compact('a', 'meeting', 'school', 'row', 'previous', 'qr', 'staffCanCheckIn', 'atVenue', 'opts', 'fineNotice'));
    }

    public function rsvp(Request $request, string $token): RedirectResponse
    {
        $a = $this->find($token);
        $school = School::find($a->meeting->school_id);
        $data = $request->validate(['response' => 'required|in:yes,no'.($school->ptaOption('allow_maybe') ? ',maybe' : '')]);
        abort_if(in_array($a->meeting->status, ['completed', 'cancelled'], true) || $a->meeting->meeting_date->isPast() && ! $a->meeting->meeting_date->isToday(), 410);
        $a->update(['rsvp_status' => $data['response'], 'rsvp_responded_at' => now()]);

        return back()->with('success', match ($data['response']) {
            'yes' => 'Thank you. We look forward to seeing you.'.($school->ptaOption('show_pass') ? ' Show the entry pass below at the gate.' : ''),
            'no' => 'Thank you for letting us know. We’ll send you the minutes after the meeting.',
            default => 'Thank you. We hope you can make it.',
        });
    }

    /** "I'm here": from the invitation, after scanning the venue poster on the same phone. */
    public function here(Request $request, string $token): RedirectResponse
    {
        $a = $this->find($token);
        if (! in_array($a->meeting->id, (array) $request->session()->get(self::VENUE_SESSION, []), true)) {
            return back()->with('error', 'Scan the check-in poster at the venue first, then tap “I’m here”.');
        }
        if (! $a->meeting->checkInOpen()) {
            return back()->with('error', 'Check-in is not open for this meeting right now.');
        }
        $this->attendance->checkIn($a, 'self');

        return back()->with('success', 'You’re checked in. Welcome!');
    }

    // ── The venue poster ────────────────────────────────────────────────────

    public function venue(Request $request, string $checkinToken): View
    {
        $meeting = $this->meetingFor($checkinToken);
        $venues = (array) $request->session()->get(self::VENUE_SESSION, []);
        $request->session()->put(self::VENUE_SESSION, array_values(array_unique([...$venues, $meeting->id])));

        return view('pta.venue', ['meeting' => $meeting, 'school' => School::find($meeting->school_id),
            'step' => $request->session()->get("pta_venue_step.{$meeting->id}") ? 'code' : 'phone']);
    }

    public function venueSend(Request $request, string $checkinToken, LoginCodeService $codes): RedirectResponse
    {
        $meeting = $this->meetingFor($checkinToken);
        if (! $meeting->checkInOpen()) {
            return back()->with('error', 'Check-in for this meeting is not open right now.');
        }
        $data = $request->validate(['phone' => 'required|string|max:30']);
        $phone = PhoneNumber::normalizeGhana($data['phone']);
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => 'Enter the Ghana phone number the school has for you, for example 024 123 4567.']);
        }

        // Same reply whether or not the number is known, so the poster can't be used to look people up.
        [$match, $who] = $this->attendanceFor($meeting, $phone);
        $request->session()->put("pta_venue_step.{$meeting->id}", ['phone' => $phone, 'attendance' => $match?->id, 'who' => $who]);
        if ($id = $request->session()->get("pta_venue_step.{$meeting->id}.attendance")) {
            $school = School::find($meeting->school_id);
            $status = $codes->issue("pta-checkin:$id", self::PURPOSE, $phone, $school,
                "{code} is your check-in code for the {$school->name} PTA meeting. It expires in ".LoginCodeService::TTL_MINUTES.' minutes.');
            if ($status === LoginCodeService::COOLDOWN || $status === LoginCodeService::LIMITED) {
                return back()->with('error', 'A code was sent a moment ago. Please wait a minute and try again.');
            }
        }

        return back()->with('success', 'If this number is on the PTA list, a 6-digit code is on its way by SMS.');
    }

    public function venueVerify(Request $request, string $checkinToken, LoginCodeService $codes): RedirectResponse
    {
        $meeting = $this->meetingFor($checkinToken);
        $request->validate(['code' => 'required|string|max:10']);
        $step = $request->session()->get("pta_venue_step.{$meeting->id}");
        $a = $step && $step['attendance'] ? PtaMeetingAttendance::where('meeting_id', $meeting->id)->find($step['attendance']) : null;

        if (! $a || ! $codes->verify("pta-checkin:{$a->id}", self::PURPOSE, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Check the SMS or start again.']);
        }
        $request->session()->forget("pta_venue_step.{$meeting->id}");
        $this->attendance->checkIn($a, 'self', null, $step['who'] ?? null);

        return redirect()->route('pta.invite', $a->token)->with('success', 'You’re checked in'.(($step['who'] ?? null) ? ' for your family' : '').'. Welcome!');
    }

    public function venueRestart(Request $request, string $checkinToken): RedirectResponse
    {
        $meeting = $this->meetingFor($checkinToken);
        $request->session()->forget("pta_venue_step.{$meeting->id}");

        return back();
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function find(string $token): PtaMeetingAttendance
    {
        $a = PtaMeetingAttendance::where('token', strtoupper($token))->with('meeting')->first();
        abort_unless($a && $a->meeting, 404);
        $a->setRelation('meeting', PtaMeeting::withoutGlobalScopes()->find($a->meeting_id));

        return $a;
    }

    private function meetingFor(string $checkinToken): PtaMeeting
    {
        return PtaMeeting::withoutGlobalScopes()->where('checkin_token', $checkinToken)->firstOrFail();
    }

    /** The one member on this meeting's list with this number on record (typed loosely or not). */
    /**
     * The family's place on the meeting's list for a phone number: the PTA
     * member's own, or another guardian of the same children (e.g. the mother
     * when the father is the member), so whoever comes checks the family in.
     *
     * @return array{0: ?PtaMeetingAttendance, 1: ?string} the row, and the other guardian's name
     */
    private function attendanceFor(PtaMeeting $meeting, string $phone): array
    {
        $hint = '%'.substr($phone, -3).'%';
        $matches = PtaMeetingAttendance::where('pta_meeting_attendance.meeting_id', $meeting->id)
            ->join('pta_members', 'pta_members.id', '=', 'pta_meeting_attendance.member_id')
            ->join('users', 'users.id', '=', 'pta_members.user_id')
            ->where('users.phone', 'like', $hint)
            ->limit(300)->get(['pta_meeting_attendance.*', 'users.phone as user_phone'])
            ->filter(fn ($a) => in_array($phone, PhoneNumber::ghanaAll($a->user_phone), true));
        if ($matches->count() === 1) {
            return [$matches->first(), null];
        }
        if ($matches->isNotEmpty()) {
            return [null, null];   // a shared number: staff at the gate sort it out
        }

        $guardians = Guardian::withoutGlobalScopes()->where('school_id', $meeting->school_id)->where('phone_number', 'like', $hint)
            ->limit(300)->get(['student_id', 'name', 'phone_number'])
            ->filter(fn ($g) => in_array($phone, PhoneNumber::ghanaAll($g->phone_number), true));
        if ($guardians->isEmpty()) {
            return [null, null];
        }
        $family = Guardian::withoutGlobalScopes()->whereIn('student_id', $guardians->pluck('student_id'))
            ->where('priority', 'primary')->whereNotNull('user_id')->pluck('user_id')->unique();
        $rows = PtaMeetingAttendance::where('meeting_id', $meeting->id)
            ->whereHas('member', fn ($m) => $m->withoutGlobalScopes()->whereIn('user_id', $family))->get();

        return $rows->count() === 1 ? [$rows->first(), $guardians->first()->name] : [null, null];
    }
}
