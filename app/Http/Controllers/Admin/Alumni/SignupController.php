<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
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

        $signups = Alumni::pending()->orderBy('created_at')->paginate(config('school-erp.pagination', 20));

        $existing = Alumni::confirmed()
            ->whereIn('id', $signups->getCollection()->pluck('signup_details.existing_alumni_id')->filter())
            ->get()
            ->keyBy('id');

        return view('admin.alumni.signups.index', compact('signups', 'existing'));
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
