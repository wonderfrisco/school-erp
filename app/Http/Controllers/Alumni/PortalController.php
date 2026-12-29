<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniEducation;
use App\Models\AlumniOfficer;
use App\Models\AlumniYearGroup;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\GhanaRegion;
use App\Models\School;
use App\Services\AlumniCampaignService;
use App\Services\AlumniService;
use App\Services\LoginCodeService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PortalController extends Controller
{
    private const PHONE_SESSION = 'alumni_phone_change';
    private const PHONE_PURPOSE = 'alumni_phone_change';

    public function __construct(private LoginCodeService $codes, private AlumniService $service) {}

    // ── Home ─────────────────────────────────────────────────────

    public function dashboard(Request $request, School $school): View
    {
        $alumni = $this->alumni($request);

        $events = Event::whereIn('audience', ['all', 'alumni'])
            ->whereDate('event_date', '>=', today())
            ->orderBy('event_date')
            ->limit(5)
            ->get();

        $announcements = Announcement::whereIn('audience', ['all', 'alumni'])
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('published_at')
            ->limit(5)
            ->get();

        $dues     = app(\App\Services\AlumniDuesService::class)->duesFor($alumni);
        $owing    = $dues->filter(fn ($d) => $d->balance > 0);
        $voterId  = $alumni->user_id;
        $openVotes = \App\Models\Vote::where('eligible_voters', 'alumni')->where('is_open', true)->get(['id', 'name', 'scheduled_end_at']);
        $votedIds = $voterId && $openVotes->isNotEmpty()
            ? \App\Models\VoteResult::where('voter_id', $voterId)->join('vote_positions', 'vote_positions.id', '=', 'vote_results.vote_position_id')
                ->whereIn('vote_positions.vote_id', $openVotes->pluck('id'))->distinct()->pluck('vote_positions.vote_id')->all()
            : [];
        $mentor   = $alumni->mentor;
        $project  = app(\App\Services\AlumniDonationService::class)->withRaised(\App\Models\AlumniProject::published()->where('status', 'active'))
            ->latest()->get()->first(fn ($p) => $p->acceptsDonations());

        $missing = collect($this->checklist($alumni))->reject()->keys();

        return view('alumni.dashboard', [
            'school'        => $school,
            'alumni'        => $alumni,
            'events'        => $events,
            'announcements' => $announcements,
            'completeness'  => $this->service->completeness($alumni),
            'missing'       => $missing,
            'owing'         => $owing,
            'owed'          => (float) $owing->sum('balance'),
            'toVote'        => $openVotes->reject(fn ($v) => in_array($v->id, $votedIds, true))->values(),
            'mentorWaiting' => $mentor && $mentor->status === 'approved' ? $mentor->requests()->where('status', 'pending')->count() : 0,
            'project'       => $project,
            'opportunities' => \App\Models\AlumniOpportunity::live()->forAlumni()->orderByRaw('deadline IS NULL')->orderBy('deadline')->latest()->limit(3)->get(),
            'classmates'    => Alumni::where('status', Alumni::STATUS_ACTIVE)->where('graduation_year', $alumni->graduation_year)->where('id', '!=', $alumni->id)->count(),
            'classOnPortal' => Alumni::where('status', Alumni::STATUS_ACTIVE)->where('graduation_year', $alumni->graduation_year)->where('id', '!=', $alumni->id)->whereNotNull('last_login_at')->count(),
            'group'         => AlumniYearGroup::forYear((string) $alumni->graduation_year),
        ]);
    }

    // ── My year group ────────────────────────────────────────────

    public function yearGroup(Request $request, School $school): View
    {
        $alumni = $this->alumni($request);
        $year   = (string) $alumni->graduation_year;

        return view('alumni.year-group', [
            'school'      => $school,
            'alumni'      => $alumni,
            'group'       => AlumniYearGroup::forYear($year),
            'leaders'     => AlumniOfficer::current()->forYear($year)->ordered()->with('alumni')->get(),
            'officers'    => AlumniOfficer::current()->associationWide()->ordered()->with('alumni')->get(),
            'memberCount' => Alumni::where('status', Alumni::STATUS_ACTIVE)->where('graduation_year', $year)->count(),
            'classmates'  => $this->service->listedQuery(['year' => $year])->where('id', '!=', $alumni->id)->limit(60)->get(),
            'association' => $school->getSetting('alumni_association_name', '') ?: 'Old Students Association',
        ]);
    }

    // ── Directory (only alumni who chose to be listed) ───────────

    public function directory(Request $request, School $school): View
    {
        $filters = $request->only(['search', 'year', 'industry', 'region_id']);

        return view('alumni.directory', [
            'school'     => $school,
            'alumni'     => $this->alumni($request),
            'people'     => $this->service->listedQuery($filters)->paginate(24)->withQueryString(),
            'filters'    => $filters,
            'years'      => Alumni::where('status', Alumni::STATUS_ACTIVE)->where('directory_visible', true)
                                ->distinct()->orderByDesc('graduation_year')->pluck('graduation_year'),
            'industries' => config('school-erp.alumni.industries'),
            'regions'    => GhanaRegion::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Photo of yourself, or of a listed alumnus who chose to show it. */
    public function photo(Request $request, School $school, Alumni $person)
    {
        $me = $this->alumni($request);
        $allowed = $person->id === $me->id || ($person->isListed() && $person->shows('show_photo'));

        abort_unless($allowed && $person->profile_photo && Storage::disk('private')->exists($person->profile_photo), 404);

        return Storage::disk('private')->response($person->profile_photo, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    // ── Profile ──────────────────────────────────────────────────

    public function profile(Request $request, School $school): View
    {
        $alumni = $this->alumni($request)->load(['education', 'house:id,name', 'region:id,name']);

        return view('alumni.profile', [
            'school'       => $school,
            'alumni'       => $alumni,
            'pendingPhone' => $request->session()->get(self::PHONE_SESSION.'.phone'),
            'industries'   => config('school-erp.alumni.industries'),
            'levels'       => config('school-erp.alumni.education_levels'),
            'regions'      => GhanaRegion::orderBy('name')->get(['id', 'name']),
            'smsOptedOut'  => app(AlumniCampaignService::class)->isOptedOut($alumni),
            'completeness' => $this->service->completeness($alumni),
            'checklist'    => $this->checklist($alumni),
        ]);
    }

    /** Opt in or out of association bulk SMS. Login codes are always sent. */
    public function updateSmsPreference(Request $request, School $school): RedirectResponse
    {
        $alumni    = $this->alumni($request);
        $campaigns = app(AlumniCampaignService::class);

        if (! $alumni->phone_number) {
            return back()->withErrors(['sms' => 'Add a phone number first.']);
        }

        if ($request->boolean('receive_sms')) {
            $campaigns->optIn($alumni->phone_number);
        } else {
            $campaigns->optOut($alumni->school_id, $alumni->phone_number, 'portal', $alumni);
        }

        return back()->with('success', $request->boolean('receive_sms') ? 'You will receive SMS from the association.' : 'You will no longer get SMS updates from the association.');
    }

    public function updateProfile(Request $request, School $school): RedirectResponse
    {
        $data = $request->validate([
            'email'              => 'nullable|email|max:255',
            'job_title'          => 'nullable|string|max:255',
            'employer'           => 'nullable|string|max:255',
            'industry'           => ['nullable', Rule::in(config('school-erp.alumni.industries'))],
            'current_location'   => 'nullable|string|max:255',
            'country'            => 'nullable|string|max:80',
            'region_id'          => 'nullable|integer|exists:ghana_regions,id',
            'linkedin_url'       => ['nullable', 'url', 'max:255', 'regex:#^https?://([a-z]+\.)?linkedin\.com/#i'],
            'bio'                => 'nullable|string|max:500',
        ], [
            'linkedin_url.regex' => 'Enter your LinkedIn profile link, e.g. https://www.linkedin.com/in/your-name',
        ]);

        // A Ghana region only makes sense for people living in Ghana.
        if (filled($data['country'] ?? null) && strcasecmp($data['country'], 'Ghana') !== 0) {
            $data['region_id'] = null;
        }
        // Keep the older free-text field in step for admin lists and exports.
        $data['current_occupation'] = $data['job_title'] ?? null;

        $this->alumni($request)->update($data);

        return back()->with('success', 'Your profile has been updated.');
    }

    public function updatePhoto(Request $request, School $school): RedirectResponse
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:'.config('school-erp.alumni.photo_max_kb', 2048),
        ]);

        $this->service->storePhoto($this->alumni($request), $request->file('photo'));

        return back()->with('success', 'Your photo has been updated.');
    }

    public function removePhoto(Request $request, School $school): RedirectResponse
    {
        $this->service->removePhoto($this->alumni($request));

        return back()->with('success', 'Your photo has been removed.');
    }

    public function updatePrivacy(Request $request, School $school): RedirectResponse
    {
        $keys = array_keys(config('school-erp.alumni.privacy_defaults'));

        $this->alumni($request)->update([
            'directory_visible' => $request->boolean('directory_visible'),
            'privacy'           => collect($keys)->mapWithKeys(fn ($k) => [$k => $request->boolean($k)])->all(),
        ]);

        return back()->with('success', 'Your privacy settings have been saved.');
    }

    // ── Education ────────────────────────────────────────────────

    public function storeEducation(Request $request, School $school): RedirectResponse
    {
        $alumni = $this->alumni($request);
        $max = (int) config('school-erp.alumni.max_education_entries', 10);

        if ($alumni->education()->count() >= $max) {
            return back()->withErrors(['institution' => "You can add up to {$max} qualifications."]);
        }

        $year = 'nullable|integer|min:1950|max:'.(now()->year + 8);
        $data = $request->validate([
            'institution' => 'required|string|max:255',
            'course'      => 'nullable|string|max:255',
            'level'       => ['required', Rule::in(array_keys(config('school-erp.alumni.education_levels')))],
            'start_year'  => $year,
            'end_year'    => $year.'|gte:start_year',
        ], [
            'end_year.gte' => 'The end year cannot be before the start year.',
        ]);

        $alumni->education()->create($data + ['school_id' => $alumni->school_id]);

        return back()->with('success', 'Qualification added.');
    }

    public function destroyEducation(Request $request, School $school, AlumniEducation $education): RedirectResponse
    {
        abort_unless($education->alumni_id === $this->alumni($request)->id, 404);
        $education->delete();

        return back()->with('success', 'Qualification removed.');
    }

    // ── Remove my data ───────────────────────────────────────────

    public function requestRemoval(Request $request, School $school): RedirectResponse
    {
        $this->alumni($request)->update(['removal_requested_at' => now(), 'directory_visible' => false]);

        return back()->with('success', 'Your request has been sent to the school. You have also been hidden from the alumni directory.');
    }

    public function cancelRemoval(Request $request, School $school): RedirectResponse
    {
        $this->alumni($request)->update(['removal_requested_at' => null]);

        return back()->with('success', 'Your removal request has been cancelled.');
    }

    // ── Phone change (a code to the NEW number) ──────────────────

    public function requestPhoneChange(Request $request, School $school): RedirectResponse
    {
        $request->validate(['phone_number' => 'required|string|max:20']);

        $phone = PhoneNumber::normalizeGhana($request->input('phone_number'));
        if (! $phone) {
            return back()->withErrors(['phone_number' => 'Enter a valid Ghana mobile number, e.g. 0244123456.']);
        }

        $alumni = $this->alumni($request);
        if ($phone === $alumni->smsPhone()) {
            return back()->withErrors(['phone_number' => 'That is already your phone number.']);
        }

        $status = $this->codes->issue(
            $this->phoneIdentifier($alumni), self::PHONE_PURPOSE, $phone, $school,
            "{code} is your {$school->name} alumni code to confirm this phone number. It expires in ".LoginCodeService::TTL_MINUTES.' minutes.'
        );

        if ($status !== LoginCodeService::SENT) {
            $message = match ($status) {
                LoginCodeService::COOLDOWN => 'Please wait a minute before requesting another code.',
                LoginCodeService::LIMITED  => 'Too many codes requested. Please try again in an hour.',
                default                    => 'We could not send the SMS right now. Please try again shortly.',
            };

            return back()->withErrors(['phone_number' => $message]);
        }

        $request->session()->put(self::PHONE_SESSION, ['phone' => $phone]);

        return back()->with('success', 'We have sent a code to '.$phone.'. Enter it below to confirm the change.');
    }

    public function confirmPhoneChange(Request $request, School $school): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:10']);

        $alumni = $this->alumni($request);
        $phone  = $request->session()->get(self::PHONE_SESSION.'.phone');

        if (! $phone || ! $this->codes->verify($this->phoneIdentifier($alumni), self::PHONE_PURPOSE, $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is wrong or has expired.']);
        }

        $alumni->forceFill(['phone_number' => $phone, 'contact_verified_at' => now()])->save();
        $request->session()->forget(self::PHONE_SESSION);

        return back()->with('success', 'Your phone number has been updated.');
    }

    public function cancelPhoneChange(Request $request, School $school): RedirectResponse
    {
        $request->session()->forget(self::PHONE_SESSION);

        return back();
    }

    /** Profile items and whether each is done, in the same order as the completeness score. */
    private function checklist(Alumni $alumni): array
    {
        return [
            'confirm your phone'       => $alumni->isContactVerified(),
            'add an email'             => filled($alumni->email),
            'add a photo'              => filled($alumni->profile_photo),
            'add your job'             => filled($alumni->job_title ?: $alumni->current_occupation),
            'choose your industry'     => filled($alumni->industry),
            'say where you live'       => filled($alumni->current_location) || filled($alumni->region_id) || filled($alumni->country),
            'add your education'       => $alumni->education()->exists(),
        ];
    }

    private function alumni(Request $request): Alumni
    {
        return $request->attributes->get('alumni');
    }

    private function phoneIdentifier(Alumni $alumni): string
    {
        return "alumni-phone:{$alumni->school_id}:{$alumni->id}";
    }
}
