<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniOfficer;
use App\Models\Student;
use App\Support\PhoneNumber;
use Illuminate\Support\Carbon;
use App\Services\AlumniService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Self sign-ups that did not match a former student and need a person to check them. */
class SignupController extends Controller
{
    public function __construct(private AlumniService $alumni) {}

    public function index(): View
    {
        $this->authorize('approve_alumni_signups');

        $signups = Alumni::pending()->orderBy('created_at')->paginate(config('school-erp.pagination.default', 20));
        $page    = $signups->getCollection();

        $existing = Alumni::confirmed()
            ->whereIn('id', $page->pluck('signup_details.existing_alumni_id')->filter())
            ->get()
            ->keyBy('id');

        // School records with the same index number (date of birth or name may differ).
        $students = Student::withTrashed()->whereIn('index_number', $page->pluck('index_number')->filter())
            ->get(['id', 'full_name', 'index_number', 'date_of_birth', 'is_active', 'admission_year'])
            ->keyBy(fn ($st) => strtoupper((string) $st->index_number));

        $checks = $page->mapWithKeys(fn (Alumni $s) => [$s->id => $this->checks($s, $existing, $students)]);

        $years   = $page->map(fn ($s) => (string) ($s->signup_details['graduation_year'] ?? $s->graduation_year))->unique()->values();
        $leaders = AlumniOfficer::current()->whereIn('graduation_year', $years)
            ->with('alumni:id,full_name,phone_number')->ordered()->get()->groupBy('graduation_year');
        $classSize = Alumni::confirmed()->whereIn('graduation_year', $years)
            ->selectRaw('graduation_year, COUNT(*) as n')->groupBy('graduation_year')->pluck('n', 'graduation_year');

        $oldest = Alumni::pending()->min('created_at');

        return view('admin.alumni.signups.index', [
            'signups'   => $signups,
            'existing'  => $existing,
            'checks'    => $checks,
            'leaders'   => $leaders,
            'classSize' => $classSize,
            'stats'     => [
                'waiting'  => $signups->total(),
                'oldest'   => $oldest ? (int) Carbon::parse($oldest)->diffInDays(now()) : null,
                'updates'  => Alumni::pending()->whereNotNull('signup_details->existing_alumni_id')->count(),
                'joined'   => Alumni::confirmed()->where('signup_source', Alumni::SOURCE_SELF_SIGNUP)->where('created_at', '>=', now()->subDays(30))->count(),
            ],
        ]);
    }

    /**
     * What a reviewer would otherwise look up by hand. Each check is
     * [tone, text]: good (supports the claim), warn (needs a look), info.
     */
    private function checks(Alumni $s, $existing, $students): array
    {
        $d     = $s->signup_details ?? [];
        $name  = (string) ($d['full_name'] ?? $s->full_name);
        $year  = (string) ($d['graduation_year'] ?? $s->graduation_year);
        $dob   = $d['date_of_birth'] ?? null;
        $out   = [];

        $student = $students->get(strtoupper((string) $s->index_number));
        if ($student) {
            $sameName = $this->similar($name, $student->full_name);
            $sameDob  = $dob && $student->date_of_birth && $student->date_of_birth->isSameDay(Carbon::parse($dob));
            if ($student->is_active) {
                $out[] = ['warn', "This index number belongs to a current student, {$student->full_name}."];
            } else {
                $out[] = [$sameName ? 'good' : 'warn', 'School records have this index number for '.$student->full_name
                    .($sameName ? '' : ', a different name').'.'];
                $out[] = $sameDob ? ['good', 'Date of birth matches the school record.']
                    : ['warn', 'Date of birth on the school record is '.($student->date_of_birth ? school_date($student->date_of_birth) : 'missing').'.'];
            }
        } else {
            $out[] = ['info', 'No student record has this index number. They may have left before the school used this system.'];
        }

        $match = isset($d['existing_alumni_id']) ? $existing->get($d['existing_alumni_id']) : null;
        if ($match) {
            $out[] = [$this->similar($name, $match->full_name) ? 'info' : 'warn',
                "An alumni record already has this index number: {$match->full_name} ({$match->graduation_year}). Approving updates it."];
        }

        $phone = PhoneNumber::normalizeGhana((string) ($d['phone_number'] ?? ''));
        if ($phone) {
            $local = '0'.substr($phone, 4);
            $other = Alumni::confirmed()->whereIn('phone_number', [$phone, $local, substr($phone, 1)])
                ->when($match, fn ($q) => $q->where('id', '!=', $match->id))->first(['id', 'full_name', 'graduation_year']);
            if ($other) {
                $out[] = ['warn', "This phone is already on {$other->full_name}'s record ({$other->graduation_year}). Could be a duplicate."];
            }
        }

        $tokens = collect(preg_split('/[\s\-]+/', mb_strtolower($name)))->filter(fn ($t) => mb_strlen($t) >= 3)->values();
        if ($tokens->isNotEmpty()) {
            $alike = Alumni::confirmed()->where('graduation_year', $year)
                ->where(fn ($q) => $tokens->each(fn ($t) => $q->orWhereRaw('LOWER(full_name) LIKE ?', ['%'.$t.'%'])))
                ->when($match, fn ($q) => $q->where('id', '!=', $match->id))
                ->limit(3)->pluck('full_name');
            if ($alike->isNotEmpty()) {
                $out[] = ['info', "Similar names in the class of {$year}: ".$alike->implode(', ').'.'];
            }
        }

        return $out;
    }

    /** Same person's name, allowing for order and middle names: two shared words, or one if a name is a single word. */
    private function similar(string $a, string $b): bool
    {
        $wa = collect(preg_split('/[\s\-]+/', mb_strtolower(trim($a))))->filter();
        $wb = collect(preg_split('/[\s\-]+/', mb_strtolower(trim($b))))->filter();
        $shared = $wa->intersect($wb)->count();

        return $shared >= min(2, $wa->count(), $wb->count());
    }

    public function approve(Alumni $alumni): RedirectResponse
    {
        $this->authorize('approve_alumni_signups');
        abort_unless($alumni->isPending(), 404);

        $approved = $this->alumni->approveSignup($alumni);

        return back()->with('success', "{$approved->full_name}'s sign-up has been approved. They have been texted a link to log in.");
    }

    public function reject(Alumni $alumni): RedirectResponse
    {
        $this->authorize('approve_alumni_signups');
        abort_unless($alumni->isPending(), 404);

        $name = $alumni->full_name;
        $this->alumni->rejectSignup($alumni);

        return back()->with('success', "{$name}'s sign-up has been rejected.");
    }
}
