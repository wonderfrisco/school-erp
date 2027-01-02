<?php
namespace App\Providers;

use App\Models\{Guardian, School, StaffSubject, Subject};
use Illuminate\Support\Facades\{Auth, Config, Gate, Session, View};
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One calendar per request / queued job (reset between jobs).
        $this->app->scoped(\App\Services\AcademicCalendarService::class);
    }

    public function boot(): void
    {
        // Set mail config dynamically from school settings
        try {
            $school = School::first();
            if ($school) {
                $fromName = $school->getSetting('mail_from_name', $school->name);
                $fromAddr = $school->getSetting('mail_from_address', '');
                $replyTo  = $school->getSetting('mail_reply_to', '');
                if ($fromName) Config::set('mail.from.name', $fromName);
                if ($fromAddr) Config::set('mail.from.address', $fromAddr);
                if ($replyTo)  Config::set('mail.reply_to.address', $replyTo);
            }
        } catch (\Throwable) {
            // DB not ready (migrations, CLI commands) — leave config default
        }

        // ── Grade entry scoping gates ──────────────────────────────────────
        // subject_teacher: only enter grades for their assigned class+subject
        Gate::define('enter_grades_for', function ($user, $classId, $subjectId) {
            if ($user->hasAnyRole(['super_admin','school_admin','headmaster','assistant_headmaster'])) {
                return true;
            }
            if ($user->hasRole('hod')) {
                $staff = $user->staffProfile;
                if (!$staff?->department_id) return false;
                return Subject::where('id', $subjectId)
                    ->where('department_id', $staff->department_id)
                    ->exists();
            }
            if ($user->hasRole('subject_coordinator')) {
                return Subject::where('id', $subjectId)
                    ->where('coordinator_id', $user->id)
                    ->exists();
            }
            if ($user->hasRole(['subject_teacher','class_teacher'])) {
                $staff = $user->staffProfile;
                if (!$staff) return false;
                return StaffSubject::where('staff_id', $staff->id)
                    ->where('subject_id', $subjectId)
                    ->where('class_id', $classId)
                    ->exists();
            }
            return false;
        });

        // view_department_results: HOD sees only their department
        Gate::define('view_department_results', function ($user, $departmentId) {
            if ($user->hasAnyRole(['super_admin','school_admin','headmaster','assistant_headmaster'])) {
                return true;
            }
            if ($user->hasRole('hod')) {
                return $user->staffProfile?->department_id === (int) $departmentId;
            }
            return false;
        });

        // Share parent portal layout variables with every parent.* view
        View::composer('parent.*', function ($view) {
            if (!Auth::guard('parent_portal')->check()) return;

            $userId = Auth::guard('parent_portal')->id();
            $allGuardians = Guardian::where('user_id', $userId)
                ->with(['student.school', 'student.class'])
                ->orderBy('priority')
                ->get();

            $activeId  = Session::get('active_child_guardian_id', $allGuardians->first()?->id);
            $activeGId = $allGuardians->firstWhere('id', $activeId)?->id
                      ?? $allGuardians->first()?->id;

            $view->with('allGuardians', $allGuardians)
                 ->with('activeGId', $activeGId);
        });
    }
}
