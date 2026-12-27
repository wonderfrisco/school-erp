<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\School;
use App\Models\Student;
use App\Services\AlumniService;
use App\Services\LoginCodeService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Self sign-up for alumni who left before the school used this system (or who
 * otherwise have no portal access yet).
 *
 * 1. The person fills in their details; we text a code to the phone they give,
 *    so every sign-up has a phone number that really belongs to them.
 * 2. If index number + date of birth match a former student, the sign-up is
 *    approved automatically and they are logged straight in.
 * 3. Otherwise it waits on the admin "Pending Sign-ups" page.
 */
class SignupController extends Controller
{
    private const SESSION = 'alumni_signup';
    private const PURPOSE = 'alumni_signup';

    public function __construct(private LoginCodeService $codes, private AlumniService $alumni) {}

    public function show(School $school): View
    {
        return view('alumni.auth.signup', compact('school'));
    }

    public function submit(Request $request, School $school): RedirectResponse
    {
        $data = $request->validate([
            'full_name'       => 'required|string|max:200',
            'index_number'    => 'required|string|max:50',
            'graduation_year' => 'required|integer|min:1950|max:'.now()->year,
            'date_of_birth'   => 'required|date|before:today',
            'phone_number'    => 'required|string|max:20',
            'email'           => 'nullable|email|max:255',
            'consent'         => 'accepted',
        ], [
            'consent.accepted' => 'Please agree to the school storing your details.',
        ]);

        $phone = PhoneNumber::normalizeGhana($data['phone_number']);
        if (! $phone) {
            return back()->withInput()->withErrors(['phone_number' => 'Enter a valid Ghana mobile number, e.g. 0244123456.']);
        }

        $index    = strtoupper(trim($data['index_number']));
        $existing = Alumni::confirmed()->where('index_number', $index)->first();

        if (Alumni::pending()->where('index_number', $index)->exists()) {
            return back()->withInput()->withErrors(['index_number' => 'A sign-up for this index number is already waiting for the school to approve it.']);
        }
        if ($existing && $existing->status === Alumni::STATUS_ACTIVE && $existing->user_id && $existing->isContactVerified()) {
            return back()->withInput()->withErrors(['index_number' => 'This index number already has an alumni account. Please log in instead.']);
        }
        if (Student::where('index_number', $index)->where('is_active', true)->exists()) {
            return back()->withInput()->withErrors(['index_number' => 'This index number belongs to a current student.']);
        }

        $request->session()->put(self::SESSION, [
            'school_id'       => $school->id,
            'full_name'       => trim($data['full_name']),
            'index_number'    => $index,
            'graduation_year' => (int) $data['graduation_year'],
            'date_of_birth'   => $data['date_of_birth'],
            'phone_number'    => $phone,
            'email'           => $data['email'] ?? null,
            'consent_at'      => now()->toIso8601String(),
        ]);

        $status = $this->codes->issue(
            $this->identifier($school, $index),
            self::PURPOSE,
            $phone,
            $school,
            "{code} is your {$school->name} alumni sign-up code. It expires in ".LoginCodeService::TTL_MINUTES.' minutes.'
        );

        $flash = match ($status) {
            LoginCodeService::COOLDOWN => ['warning' => 'Please wait a minute before requesting another code.'],
            LoginCodeService::LIMITED  => ['warning' => 'Too many codes requested. Please try again in an hour.'],
            LoginCodeService::FAILED   => ['warning' => 'We could not send the SMS right now. Please try again shortly.'],
            default                    => [],
        };

        return redirect()->route('alumni.signup.verify', $school->slug)->with($flash);
    }

    public function showVerify(Request $request, School $school): View|RedirectResponse
    {
        $state = $this->state($request, $school);
        if (! $state) {
            return redirect()->route('alumni.signup', $school->slug);
        }

        $masked = '•••• '.substr($state['phone_number'], -3);

        return view('alumni.auth.verify', [
            'school'    => $school,
            'action'    => route('alumni.signup.verify.post', $school->slug),
            'resendUrl' => null,
            'backUrl'   => route('alumni.signup', $school->slug),
            'heading'   => 'Confirm your phone number',
            'intro'     => "We've sent a 6-digit code by SMS to {$masked}. Enter it below to finish signing up.",
        ]);
    }

    public function verify(Request $request, School $school): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:10']);

        $state = $this->state($request, $school);
        if (! $state) {
            return redirect()->route('alumni.signup', $school->slug);
        }

        if (! $this->codes->verify($this->identifier($school, $state['index_number']), self::PURPOSE, $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Go back and request a new one.']);
        }

        $request->session()->forget(self::SESSION);

        $student = Student::where('index_number', $state['index_number'])
            ->where('is_active', false)
            ->whereDate('date_of_birth', $state['date_of_birth'])
            ->first();

        if ($student) {
            $alumni = $this->activateMatched($student, $state);
            Auth::guard('alumni_portal')->login($this->alumni->ensureAccount($alumni, $student));
            $request->session()->regenerate();

            return redirect()->route('alumni.dashboard', $school->slug)
                ->with('success', 'Welcome! Your alumni account is ready.');
        }

        $this->savePending($state);

        return redirect()->route('alumni.signup.pending', $school->slug);
    }

    public function pending(School $school): View
    {
        return view('alumni.auth.signup-pending', compact('school'));
    }

    /** Index number + date of birth matched a former student: approve straight away. */
    private function activateMatched(Student $student, array $state): Alumni
    {
        $alumni = Alumni::where('student_id', $student->id)->first()
            ?? Alumni::confirmed()->where('index_number', $state['index_number'])->first()
            ?? new Alumni(['school_id' => $student->school_id, 'signup_source' => Alumni::SOURCE_SELF_SIGNUP]);

        $alumni->forceFill([
            'student_id'          => $student->id,
            'full_name'           => $alumni->full_name ?: $student->full_name,
            'index_number'        => $state['index_number'],
            'graduation_year'     => $alumni->graduation_year ?: (string) $state['graduation_year'],
            'program'             => $alumni->program ?: $student->program?->name,
            'house_id'            => $alumni->house_id ?: $student->house_id,
            'phone_number'        => $state['phone_number'],
            'email'               => $state['email'] ?: $alumni->email,
            'status'              => Alumni::STATUS_ACTIVE,
            'contact_verified_at' => now(),
            'consent_at'          => $state['consent_at'],
            'last_login_at'       => now(),
        ])->save();

        return $alumni;
    }

    /**
     * No match: park the sign-up for an admin as its own pending row. An
     * existing record with the same index number is left untouched (it stays
     * in the directory and keeps receiving SMS); approval merges into it.
     */
    private function savePending(array $state): void
    {
        $details = [
            'full_name'         => $state['full_name'],
            'graduation_year'   => $state['graduation_year'],
            'date_of_birth'     => $state['date_of_birth'],
            'phone_number'      => $state['phone_number'],
            'email'             => $state['email'],
            'phone_verified_at' => now()->toIso8601String(),
            'consent_at'        => $state['consent_at'],
            'submitted_at'      => now()->toIso8601String(),
        ];

        $existing = Alumni::confirmed()->where('index_number', $state['index_number'])->first();
        if ($existing) {
            $details['existing_alumni_id'] = $existing->id;
        }

        Alumni::create([
            'school_id'       => $state['school_id'],
            'full_name'       => $state['full_name'],
            'index_number'    => $state['index_number'],
            'graduation_year' => (string) $state['graduation_year'],
            'status'          => Alumni::STATUS_PENDING,
            'signup_source'   => Alumni::SOURCE_SELF_SIGNUP,
            'signup_details'  => $details,
        ]);
    }

    private function state(Request $request, School $school): ?array
    {
        $state = $request->session()->get(self::SESSION);

        return $state && (int) $state['school_id'] === $school->id ? $state : null;
    }

    private function identifier(School $school, string $index): string
    {
        return "alumni-signup:{$school->id}:{$index}";
    }
}
