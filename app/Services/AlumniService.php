<?php

namespace App\Services;

use App\Jobs\SendAlumniWelcomeSmsJob;
use App\Models\Alumni;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Support\PhoneNumber;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Shared logic for the Alumni module (directory, overview, communication).
 */
class AlumniService
{
    /**
     * Directory query with search + filters.
     *
     * The search clause is grouped so "name OR index number" cannot escape the
     * year/programme filters (previously `A OR B AND year` returned every year).
     *
     * @param  array{search?: ?string, year?: mixed, program?: ?string, industry?: ?string, removal?: mixed, view?: ?string, sort?: ?string, ids?: mixed}  $filters
     */
    public function filteredQuery(array $filters): Builder
    {
        $search  = trim((string) ($filters['search'] ?? ''));
        $year    = $filters['year'] ?? null;
        $program = $filters['program'] ?? null;

        $query = Alumni::confirmed()
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $s) use ($search) {
                $s->where('full_name', 'like', "%{$search}%")
                  ->orWhere('index_number', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employer', 'like', "%{$search}%");
            }))
            ->when($year, fn (Builder $q) => $q->where('graduation_year', $year))
            ->when($program, fn (Builder $q) => $q->where('program', $program))
            ->when($filters['industry'] ?? null, fn (Builder $q, $industry) => $q->where('industry', $industry))
            ->when($filters['removal'] ?? null, fn (Builder $q) => $q->whereNotNull('removal_requested_at'))
            ->when($filters['ids'] ?? null, fn (Builder $q, $ids) => $q->whereIn('id', (array) $ids));

        // Quick views
        match ($filters['view'] ?? null) {
            'verified'  => $query->whereNotNull('contact_verified_at'),
            'unverified' => $query->whereNull('contact_verified_at')->whereNotNull('phone_number')->where('phone_number', '!=', ''),
            'no_phone'  => $query->where(fn (Builder $q) => $q->whereNull('phone_number')->orWhere('phone_number', '')),
            'portal'    => $query->whereNotNull('user_id')->whereNotNull('last_login_at'),
            'never'     => $query->whereNull('last_login_at'),
            'listed'    => $query->where('status', Alumni::STATUS_ACTIVE)->where('directory_visible', true),
            'recent'    => $query->where('created_at', '>=', now()->subDays(30)),
            default     => null,
        };

        return match ($filters['sort'] ?? null) {
            'name'     => $query->orderBy('full_name'),
            'oldest'   => $query->orderBy('graduation_year')->orderBy('full_name'),
            'added'    => $query->orderByDesc('created_at')->orderByDesc('id'),
            'active'   => $query->orderByRaw('last_login_at IS NULL')->orderByDesc('last_login_at'),
            default    => $query->orderByDesc('graduation_year')->orderBy('full_name'),
        };
    }

    /**
     * Graduation hook, used by both graduation paths (whole class and single
     * student). Every graduate becomes an alumnus automatically:
     *  - the alumni record is created (or kept, if it already exists);
     *  - the student's login account becomes their alumni account;
     *  - a welcome SMS with the portal link is queued for new alumni.
     *
     * Contact details copied from school records start unverified: the
     * student's `contact` is often a parent's phone. They become verified the
     * first time the graduate logs in with an SMS code sent to that number.
     */
    public function createFromGraduation(Student $student, int $graduationYear): Alumni
    {
        $alumni = Alumni::firstOrCreate(
            ['school_id' => $student->school_id, 'student_id' => $student->id],
            [
                'full_name'       => $student->full_name,
                'index_number'    => $student->index_number,
                'graduation_year' => (string) $graduationYear,
                'phone_number'    => $student->contact,
                'program'         => $student->program?->name,
                'house_id'        => $student->house_id,
                'status'          => Alumni::STATUS_ACTIVE,
                'signup_source'   => Alumni::SOURCE_GRADUATION,
            ]
        );

        $this->ensureAccount($alumni, $student);

        if ($alumni->wasRecentlyCreated && $alumni->smsPhone() && $this->welcomeSmsEnabled($student->school_id)) {
            SendAlumniWelcomeSmsJob::dispatch($alumni->id)->afterCommit();
        }

        return $alumni;
    }

    /**
     * Make sure the alumnus has a portal account, reusing the student's own
     * account when there is one (one identity across their time at school).
     *
     * The password is replaced with a random one: alumni sign in with SMS
     * codes only, so the old date-of-birth password stops working everywhere.
     */
    public function ensureAccount(Alumni $alumni, ?Student $student = null): User
    {
        $student ??= $alumni->student;
        $user = $alumni->user ?? $student?->user;

        if ($user) {
            $user->forceFill([
                'name'      => $alumni->full_name,
                'role'      => 'alumni',
                'is_active' => true,
                'password'  => Str::random(48),
            ])->save();
        } else {
            $user = User::create([
                'school_id' => $alumni->school_id,
                'name'      => $alumni->full_name,
                'email'     => $this->accountEmail($alumni),
                'password'  => Str::random(48),
                'role'      => 'alumni',
                'is_active' => true,
            ]);
        }

        if (Role::where('name', 'alumni')->where('guard_name', 'web')->exists()) {
            $user->syncRoles(['alumni']);
        }

        if ($alumni->user_id !== $user->id) {
            $alumni->forceFill(['user_id' => $user->id])->save();
        }
        // Reading $alumni->user above cached "no user"; replace it so callers see the account.
        $alumni->setRelation('user', $user);

        return $user;
    }

    /**
     * Approve a pending self sign-up and text the person. When the sign-up
     * was for an index number that already had a record, the details are
     * merged into that record and the pending row is removed.
     */
    public function approveSignup(Alumni $pending): Alumni
    {
        $d      = $pending->signup_details ?? [];
        $target = isset($d['existing_alumni_id']) ? Alumni::confirmed()->find($d['existing_alumni_id']) : null;
        $alumni = $target ?? $pending;

        $alumni->forceFill([
            'status'              => Alumni::STATUS_ACTIVE,
            'full_name'           => $d['full_name'] ?? $alumni->full_name,
            'graduation_year'     => (string) ($d['graduation_year'] ?? $alumni->graduation_year),
            'phone_number'        => $d['phone_number'] ?? $alumni->phone_number,
            'email'               => ($d['email'] ?? null) ?: $alumni->email,
            'contact_verified_at' => isset($d['phone_verified_at']) ? Carbon::parse($d['phone_verified_at']) : $alumni->contact_verified_at,
            'consent_at'          => isset($d['consent_at']) ? Carbon::parse($d['consent_at']) : $alumni->consent_at,
            'signup_details'      => null,
        ])->save();

        if ($target) {
            $pending->delete();
        }

        $this->ensureAccount($alumni);

        if ($alumni->smsPhone()) {
            SendAlumniWelcomeSmsJob::dispatch($alumni->id, approved: true)->afterCommit();
        }

        return $alumni;
    }

    /** Reject a pending sign-up. Only the pending row is removed; existing records are never touched. */
    public function rejectSignup(Alumni $pending): void
    {
        if ($pending->isPending()) {
            $pending->delete();
        }
    }

    /**
     * Delete an alumni record properly: photo file removed, education history
     * removed (cascade), and the alumni login switched off so the person can
     * no longer sign in to a profile that no longer exists.
     */
    public function deleteAlumni(Alumni $alumni): void
    {
        $this->removePhoto($alumni);

        $user = $alumni->user;
        if ($user && $user->role === 'alumni') {
            $user->forceFill(['is_active' => false, 'deactivated_at' => now()])->save();
        }

        $alumni->delete();
    }

    /** Store a profile photo on the private disk (served through an access-checked route). */
    public function storePhoto(Alumni $alumni, UploadedFile $file): void
    {
        $this->removePhoto($alumni);

        $path = $file->store("alumni/{$alumni->school_id}/photos", 'private');
        $alumni->forceFill(['profile_photo' => $path])->save();
    }

    public function removePhoto(Alumni $alumni): void
    {
        if ($alumni->profile_photo) {
            Storage::disk('private')->delete($alumni->profile_photo);
            $alumni->forceFill(['profile_photo' => null])->save();
        }
    }

    /** Share of the profile an alumnus has filled in (0–100). */
    public function completeness(Alumni $alumni): int
    {
        $checks = [
            $alumni->isContactVerified(),
            filled($alumni->email),
            filled($alumni->profile_photo),
            filled($alumni->job_title ?: $alumni->current_occupation),
            filled($alumni->industry),
            filled($alumni->current_location) || filled($alumni->region_id) || filled($alumni->country),
            $alumni->education()->exists(),
        ];

        return (int) round(count(array_filter($checks)) / count($checks) * 100);
    }

    /**
     * Alumni who chose to be listed, for the portal directory.
     *
     * @param  array{search?: ?string, year?: mixed, industry?: ?string, region_id?: mixed}  $filters
     */
    public function listedQuery(array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return Alumni::query()
            ->where('status', Alumni::STATUS_ACTIVE)
            ->where('directory_visible', true)
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $s) use ($search) {
                $s->where('full_name', 'like', "%{$search}%")
                  ->orWhere('employer', 'like', "%{$search}%")
                  ->orWhere('job_title', 'like', "%{$search}%");
            }))
            ->when($filters['year'] ?? null, fn (Builder $q, $year) => $q->where('graduation_year', $year))
            ->when($filters['industry'] ?? null, fn (Builder $q, $industry) => $q->where('industry', $industry))
            ->when($filters['region_id'] ?? null, fn (Builder $q, $region) => $q->where('region_id', $region))
            ->with(['region:id,name', 'house:id,name'])
            ->orderByDesc('graduation_year')
            ->orderBy('full_name');
    }

    /** Alumni count per industry, largest first. */
    public function industryBreakdown(int $limit = 8): Collection
    {
        return Alumni::confirmed()
            ->whereNotNull('industry')
            ->selectRaw('industry, COUNT(*) as total')
            ->groupBy('industry')
            ->orderByDesc('total')
            ->limit($limit)
            ->pluck('total', 'industry');
    }

    public function welcomeSmsEnabled(int $schoolId): bool
    {
        $school = School::find($schoolId);
        $value  = $school?->getSetting('alumni_welcome_sms', 'true') ?? 'true';

        return ! in_array(strtolower((string) $value), ['false', '0', 'off', 'no'], true);
    }

    /** Synthetic, unique login email for alumni accounts created from scratch. */
    private function accountEmail(Alumni $alumni): string
    {
        $base  = Str::slug($alumni->index_number ?: 'alumni-'.$alumni->id, '_');
        $email = "{$base}.{$alumni->school_id}@alumni.portal";

        return User::withTrashed()->where('email', $email)->exists()
            ? "{$base}.{$alumni->school_id}.{$alumni->id}@alumni.portal"
            : $email;
    }

    /** Distinct graduation years, newest first. */
    public function years(): Collection
    {
        return Alumni::confirmed()
            ->select('graduation_year')
            ->distinct()
            ->orderByDesc('graduation_year')
            ->pluck('graduation_year');
    }

    /** Distinct programme names recorded on alumni. */
    public function programmes(): Collection
    {
        return Alumni::confirmed()
            ->whereNotNull('program')
            ->where('program', '!=', '')
            ->select('program')
            ->distinct()
            ->orderBy('program')
            ->pluck('program');
    }

    /** Headline numbers for the overview and directory pages. */
    public function stats(): array
    {
        return [
            'total'      => Alumni::confirmed()->count(),
            'this_year'  => Alumni::confirmed()->where('graduation_year', (string) now()->year)->count(),
            'with_phone' => Alumni::confirmed()->whereNotNull('phone_number')->where('phone_number', '!=', '')->count(),
            'with_email' => Alumni::confirmed()->whereNotNull('email')->where('email', '!=', '')->count(),
            'verified'   => Alumni::confirmed()->whereNotNull('contact_verified_at')->count(),
            'with_account' => Alumni::confirmed()->whereNotNull('user_id')->count(),
            'cohorts'    => Alumni::confirmed()->distinct()->count('graduation_year'),
            'pending'    => Alumni::pending()->count(),
            'removal_requests' => Alumni::confirmed()->whereNotNull('removal_requested_at')->count(),
            'listed'     => Alumni::confirmed()->where('directory_visible', true)->count(),
        ];
    }

    /** Alumni count per graduation year (most recent $limit years, oldest first). */
    public function cohortSizes(int $limit = 10): Collection
    {
        return Alumni::confirmed()
            ->selectRaw('graduation_year, COUNT(*) as total')
            ->groupBy('graduation_year')
            ->orderByDesc('graduation_year')
            ->limit($limit)
            ->pluck('total', 'graduation_year')
            ->reverse();
    }

    /** Alumni count per programme, largest first. */
    public function programmeBreakdown(int $limit = 8): Collection
    {
        return Alumni::confirmed()
            ->whereNotNull('program')
            ->where('program', '!=', '')
            ->selectRaw('program, COUNT(*) as total')
            ->groupBy('program')
            ->orderByDesc('total')
            ->limit($limit)
            ->pluck('total', 'program');
    }

    /**
     * Unique valid phone numbers per graduation year in one query, keyed by
     * year, plus '' for "all year groups". Used for the send-preview counter.
     *
     * @return array<string, int>
     */
    public function recipientCountsByYear(): array
    {
        $rows = Alumni::where('status', Alumni::STATUS_ACTIVE)
            ->whereNotNull('phone_number')
            ->where('phone_number', '!=', '')
            ->get(['graduation_year', 'phone_number']);

        $blocked = \App\Models\AlumniSmsOptOut::pluck('phone')->flip();

        $all = [];
        $byYear = [];
        foreach ($rows as $row) {
            $phone = PhoneNumber::normalizeGhana((string) $row->phone_number);
            if (! $phone || isset($blocked[$phone])) {
                continue;
            }
            $all[$phone] = true;
            $byYear[(string) $row->graduation_year][$phone] = true;
        }

        $counts = ['' => count($all)];
        foreach ($byYear as $year => $phones) {
            $counts[$year] = count($phones);
        }

        return $counts;
    }

    /**
     * Phone numbers to message, normalised to +233 format and de-duplicated,
     * so two alumni sharing a number (or "024…" vs "+23324…") get one SMS.
     *
     * @return array<int, string>
     */
    public function smsRecipients(?string $year = null): array
    {
        return Alumni::where('status', Alumni::STATUS_ACTIVE)
            ->whereNotNull('phone_number')
            ->where('phone_number', '!=', '')
            ->when($year, fn (Builder $q) => $q->where('graduation_year', $year))
            ->pluck('phone_number')
            ->map(fn ($p) => PhoneNumber::normalizeGhana((string) $p))
            ->filter()
            ->unique()
            ->values()
            ->pipe(fn ($phones) => app(AlumniCampaignService::class)->withoutOptOuts($phones->all()));
    }
}
