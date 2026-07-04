<?php

namespace App\Providers;

use App\Events\AttendanceRecorded;
use App\Events\Lms\CourseEnrollmentChanged;
use App\Events\Lms\LessonCompleted;
use App\Events\Lms\SubmissionGraded;
use App\Listeners\Lms\NotifyStudentListener;
use App\Listeners\Lms\SyncGradebookListener;
use App\Events\DisciplineRecordCreated;
use App\Events\GradesLocked;
use App\Events\GradesUnlocked;
use App\Events\GradeSubmitted;
use App\Events\HealthVisitRecorded;
use App\Events\HouseCapacityWarning;
use App\Events\InventoryExpiring;
use App\Events\InventoryLowStock;
use App\Events\LeaveApplicationCreated;
use App\Events\LeaveDecision;
use App\Events\LetterStatusChanged;
use App\Events\PaymentRecorded;
use App\Events\StudentAdmitted;
use App\Events\StudentDocumentStatusChanged;
use App\Events\StudentEnrolled;
use App\Listeners\HandleAttendanceRecorded;
use App\Listeners\HandleDisciplineRecord;
use App\Listeners\HandleGradeSubmitted;
use App\Listeners\HandleHealthVisitRecorded;
use App\Listeners\HandleHouseCapacityWarning;
use App\Listeners\HandleInventoryLowStock;
use App\Listeners\HandleLeaveApplicationCreated;
use App\Listeners\HandleLeaveDecision;
use App\Listeners\HandleLetterStatusChanged;
use App\Listeners\HandlePaymentRecorded;
use App\Listeners\HandleStudentEnrolled;
use App\Listeners\SendAdmissionConfirmation;
use App\Listeners\SendDocumentNotification;
use App\Models\House;
use App\Observers\HouseObserver;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        StudentAdmitted::class => [
            SendAdmissionConfirmation::class,
        ],
        StudentDocumentStatusChanged::class => [
            SendDocumentNotification::class,
        ],
        HouseCapacityWarning::class => [
            HandleHouseCapacityWarning::class,
        ],
        InventoryLowStock::class => [
            HandleInventoryLowStock::class,
        ],
        InventoryExpiring::class => [
            \App\Listeners\HandleInventoryExpiring::class,
        ],
        DisciplineRecordCreated::class => [
            HandleDisciplineRecord::class,
        ],
        LeaveDecision::class => [
            HandleLeaveDecision::class,
        ],
        LetterStatusChanged::class => [
            HandleLetterStatusChanged::class,
        ],
        PaymentRecorded::class => [
            HandlePaymentRecorded::class,
        ],
        AttendanceRecorded::class => [
            HandleAttendanceRecorded::class,
        ],
        GradeSubmitted::class => [
            HandleGradeSubmitted::class,
        ],
        StudentEnrolled::class => [
            HandleStudentEnrolled::class,
        ],
        HealthVisitRecorded::class => [
            HandleHealthVisitRecorded::class,
        ],
        LeaveApplicationCreated::class => [
            HandleLeaveApplicationCreated::class,
        ],
        GradesLocked::class => [
            \App\Listeners\LogGradeLock::class,
        ],
        GradesUnlocked::class => [
            \App\Listeners\LogGradeUnlock::class,
        ],
        // LMS Events
        SubmissionGraded::class => [
            SyncGradebookListener::class,
            NotifyStudentListener::class,
        ],
        LessonCompleted::class    => [],
        CourseEnrollmentChanged::class => [],

        Login::class => [
            \App\Listeners\LogSuccessfulLogin::class,
        ],
        Failed::class => [
            \App\Listeners\LogFailedLogin::class,
        ],
        Logout::class => [
            \App\Listeners\LogLogout::class,
        ],
    ];

    public function boot(): void
    {
        House::observe(HouseObserver::class);
    }
}
