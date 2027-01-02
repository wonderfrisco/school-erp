<?php

use App\Http\Controllers\Admin\AcademicController;
use App\Http\Controllers\Admin\AdmissionController;
use App\Http\Controllers\Admin\Alumni\AssociationController as AlumniAssociationController;
use App\Http\Controllers\Admin\Alumni\CommunicationController as AlumniCommunicationController;
use App\Http\Controllers\Admin\Alumni\DuesController as AlumniDuesAdminController;
use App\Http\Controllers\Admin\Alumni\FundraisingController as AlumniFundraisingController;
use App\Http\Controllers\Admin\Alumni\ImportController as AlumniImportController;
use App\Http\Controllers\Admin\Alumni\AnalyticsController as AlumniAnalyticsController;
use App\Http\Controllers\Admin\Alumni\MentorshipController as AlumniMentorshipAdminController;
use App\Http\Controllers\Admin\Alumni\OpportunityController as AlumniOpportunityAdminController;
use App\Http\Controllers\Admin\Alumni\DirectoryController as AlumniDirectoryController;
use App\Http\Controllers\Admin\Alumni\OverviewController as AlumniOverviewController;
use App\Http\Controllers\Admin\Alumni\SignupController as AlumniSignupAdminController;
use App\Http\Controllers\Admin\Alumni\YearGroupController as AlumniYearGroupController;
use App\Http\Controllers\Alumni\AuthController as AlumniAuthController;
use App\Http\Controllers\Alumni\DuesController as AlumniDuesController;
use App\Http\Controllers\Alumni\ElectionController as AlumniElectionController;
use App\Http\Controllers\Alumni\GivingController as AlumniGivingController;
use App\Http\Controllers\Alumni\MentoringController as AlumniMentoringController;
use App\Http\Controllers\Alumni\OpportunityController as AlumniOpportunityController;
use App\Http\Controllers\Student\MentorController as StudentMentorController;
use App\Http\Controllers\Student\OpportunityController as StudentOpportunityController;
use App\Http\Controllers\Alumni\PortalController as AlumniPortalController;
use App\Http\Controllers\Alumni\SignupController as AlumniSignupController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AttendanceCertificateController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AttendanceExcuseController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\AwardController;
use App\Http\Controllers\Admin\BulkOperationsController;
use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\CommunicationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DisciplineController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\GradeController;
use App\Http\Controllers\Admin\HealthController;
use App\Http\Controllers\Admin\HouseController;
use App\Http\Controllers\Admin\IdCardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\LeaveController;
use App\Http\Controllers\Admin\LessonPlanController;
use App\Http\Controllers\Admin\LetterAnalyticsController;
use App\Http\Controllers\Admin\LetterCommentController;
use App\Http\Controllers\Admin\LetterController;
use App\Http\Controllers\Admin\LetterTemplateController;
use App\Http\Controllers\Admin\LibraryController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\PtaController;
use App\Http\Controllers\Admin\PushController;
use App\Http\Controllers\Admin\ReportBuilderController;
use App\Http\Controllers\Admin\ReportCardController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\Admin\SchemeOfWorkController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TimetableController;
use App\Http\Controllers\Admin\TransportController;
use App\Http\Controllers\Admin\TransportRouteController;
use App\Http\Controllers\Admin\TutoringModerationController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\VotingController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\PublicDocumentController;
use App\Http\Controllers\Student\AdmissionFormController;
use App\Http\Controllers\Student\AuthController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\ExeatController;
use App\Http\Controllers\Student\FeePaymentController;
use App\Http\Controllers\Student\LmsController;
use App\Http\Controllers\Student\PaymentController;
use App\Http\Controllers\Student\PlannerController;
use App\Http\Controllers\Student\TutoringController;
use App\Http\Controllers\Student\VotingController as StudentVotingController;
use App\Http\Controllers\SuperAdmin\SchoolController;
use App\Http\Controllers\VisitorKioskController;
use App\Http\Middleware\CheckMaintenanceMode;
use App\Models\Certificate;
use App\Models\GhanaDistrict;
use App\Models\SchoolClass;
use App\Models\Transcript;
use App\Models\UserPreference;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

// Report card check — the QR printed on each report card (public — no auth)
Route::get('/verify/report/{code}', [\App\Http\Controllers\ReportCardVerifyController::class, 'show'])
    ->middleware('throttle:30,1')->name('verify.report-card');

// Document verification (public — no auth)
Route::get('/verify/{type}/{token}', function (string $type, string $token) {
    // withTrashed() so revoked documents still resolve (we show a revoked page, not 404)
    $model = match ($type) {
        'transcript' => Transcript::withTrashed()->where('unique_token', $token)->first(),
        'certificate' => Certificate::withTrashed()->where('unique_token', $token)->first(),
        default => null,
    };
    abort_if(! $model, 404, 'Document not found or invalid token.');
    $revoked = $model->trashed();

    return view('public.verify-document', compact('model', 'type', 'revoked'));
})->name('verify.document');

// Public document access — scan QR to get the actual PDF (no auth, token is the credential)
Route::get('/t/{token}', [PublicDocumentController::class, 'transcript'])->name('public.transcript');
Route::get('/c/{token}', [PublicDocumentController::class, 'certificate'])->name('public.certificate');

// Visitor sign-in kiosk — no auth, tenant resolved from the school's slug
Route::prefix('visit/{school:slug}')
    ->name('kiosk.visitors.')
    ->middleware('SetKioskTenant')
    ->group(function () {
        Route::get('/', [VisitorKioskController::class, 'show'])->name('show');
        Route::post('/', [VisitorKioskController::class, 'store'])->name('store');
        Route::get('/pass/{badgeCode}', [VisitorKioskController::class, 'confirmation'])->name('confirmation');
        Route::get('/checkout', [VisitorKioskController::class, 'checkoutForm'])->name('checkout-form');
        Route::post('/checkout', [VisitorKioskController::class, 'checkout'])->name('checkout');
        Route::get('/search/host-staff', [VisitorKioskController::class, 'searchHostStaff'])->name('search-host-staff');
    });

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post')
        ->middleware('throttle:5,1');

    // Staff ID + SMS code sign-in (password sign-in above stays available)
    Route::get('/login/code', [\App\Http\Controllers\Auth\StaffCodeLoginController::class, 'showForm'])->name('login.code');
    Route::post('/login/code', [\App\Http\Controllers\Auth\StaffCodeLoginController::class, 'sendCode'])->name('login.code.send')->middleware('throttle:5,1');
    Route::get('/login/code/verify', [\App\Http\Controllers\Auth\StaffCodeLoginController::class, 'showVerify'])->name('login.code.verify');
    Route::post('/login/code/verify', [\App\Http\Controllers\Auth\StaffCodeLoginController::class, 'verify'])->name('login.code.verify.post')->middleware('throttle:10,1');
    Route::post('/login/code/resend', [\App\Http\Controllers\Auth\StaffCodeLoginController::class, 'resend'])->name('login.code.resend')->middleware('throttle:3,1');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showForm'])->name('password.forgot');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'send'])->name('password.forgot.send');
    Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showReset'])->name('password.reset.form');
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.reset');
});

Route::post('/logout', [LogoutController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

// Theme preference
Route::post('/preferences/theme', function () {
    $user = auth()->user();
    UserPreference::updateOrCreate(
        ['user_id' => $user->id],
        ['theme' => request('theme', 'light')]
    );

    return response()->json(['status' => 'ok']);
})->middleware('auth')->name('preferences.theme');

// Districts AJAX
Route::get('/ajax/districts', function () {
    $districts = GhanaDistrict::where('ghana_region_id', request('region_id'))
        ->orderBy('name')->get(['id', 'name']);

    return response()->json($districts);
})->name('ajax.districts');

// Classes by program (for student edit form)
Route::get('/ajax/classes', function () {
    $programId = request('program_id');
    $classes = SchoolClass::where('is_active', true)
        ->when($programId, fn ($q) => $q->where('program_id', $programId))
        ->orderBy('level_number')->orderBy('name')
        ->get(['id', 'name']);

    return response()->json($classes);
})->middleware('auth')->name('ajax.classes');

// Subjects for a class (for student edit form)
Route::get('/ajax/class-subjects', function () {
    $classId = request('class_id');
    if (! $classId) {
        return response()->json([]);
    }
    $class = SchoolClass::find($classId);
    if (! $class) {
        return response()->json([]);
    }
    $subjects = $class->subjects()
        ->orderBy('class_subjects.sort_order')
        ->orderBy('subjects.name')
        ->get()
        ->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'code' => $s->code,
            'subject_type' => $s->pivot->subject_type,
            'elective_group' => $s->pivot->elective_group,
        ]);

    return response()->json($subjects);
})->middleware('auth')->name('ajax.class-subjects');

/*
|--------------------------------------------------------------------------
| Student Self-Admission Portal (separate guard)
|--------------------------------------------------------------------------
*/

// Arkesel delivery reports (GET with ?sms_id&status); the token identifies the school.
// PTA meeting invitations (links in SMS) and the self check-in poster at the venue.
Route::prefix('pta')->name('pta.')->controller(\App\Http\Controllers\PtaInviteController::class)->group(function () {
    Route::get('/i/{token}', 'show')->name('invite')->where('token', '[A-Za-z0-9]{6,16}')->middleware('throttle:60,1');
    Route::post('/i/{token}/rsvp', 'rsvp')->name('invite.rsvp')->middleware('throttle:20,1');
    Route::post('/i/{token}/here', 'here')->name('invite.here')->middleware('throttle:20,1');
    Route::get('/here/{checkinToken}', 'venue')->name('venue')->middleware('throttle:60,1');
    Route::post('/here/{checkinToken}', 'venueSend')->name('venue.send')->middleware('throttle:10,1');
    Route::post('/here/{checkinToken}/verify', 'venueVerify')->name('venue.verify')->middleware('throttle:20,1');
    Route::post('/here/{checkinToken}/restart', 'venueRestart')->name('venue.restart');
});

// Pay PTA dues by scanning the school's QR code (no sign-in; phone confirmed by SMS code).
Route::prefix('pta/pay/{token}')->name('pta.pay')->where(['token' => '[A-Za-z0-9]{20}'])->controller(\App\Http\Controllers\PtaPayController::class)->group(function () {
    Route::get('/', 'show')->middleware('throttle:60,1');
    Route::post('/phone', 'send')->name('.send')->middleware('throttle:10,1');
    Route::post('/code', 'verify')->name('.verify')->middleware('throttle:20,1');
    Route::post('/start', 'start')->name('.start')->middleware('throttle:10,1');
    Route::get('/done', 'done')->name('.done')->middleware('throttle:30,1');
    Route::post('/restart', 'restart')->name('.restart');
});

Route::match(['get', 'post'], '/webhooks/sms/arkesel/{token}', [\App\Http\Controllers\SmsDeliveryWebhookController::class, 'arkesel'])
    ->name('webhooks.sms.arkesel')->middleware('throttle:600,1');
// Meta WhatsApp statuses: failed broadcast messages fall back to SMS.
Route::match(['get', 'post'], '/webhooks/sms/whatsapp/{token}', [\App\Http\Controllers\SmsDeliveryWebhookController::class, 'whatsapp'])
    ->name('webhooks.sms.whatsapp')->middleware('throttle:600,1');

// Paystack webhook — no auth needed, verified by signature
Route::post('/paystack/webhook', [PaymentController::class, 'webhook'])
    ->name('paystack.webhook');

Route::prefix('student-portal')->name('student.')->group(function () {
    Route::middleware('guest:student_portal')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    });

    // Payment callbacks — outside auth middleware to survive cross-site redirect (SameSite cookie)
    Route::get('/payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');
    Route::get('/fees/pay/callback', [FeePaymentController::class, 'callback'])->name('fees.pay.callback');

    Route::middleware(['auth:student_portal', 'SetActiveTenant', CheckMaintenanceMode::class])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        // Payment flow (no admission status gate)
        Route::get('/payment', [PaymentController::class, 'show'])->name('payment');
        Route::post('/payment/initialize', [PaymentController::class, 'initialize'])->name('payment.initialize');

        // Admission form (paid but not submitted)
        Route::get('/admission-form', [AdmissionFormController::class, 'show'])->name('admission-form');
        Route::post('/admission-form', [AdmissionFormController::class, 'saveDetails'])->name('admission-form.save');
        Route::post('/admission-form/upload', [AdmissionFormController::class, 'uploadDocument'])->name('admission-form.upload');
        Route::post('/admission-form/photo', [AdmissionFormController::class, 'uploadPhoto'])->name('admission-form.photo');

        // Full portal (paid + submitted)
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/grades', [StudentDashboardController::class, 'grades'])->name('grades');
        Route::get('/attendance', [StudentDashboardController::class, 'attendance'])->name('attendance');
        Route::get('/timetable', [StudentDashboardController::class, 'timetable'])->name('timetable');
        Route::get('/fees', [StudentDashboardController::class, 'fees'])->name('fees');
        Route::post('/fees/pay', [FeePaymentController::class, 'initialize'])->name('fees.pay');
        Route::get('/fees/receipt/{feePayment}', [FeePaymentController::class, 'receipt'])->name('fees.receipt');
        Route::get('/documents', [StudentDashboardController::class, 'documents'])->name('documents');
        Route::get('/events', [StudentDashboardController::class, 'events'])->name('events');
        Route::get('/events/calendar-data', [StudentDashboardController::class, 'eventsCalendarData'])->name('events.calendar');
        Route::get('/documents/{document}/view', [StudentDashboardController::class, 'serveStudentDocument'])->name('documents.view');
        Route::post('/documents/upload', [StudentDashboardController::class, 'uploadDocument'])->name('documents.upload');

        Route::get('/profile', [StudentDashboardController::class, 'profile'])->name('profile');
        Route::get('/profile/download', [StudentDashboardController::class, 'profilePdf'])->name('profile.pdf');
        Route::get('/notifications', [StudentDashboardController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/mark-all-read', [StudentDashboardController::class, 'markAllNotificationsRead'])->name('notifications.mark-read');
        Route::post('/notifications/{id}/read', [StudentDashboardController::class, 'markOneRead'])->name('notifications.mark-one');

        // Admission wizard
        // Old step routes removed — use /admission-form instead

        // Downloads
        Route::get('/downloads/prospectus/serve', [StudentDashboardController::class, 'serveProspectus'])->name('downloads.prospectus');
        Route::get('/downloads/{download}/serve', [StudentDashboardController::class, 'serveDownload'])->name('downloads.serve');
        Route::get('/downloads', [StudentDashboardController::class, 'downloads'])->name('downloads');
        Route::get('/personal-record', [StudentDashboardController::class, 'profilePdf'])->name('personal-record');
        Route::get('/admission-letter', [StudentDashboardController::class, 'admissionLetterPdf'])->name('admission-letter');

        // Alias for document upload from step4 view
        // Removed duplicate doc upload route

        // Voting
        Route::get('/elections', [StudentVotingController::class, 'index'])->name('voting.index');
        Route::get('/elections/{vote}', [StudentVotingController::class, 'show'])->name('voting.show');
        Route::post('/elections/{vote}/vote', [StudentVotingController::class, 'cast'])->name('voting.cast')->middleware('throttle:5,1');
        Route::get('/elections/{vote}/voted', [StudentVotingController::class, 'voted'])->name('voting.voted');
        Route::get('/elections/{vote}/results', [StudentVotingController::class, 'results'])->name('voting.results');

        // LMS
        Route::get('/lms', [LmsController::class, 'index'])->name('lms');
        Route::get('/lms/courses/{course}', [LmsController::class, 'course'])->name('lms.course');
        Route::get('/lms/lessons/{lesson}', [LmsController::class, 'lesson'])->name('lms.lesson');
        Route::post('/lms/lessons/{lesson}/complete', [LmsController::class, 'completeLesson'])->name('lms.lesson.complete');
        Route::post('/lms/lessons/{lesson}/heartbeat', [LmsController::class, 'heartbeat'])->name('lms.lesson.heartbeat');
        Route::get('/lms/assignments/{assignment}', [LmsController::class, 'assignment'])->name('lms.assignment');
        Route::post('/lms/assignments/{assignment}/submit', [LmsController::class, 'submitAssignment'])->name('lms.assignment.submit');
        Route::post('/lms/quizzes/{quiz}/start', [LmsController::class, 'startQuiz'])->name('lms.quiz.start');
        Route::get('/lms/attempts/{attempt}/take', [LmsController::class, 'takeQuiz'])->name('lms.quiz-take');
        Route::post('/lms/attempts/{attempt}/submit', [LmsController::class, 'submitQuiz'])->name('lms.quiz.submit');
        Route::get('/lms/attempts/{attempt}/result', [LmsController::class, 'quizResult'])->name('lms.quiz-result');
        Route::get('/lms/live/{liveClass}/join', [LmsController::class, 'joinLiveClass'])->name('lms.live.join');
        Route::post('/lms/lessons/{lesson}/bookmark', [LmsController::class, 'toggleBookmark'])->name('lms.bookmark');
        Route::post('/lms/lessons/{lesson}/note', [LmsController::class, 'saveNote'])->name('lms.note');
        Route::post('/lms/courses/{course}/enroll', [LmsController::class, 'selfEnroll'])->name('lms.self-enroll');
        Route::post('/lms/live/{liveClass}/leave', [LmsController::class, 'leaveLiveClass'])->name('lms.live.leave');
        Route::get('/lms/courses/{course}/discussions', [LmsController::class, 'discussions'])->name('lms.discussions');
        Route::post('/lms/courses/{course}/discussions', [LmsController::class, 'storeDiscussion'])->name('lms.discussions.store');
        Route::get('/lms/discussions/{discussion}', [LmsController::class, 'discussionDetail'])->name('lms.discussion');
        Route::post('/lms/discussions/{discussion}/reply', [LmsController::class, 'storeReply'])->name('lms.discussion.reply');
        Route::post('/lms/replies/{reply}/like', [LmsController::class, 'toggleReplyLike'])->name('lms.reply.like');
        Route::get('/lms/bookmarks', [LmsController::class, 'bookmarks'])->name('lms.bookmarks');
        Route::get('/lms/courses/{course}/certificate', [LmsController::class, 'certificate'])->name('lms.certificate');
        Route::get('/lms/notifications', [LmsController::class, 'notifications'])->name('lms.notifications');

        // Library
        Route::get('/library', [App\Http\Controllers\Student\LibraryController::class, 'index'])->name('library');
        Route::get('/library/history', [App\Http\Controllers\Student\LibraryController::class, 'history'])->name('library.history');
        Route::get('/library/catalogue', [App\Http\Controllers\Student\LibraryController::class, 'catalogue'])->name('library.catalogue');

        // Exeat
        Route::get('/exeat', [ExeatController::class, 'index'])->name('exeat');
        Route::post('/exeat', [ExeatController::class, 'store'])->name('exeat.store');
        Route::get('/exeat/{exeat}', [ExeatController::class, 'show'])->name('exeat.show');

        // Academic Planner
        Route::get('/planner', [PlannerController::class, 'index'])->name('planner');
        Route::get('/planner/goals/create', [PlannerController::class, 'createGoal'])->name('planner.goals.create');
        Route::post('/planner/goals', [PlannerController::class, 'storeGoal'])->name('planner.goals.store');
        Route::patch('/planner/goals/{goal}', [PlannerController::class, 'updateGoal'])->name('planner.goals.update');
        Route::delete('/planner/goals/{goal}', [PlannerController::class, 'destroyGoal'])->name('planner.goals.destroy');
        Route::get('/planner/tasks/create', [PlannerController::class, 'createTask'])->name('planner.tasks.create');
        Route::post('/planner/tasks', [PlannerController::class, 'storeTask'])->name('planner.tasks.store');
        Route::patch('/planner/tasks/{task}/toggle', [PlannerController::class, 'toggleTask'])->name('planner.tasks.toggle');
        Route::delete('/planner/tasks/{task}', [PlannerController::class, 'destroyTask'])->name('planner.tasks.destroy');

        // Peer Tutoring
        Route::get('/mentors', [StudentMentorController::class, 'index'])->name('mentors');
        Route::post('/mentors/{mentor}/request', [StudentMentorController::class, 'store'])->name('mentors.request')->middleware('throttle:10,10');
        Route::post('/mentors/requests/{mentorshipRequest}/cancel', [StudentMentorController::class, 'cancel'])->name('mentors.cancel');
        Route::get('/opportunities', [StudentOpportunityController::class, 'index'])->name('opportunities');
        Route::get('/tutoring', [TutoringController::class, 'index'])->name('tutoring');
        Route::get('/tutoring/create', [TutoringController::class, 'create'])->name('tutoring.create');
        Route::post('/tutoring', [TutoringController::class, 'store'])->name('tutoring.store');
        Route::get('/tutoring/{request}', [TutoringController::class, 'show'])->name('tutoring.show');
        Route::post('/tutoring/{request}/respond', [TutoringController::class, 'respond'])->name('tutoring.respond');
        Route::patch('/tutoring/{request}/responses/{response}/accept', [TutoringController::class, 'acceptResponse'])->name('tutoring.accept');
        Route::patch('/tutoring/{request}/close', [TutoringController::class, 'close'])->name('tutoring.close');
    });
});

/*
|--------------------------------------------------------------------------
| Admin Panel Routes (main guard)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'SetActiveTenant', 'force.password.change', 'school.required'])
    ->group(function () {

        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/my-work', [\App\Http\Controllers\Admin\MyWorkController::class, 'index'])->name('my-work');

        /* --- ADMISSION --- */
        Route::prefix('admission')->name('admission.')->group(function () {
            Route::get('/', [AdmissionController::class, 'index'])->name('index');
            Route::get('/export', [AdmissionController::class, 'export'])->name('export');
            Route::post('/bulk-admit', [AdmissionController::class, 'bulkAdmit'])->name('bulk-admit');
            Route::post('/bulk-class', [AdmissionController::class, 'bulkAssignClass'])->name('bulk-class');
            Route::post('/bulk-house', [AdmissionController::class, 'bulkAssignHouse'])->name('bulk-house');
            Route::post('/bulk-status', [AdmissionController::class, 'bulkStatusChange'])->name('bulk-status');
            Route::post('/bulk-residential', [AdmissionController::class, 'bulkResidentialStatus'])->name('bulk-residential');
            Route::get('/import', [AdmissionController::class, 'importPage'])->name('import');
            Route::post('/import', [AdmissionController::class, 'import'])->name('import.post')->middleware('throttle:15,1');
            Route::get('/template', [AdmissionController::class, 'importTemplate'])->name('template');
            Route::post('/import-protocol', [AdmissionController::class, 'importProtocol'])->name('import.protocol')->middleware('throttle:15,1');
            Route::get('/template-protocol', [AdmissionController::class, 'protocolTemplate'])->name('template.protocol');
            Route::post('/import-full', [AdmissionController::class, 'importFull'])->name('import.full')->middleware('throttle:15,1');
            Route::get('/template-full', [AdmissionController::class, 'fullTemplate'])->name('template.full');
            Route::get('/import-progress', [AdmissionController::class, 'importProgress'])->name('import.progress');
            Route::post('/import-check-duplicates', [AdmissionController::class, 'importCheckDuplicates'])->name('import.check-duplicates')->middleware('throttle:30,1');
            Route::get('/import-log/{log}/download', [AdmissionController::class, 'downloadImportFile'])->name('import.download');
            Route::get('/{student}/photo', [AdmissionController::class, 'photo'])->name('photo');
            Route::get('/{student}', [AdmissionController::class, 'show'])->name('show');
            Route::get('/{student}/edit', [AdmissionController::class, 'edit'])->name('edit');
            Route::put('/{student}', [AdmissionController::class, 'update'])->name('update');
            Route::delete('/{student}', [AdmissionController::class, 'destroy'])->name('destroy');
            Route::patch('/{student}/status', [AdmissionController::class, 'updateStatus'])->name('update-status');
            Route::post('/{student}/deactivate', [AdmissionController::class, 'deactivateStudent'])->name('deactivate');
            Route::get('/{student}/transfer-certificate', [AdmissionController::class, 'generateTransferCertificate'])->name('transfer-certificate');
            Route::post('/document/{document}/review', [AdmissionController::class, 'reviewDocument'])->name('document.review');
            Route::post('/{student}/letter', [AdmissionController::class, 'uploadAdmissionLetter'])->name('letter.upload');
            Route::get('/{student}/letter/generate', [AdmissionController::class, 'generateAdmissionLetter'])->name('letter.generate');
            Route::get('/{student}/personal-record', [AdmissionController::class, 'generatePersonalRecord'])->name('personal-record');
            Route::get('/document/{document}/serve', [AdmissionController::class, 'serveDocument'])->name('document.serve');
            Route::post('/prospectus', [AdmissionController::class, 'uploadProspectus'])->name('prospectus.upload');
        });

        /* --- DOCUMENTS --- */
        Route::prefix('documents')->name('documents.')->group(function () {
            Route::get('/', [DocumentController::class, 'index'])->name('index');
            Route::patch('{document}/approve', [DocumentController::class, 'approve'])->name('approve');
            Route::patch('{document}/reject', [DocumentController::class, 'reject'])->name('reject');
            Route::post('/bulk-approve', [DocumentController::class, 'bulkApprove'])->name('bulk-approve');
            Route::post('/bulk-reject', [DocumentController::class, 'bulkReject'])->name('bulk-reject');
            Route::get('{document}/serve', [DocumentController::class, 'serve'])->name('serve');
            Route::get('/student/{student}', [DocumentController::class, 'studentDocuments'])->name('student');
        });

        /* --- ACADEMIC STRUCTURE --- */
        Route::prefix('programs')->name('programs.')->group(function () {
            Route::get('/', [ProgramController::class, 'index'])->name('index');
            Route::post('/', [ProgramController::class, 'store'])->name('store');
            Route::put('/{program}', [ProgramController::class, 'update'])->name('update');
            Route::delete('/{program}', [ProgramController::class, 'destroy'])->name('destroy');
            Route::patch('/{program}/toggle', [ProgramController::class, 'toggleActive'])->name('toggle');
        });

        Route::prefix('academic')->name('academic.')->group(function () {
            Route::get('/years', [AcademicController::class, 'years'])->name('years');
            Route::post('/years', [AcademicController::class, 'storeYear'])->name('years.store');
            Route::patch('/years/{year}/activate', [AcademicController::class, 'activateYear'])->name('years.activate');
            Route::put('/years/{year}', [AcademicController::class, 'updateYear'])->name('years.update');
            Route::delete('/years/{year}', [AcademicController::class, 'destroyYear'])->name('years.destroy');
            Route::post('/years/{year}/terms', [AcademicController::class, 'storeTerm'])->name('terms.store');
            Route::patch('/terms/{term}/activate', [AcademicController::class, 'activateTerm'])->name('terms.activate');
            Route::put('/terms/{term}', [AcademicController::class, 'updateTerm'])->name('terms.update');
            Route::delete('/terms/{term}', [AcademicController::class, 'destroyTerm'])->name('terms.destroy');
            Route::get('/classes', [AcademicController::class, 'classes'])->name('classes');
            Route::post('/classes', [AcademicController::class, 'storeClass'])->name('classes.store');
            Route::get('/classes/{class}', [AcademicController::class, 'showClass'])->name('classes.show');
            Route::get('/classes/{class}/download/{fmt}', [AcademicController::class, 'downloadClassList'])->name('classes.download');
            Route::post('/classes/{class}/reassign-stream', [AcademicController::class, 'reassignStream'])->name('classes.reassign-stream');
            Route::post('/classes/{class}/streams', [AcademicController::class, 'storeStream'])->name('streams.store');
            Route::delete('/classes/{class}/streams/{stream}', [AcademicController::class, 'destroyStream'])->name('streams.destroy');
            Route::put('/classes/{class}', [AcademicController::class, 'updateClass'])->name('classes.update');
            Route::delete('/classes/{class}', [AcademicController::class, 'destroyClass'])->name('classes.destroy');
            Route::post('/classes/{class}/subjects', [AcademicController::class, 'updateClassSubjects'])->name('classes.subjects.update');
            Route::get('/classes/{class}/student-subjects', [\App\Http\Controllers\Admin\StudentSubjectController::class, 'index'])->name('classes.student-subjects');
            Route::post('/classes/{class}/student-subjects', [\App\Http\Controllers\Admin\StudentSubjectController::class, 'save'])->name('classes.student-subjects.save');
            Route::post('/classes/{class}/student-subjects/fill-required', [\App\Http\Controllers\Admin\StudentSubjectController::class, 'fillRequired'])->name('classes.student-subjects.fill');
            Route::get('/classes/{class}/student-subjects/template', [\App\Http\Controllers\Admin\StudentSubjectController::class, 'template'])->name('classes.student-subjects.template');
            Route::post('/classes/{class}/student-subjects/import', [\App\Http\Controllers\Admin\StudentSubjectController::class, 'import'])->name('classes.student-subjects.import');
            Route::get('/subjects', [AcademicController::class, 'subjects'])->name('subjects');
            Route::post('/subjects', [AcademicController::class, 'storeSubject'])->name('subjects.store');
            Route::put('/subjects/{subject}', [AcademicController::class, 'updateSubject'])->name('subjects.update');
            Route::delete('/subjects/{subject}', [AcademicController::class, 'destroySubject'])->name('subjects.destroy');
            Route::patch('/subjects/{subject}/toggle', [AcademicController::class, 'toggleSubject'])->name('subjects.toggle');
            Route::get('/year-end', [\App\Http\Controllers\Admin\YearEndChecklistController::class, 'index'])->name('year-end');
            Route::get('/promotion', [AcademicController::class, 'promotionPreview'])->name('promotion');
            Route::post('/promotion', [AcademicController::class, 'executePromotion'])->name('promotion.execute');
            Route::post('/promotion/preview', [AcademicController::class, 'previewPromotion'])->name('promotion.preview');
            Route::get('/promotion/class-counts', [AcademicController::class, 'classCountsByYear'])->name('promotion.class-counts');
            Route::get('/graduation', [AcademicController::class, 'graduationPage'])->name('graduation');
            Route::post('/graduation', [AcademicController::class, 'executeGraduation'])->name('graduation.execute');
            Route::post('/graduation/preview', [AcademicController::class, 'previewGraduation'])->name('graduation.preview');

            // Schemes of work — static paths before {scheme} wildcard
            Route::prefix('schemes')->name('schemes.')->group(function () {
                Route::get('/', [SchemeOfWorkController::class, 'index'])->name('index');
                Route::get('/create', [SchemeOfWorkController::class, 'create'])->name('create');
                Route::post('/', [SchemeOfWorkController::class, 'store'])->name('store');
                Route::put('/weeks/{week}', [SchemeOfWorkController::class, 'updateWeek'])->name('weeks.update');
                Route::delete('/weeks/{week}', [SchemeOfWorkController::class, 'destroyWeek'])->name('weeks.destroy');
                Route::get('/{scheme}', [SchemeOfWorkController::class, 'show'])->name('show');
                Route::put('/{scheme}', [SchemeOfWorkController::class, 'update'])->name('update');
                Route::delete('/{scheme}', [SchemeOfWorkController::class, 'destroy'])->name('destroy');
                Route::patch('/{scheme}/publish', [SchemeOfWorkController::class, 'publish'])->name('publish');
                Route::post('/{scheme}/weeks', [SchemeOfWorkController::class, 'storeWeek'])->name('weeks.store');
            });

            // Lesson plans — static paths before {plan} wildcard
            Route::prefix('lesson-plans')->name('lesson-plans.')->group(function () {
                Route::get('/', [LessonPlanController::class, 'index'])->name('index');
                Route::get('/create', [LessonPlanController::class, 'create'])->name('create');
                Route::post('/', [LessonPlanController::class, 'store'])->name('store');
                Route::get('/scheme-weeks', [LessonPlanController::class, 'schemeWeeks'])->name('scheme-weeks');
                Route::get('/{plan}', [LessonPlanController::class, 'show'])->name('show');
                Route::get('/{plan}/edit', [LessonPlanController::class, 'edit'])->name('edit');
                Route::put('/{plan}', [LessonPlanController::class, 'update'])->name('update');
                Route::delete('/{plan}', [LessonPlanController::class, 'destroy'])->name('destroy');
                Route::patch('/{plan}/submit', [LessonPlanController::class, 'submit'])->name('submit');
                Route::patch('/{plan}/approve', [LessonPlanController::class, 'approve'])->name('approve');
                Route::patch('/{plan}/return', [LessonPlanController::class, 'returnPlan'])->name('return');
            });
        });

        /* --- DEPARTMENTS --- */
        Route::prefix('departments')->name('departments.')->group(function () {
            Route::get('/', [DepartmentController::class, 'index'])->name('index');
            Route::post('/', [DepartmentController::class, 'store'])->name('store');
            Route::put('/{department}', [DepartmentController::class, 'update'])->name('update');
            Route::delete('/{department}', [DepartmentController::class, 'destroy'])->name('destroy');
        });

        /* --- GRADES --- */
        Route::prefix('grades')->name('grades.')->group(function () {
            Route::get('/', [GradeController::class, 'index'])->name('index');
            Route::get('/entry', [GradeController::class, 'entry'])->name('entry');
            Route::post('/entry', [GradeController::class, 'store'])->name('store');
            Route::post('/import', [GradeController::class, 'import'])->name('import')->middleware('throttle:30,1');
            Route::post('/lock', [GradeController::class, 'lock'])->name('lock');
            Route::post('/unlock', [GradeController::class, 'unlock'])->name('unlock');
            Route::get('/class-results', [GradeController::class, 'classResults'])->name('class-results');
            Route::get('/analytics', [GradeController::class, 'analytics'])->name('analytics');
            Route::get('/transcript/{student}', [GradeController::class, 'transcript'])->name('transcript');
            Route::post('/recalculate', [GradeController::class, 'recalculate'])->name('recalculate');
            Route::get('/export-class', [GradeController::class, 'exportClass'])->name('export-class');
            Route::get('/download-template', [GradeController::class, 'downloadTemplate'])->name('download-template');
            Route::post('/autosave', [GradeController::class, 'autosave'])->name('autosave');
            Route::get('/subject-results', [DepartmentController::class, 'subjectResults'])->name('subject-results');
            Route::get('/department-results', [DepartmentController::class, 'departmentResults'])->name('department-results');
            // Legacy individual progress routes — kept for bookmarks / existing links
            Route::get('/subject-progress', [DepartmentController::class, 'subjectProgress'])->name('subject-progress');
            Route::get('/dept-progress', [DepartmentController::class, 'deptProgress'])->name('dept-progress');
            Route::get('/subject-entry-status', [DepartmentController::class, 'subjectEntryStatus'])->name('subject-entry-status');
            Route::post('/subject-entry-status/remind', [DepartmentController::class, 'sendGradeReminder'])->name('subject-entry-status.remind');
            // New consolidated routes
            Route::get('/progress', [DepartmentController::class, 'gradeProgress'])->name('progress');
            Route::get('/transcripts', [GradeController::class, 'transcriptSearch'])->name('transcripts');
            Route::get('/lock-overview', [GradeController::class, 'lockOverview'])->name('lock-overview');
        });

        /* --- REPORT CARDS --- */
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportCardController::class, 'index'])->name('index');
            Route::post('/generate/{student}', [ReportCardController::class, 'generate'])->name('generate');
            Route::post('/generate-bulk', [ReportCardController::class, 'generateBulk'])->name('generate-bulk');
            Route::post('/publish', [ReportCardController::class, 'publish'])->name('publish');
            Route::post('/publish-selected', [ReportCardController::class, 'publishSelected'])->name('publish-selected');
            Route::post('/unpublish-selected', [ReportCardController::class, 'unpublishSelected'])->name('unpublish-selected');
            Route::patch('/bulk-remarks', [ReportCardController::class, 'bulkRemarks'])->name('bulk-remarks');
            Route::get('/preview/{reportCard}', [ReportCardController::class, 'preview'])->name('preview');
            Route::get('/download/{reportCard}', [ReportCardController::class, 'download'])->name('download');
            Route::get('/bulk-download', [ReportCardController::class, 'bulkDownload'])->name('bulk-download');
            Route::patch('/{reportCard}/remarks', [ReportCardController::class, 'updateRemarks'])->name('remarks');
            Route::get('/{reportCard}/suggest-remarks', [ReportCardController::class, 'suggestRemarks'])->name('suggest-remarks');
            Route::post('/bulk-suggest-remarks', [ReportCardController::class, 'bulkSuggestRemarks'])->name('bulk-suggest-remarks');
            Route::get('/at-risk', [\App\Http\Controllers\Admin\AtRiskController::class, 'index'])->name('at-risk');
            Route::match(['get', 'post'], '/at-risk/letters', [\App\Http\Controllers\Admin\AtRiskController::class, 'letters'])->name('at-risk.letters');
        });

        /* --- ATTENDANCE --- */
        Route::prefix('attendance')->name('attendance.')->group(function () {
            Route::get('/', [AttendanceController::class, 'index'])->name('index');
            Route::get('/mark', [AttendanceController::class, 'mark'])->name('mark');
            Route::post('/mark', [AttendanceController::class, 'mark'])->name('mark.store');
            Route::post('/mark-all-present', [AttendanceController::class, 'markAllPresent'])->name('mark-all-present');
            Route::post('/copy-previous', [AttendanceController::class, 'copyPrevious'])->name('copy-previous');
            Route::post('/bulk-holiday', [AttendanceController::class, 'bulkHoliday'])->name('bulk-holiday');
            Route::get('/class/{class}', [AttendanceController::class, 'classAttendance'])->name('class');
            Route::get('/export', [AttendanceController::class, 'export'])->name('export');
            Route::get('/summary-pdf', [AttendanceController::class, 'summaryPdf'])->name('summary-pdf');
            Route::get('/heatmap', [AttendanceController::class, 'heatmap'])->name('heatmap');
            Route::get('/staff', [AttendanceController::class, 'staffIndex'])->name('staff.index');
            Route::get('/staff/mark', [AttendanceController::class, 'staffMark'])->name('staff.mark');
            Route::post('/staff/mark', [AttendanceController::class, 'staffMark'])->name('staff.mark.store');
            Route::get('/staff/summary', [AttendanceController::class, 'staffSummary'])->name('staff.summary');
            Route::get('/analytics', [AttendanceController::class, 'analytics'])->name('analytics');
            Route::get('/holidays', [AttendanceController::class, 'holidays'])->name('holidays');
            Route::post('/holidays', [AttendanceController::class, 'storeHoliday'])->name('holidays.store');
            Route::delete('/holidays/{holiday}', [AttendanceController::class, 'destroyHoliday'])->name('holidays.destroy');

            // Alerts
            Route::prefix('alerts')->name('alerts.')->group(function () {
                Route::get('/', [AttendanceController::class, 'alerts'])->name('index');
                Route::patch('/{alert}/acknowledge', [AttendanceController::class, 'acknowledgeAlert'])->name('acknowledge');
                Route::post('/acknowledge-all', [AttendanceController::class, 'acknowledgeAllAlerts'])->name('acknowledge-all');
            });

            // Excuses
            Route::prefix('excuses')->name('excuses.')->group(function () {
                Route::get('/', [AttendanceExcuseController::class, 'index'])->name('index');
                Route::patch('/{excuse}/review', [AttendanceExcuseController::class, 'review'])->name('review');
                Route::delete('/{excuse}', [AttendanceExcuseController::class, 'destroy'])->name('destroy');
            });

            // Attendance certificate PDF
            Route::get('/certificate',
                [AttendanceCertificateController::class, 'download']
            )->name('certificate');
        });

        /* --- HOUSES --- */
        Route::prefix('houses')->name('houses.')->group(function () {
            Route::get('/', [HouseController::class, 'index'])->name('index');
            Route::get('/create', [HouseController::class, 'create'])->name('create');
            Route::post('/', [HouseController::class, 'store'])->name('store');
            Route::get('/{house}', [HouseController::class, 'show'])->name('show');
            Route::get('/{house}/edit', [HouseController::class, 'edit'])->name('edit');
            Route::put('/{house}', [HouseController::class, 'update'])->name('update');
            Route::delete('/{house}', [HouseController::class, 'destroy'])->name('destroy');
            Route::post('/reassign', [HouseController::class, 'reassign'])->name('reassign');
            Route::post('/unassign', [HouseController::class, 'unassign'])->name('unassign');
            Route::post('/bulk-transfer', [HouseController::class, 'bulkTransfer'])->name('bulk-transfer');
            Route::post('/sync-all-counts', [HouseController::class, 'syncAllCounts'])->name('sync-all');
            Route::get('/{house}/download/{fmt}', [HouseController::class, 'downloadList'])->name('download');
            Route::patch('/{house}/toggle-closed', [HouseController::class, 'toggleClosed'])->name('toggle-closed');
            Route::post('/{house}/sync-count', [HouseController::class, 'syncCount'])->name('sync-count');
            Route::post('/{house}/points', [HouseController::class, 'storePoint'])->name('points.store');
            Route::delete('/{house}/points/{point}', [HouseController::class, 'destroyPoint'])->name('points.destroy');
        });

        /* --- FINANCE --- */
        Route::prefix('finance')->name('finance.')->group(function () {
            Route::get('/', [FinanceController::class, 'index'])->name('index');
            Route::post('/income', [FinanceController::class, 'storePayment'])->name('income.store');
            Route::patch('/income/{payment}/void', [FinanceController::class, 'voidPayment'])->name('income.void');
            Route::patch('/income/bulk-void', [FinanceController::class, 'bulkVoid'])->name('income.bulk-void');
            Route::get('/receipt/{payment}', [FinanceController::class, 'serveReceipt'])->name('receipt');
            Route::post('/expense', [FinanceController::class, 'storeExpense'])->name('expense.store');
            Route::put('/expense/{expense}', [FinanceController::class, 'updateExpense'])->name('expense.update');
            Route::delete('/expense/{expense}', [FinanceController::class, 'destroyExpense'])->name('expense.destroy');
            Route::get('/categories', [FinanceController::class, 'categories'])->name('categories');
            Route::post('/categories', [FinanceController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [FinanceController::class, 'updateCategory'])->name('categories.update');
            Route::patch('/categories/{category}/toggle', [FinanceController::class, 'toggleCategory'])->name('categories.toggle');
            Route::delete('/categories/{category}', [FinanceController::class, 'destroyCategory'])->name('categories.destroy');
            Route::get('/reports', [FinanceController::class, 'reports'])->name('reports');
            Route::get('/activity-log', [FinanceController::class, 'activityLog'])->name('activity-log');
            Route::get('/activity-log/export/excel', [FinanceController::class, 'exportActivityExcel'])->name('activity-log.export.excel');
            Route::get('/activity-log/export/pdf', [FinanceController::class, 'exportActivityPdf'])->name('activity-log.export.pdf');
            Route::get('/export/excel', [FinanceController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [FinanceController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/expenses/excel', [FinanceController::class, 'exportExpensesExcel'])->name('export.expenses.excel');
            Route::get('/export/expenses/pdf', [FinanceController::class, 'exportExpensesPdf'])->name('export.expenses.pdf');
            Route::get('/fee-categories', [FinanceController::class, 'feeCategoryIndex'])->name('fee-categories');
            Route::post('/fee-categories', [FinanceController::class, 'storeFeeCategory'])->name('fee-categories.store');
            Route::put('/fee-categories/{feeCategory}', [FinanceController::class, 'updateFeeCategory'])->name('fee-categories.update');
            Route::patch('/fee-categories/{feeCategory}/toggle', [FinanceController::class, 'toggleFeeCategory'])->name('fee-categories.toggle');
            Route::delete('/fee-categories/{feeCategory}', [FinanceController::class, 'destroyFeeCategory'])->name('fee-categories.destroy');
            Route::get('/fee-schedules', [FinanceController::class, 'feeSchedules'])->name('fee-schedules');
            Route::post('/fee-schedules', [FinanceController::class, 'storeFeeSchedule'])->name('fee-schedules.store');
            Route::put('/fee-schedules/{schedule}', [FinanceController::class, 'updateFeeSchedule'])->name('fee-schedules.update');
            Route::delete('/fee-schedules/{schedule}', [FinanceController::class, 'destroyFeeSchedule'])->name('fee-schedules.destroy');
            Route::post('/fee-schedules/copy', [FinanceController::class, 'copyFeeSchedule'])->name('fee-schedules.copy');
            Route::get('/student-ledger', [FinanceController::class, 'studentLedger'])->name('student-ledger');

            // Budget vs. actual
            Route::get('/budgets', [FinanceController::class, 'budgets'])->name('budgets');
            Route::get('/budgets/create', [FinanceController::class, 'createBudget'])->name('budgets.create');
            Route::post('/budgets', [FinanceController::class, 'storeBudget'])->name('budgets.store');
            Route::get('/budgets/{budget}', [FinanceController::class, 'budgetDetail'])->name('budgets.show');
            Route::patch('/budgets/{budget}/activate', [FinanceController::class, 'activateBudget'])->name('budgets.activate');
            Route::patch('/budgets/{budget}/close', [FinanceController::class, 'closeBudget'])->name('budgets.close');
            Route::delete('/budgets/{budget}', [FinanceController::class, 'destroyBudget'])->name('budgets.destroy');

            // EMIS export
            Route::get('/emis', [FinanceController::class, 'emis'])->name('emis');
            Route::post('/emis/export', [FinanceController::class, 'emisExport'])->name('emis.export');

            // Payment plans — static sub-paths MUST come before {plan} wildcard
            Route::get('/payment-plans', [FinanceController::class, 'plans'])->name('plans');
            Route::get('/payment-plans/create', [FinanceController::class, 'createPlan'])->name('plan.create');
            Route::post('/payment-plans', [FinanceController::class, 'storePlan'])->name('plan.store');
            Route::get('/payment-plans/suggest-total', [FinanceController::class, 'suggestPlanTotal'])->name('plan.suggest-total');
            Route::post('/payment-plans/preview-split', [FinanceController::class, 'previewAutoSplit'])->name('plan.preview-split');
            Route::get('/payment-plans/student-active', [FinanceController::class, 'studentActivePlan'])->name('plan.student-active');
            Route::get('/payment-plans/{plan}', [FinanceController::class, 'planDetail'])->name('plan');
            Route::post('/payment-plans/{tranche}/pay', [FinanceController::class, 'payTranche'])->name('plan.pay-tranche');
            Route::post('/payment-plans/{tranche}/waive', [FinanceController::class, 'waiveTranche'])->name('plan.waive-tranche');
            Route::post('/payment-plans/{plan}/cancel', [FinanceController::class, 'cancelPlan'])->name('plan.cancel');
        });

        /* --- STAFF --- */
        Route::prefix('staff')->name('staff.')->group(function () {
            Route::get('/', [StaffController::class, 'index'])->name('index');
            Route::get('/teaching-load', [StaffController::class, 'teachingLoad'])->name('teaching-load');
            Route::get('/create', [StaffController::class, 'create'])->name('create');
            Route::post('/', [StaffController::class, 'store'])->name('store');

            // Leave — must be BEFORE /{staff} wildcard to avoid conflict
            Route::prefix('leave')->name('leave.')->group(function () {
                Route::get('/', [LeaveController::class, 'index'])->name('index');
                Route::post('/apply', [LeaveController::class, 'apply'])->name('apply');
                Route::patch('/{application}/approve', [LeaveController::class, 'approve'])->name('approve');
                Route::patch('/{application}/reject', [LeaveController::class, 'reject'])->name('reject');
            });

            Route::get('/export', [StaffController::class, 'export'])->name('export');
            Route::get('/import', [StaffController::class, 'importPage'])->name('import');
            Route::get('/import/template', [StaffController::class, 'importTemplate'])->name('import.template');
            Route::post('/import', [StaffController::class, 'import'])->name('import.store');
            Route::get('/{staff}/photo', [StaffController::class, 'photo'])->name('photo');

            // Wildcard routes AFTER named sub-paths
            Route::get('/{staff}', [StaffController::class, 'show'])->name('show');
            Route::get('/{staff}/edit', [StaffController::class, 'edit'])->name('edit');
            Route::put('/{staff}', [StaffController::class, 'update'])->name('update');
            Route::patch('/{staff}/toggle', [StaffController::class, 'toggleStatus'])->name('toggle-status');
            Route::delete('/{staff}', [StaffController::class, 'destroy'])->name('destroy');
        });

        /* --- LIBRARY --- */
        Route::prefix('library')->name('library.')->group(function () {
            Route::get('/', [LibraryController::class, 'index'])->name('index');
            Route::get('/export/excel', [LibraryController::class, 'exportExcel'])->name('export.excel');
            Route::get('/books', [LibraryController::class, 'books'])->name('books');
            Route::post('/books', [LibraryController::class, 'storeBook'])->name('books.store');
            Route::get('/issue', [LibraryController::class, 'issueForm'])->name('issue');
            Route::post('/borrow', [LibraryController::class, 'borrow'])->name('borrow')->middleware('throttle:60,1');
            Route::get('/check-eligibility', [LibraryController::class, 'checkEligibility'])->name('check-eligibility');
            Route::get('/return', [LibraryController::class, 'returnForm'])->name('return-form');
            Route::get('/return/lookup-barcode', [LibraryController::class, 'lookupByBarcode'])->name('return.lookup-barcode');
            Route::get('/return/export', [LibraryController::class, 'exportReturnsLog'])->name('return.export');
            Route::patch('/{borrowing}/return', [LibraryController::class, 'returnBook'])->name('return')->middleware('throttle:60,1');
            Route::post('/return/bulk', [LibraryController::class, 'bulkReturnBooks'])->name('return.bulk')->middleware('throttle:30,1');
            Route::post('/{borrowing}/return/undo', [LibraryController::class, 'undoReturn'])->name('return.undo')->middleware('throttle:60,1');
            Route::post('/{borrowing}/renew', [LibraryController::class, 'renewBorrowing'])->name('renew')->middleware('throttle:60,1');
            Route::post('/{borrowing}/pay-fine', [LibraryController::class, 'payFine'])->name('pay-fine')->middleware('throttle:60,1');
            Route::post('/{borrowing}/waive-fine', [LibraryController::class, 'waiveFine'])->name('waive-fine')->middleware('throttle:60,1');
            Route::post('/{borrowing}/reverse-fine', [LibraryController::class, 'reverseFinePayment'])->name('reverse-fine')->middleware('throttle:30,1');
            Route::get('/{borrowing}/fine-receipt', [LibraryController::class, 'fineReceipt'])->name('fine-receipt');
            // Lending desk: scan ID cards and book labels
            Route::get('/desk', [\App\Http\Controllers\Admin\LibraryDeskController::class, 'index'])->name('desk');
            Route::get('/desk/search', [\App\Http\Controllers\Admin\LibraryDeskController::class, 'search'])->name('desk.search');
            Route::get('/desk/borrower', [\App\Http\Controllers\Admin\LibraryDeskController::class, 'borrower'])->name('desk.borrower');
            Route::post('/desk/scan', [\App\Http\Controllers\Admin\LibraryDeskController::class, 'scan'])->name('desk.scan')->middleware('throttle:120,1');
            // Copies and barcode labels
            Route::get('/books/isbn-check', [\App\Http\Controllers\Admin\LibraryCopiesController::class, 'isbnCheck'])->name('books.isbn-check');
            Route::get('/books/labels', [\App\Http\Controllers\Admin\LibraryCopiesController::class, 'labels'])->name('books.labels');
            Route::post('/books/labels/printed', [\App\Http\Controllers\Admin\LibraryCopiesController::class, 'markLabelled'])->name('books.labels.printed');
            Route::get('/books/{book}/copies', [\App\Http\Controllers\Admin\LibraryCopiesController::class, 'index'])->name('books.copies');
            Route::post('/books/{book}/copies', [\App\Http\Controllers\Admin\LibraryCopiesController::class, 'store'])->name('books.copies.store');
            Route::put('/copies/{copy}', [\App\Http\Controllers\Admin\LibraryCopiesController::class, 'update'])->name('copies.update');
            // Clearance before a student leaves
            Route::get('/clearance', [\App\Http\Controllers\Admin\LibraryClearanceController::class, 'index'])->name('clearance');
            Route::get('/clearance/print', [\App\Http\Controllers\Admin\LibraryClearanceController::class, 'print'])->name('clearance.print');
            Route::put('/books/{book}', [LibraryController::class, 'updateBook'])->name('books.update');
            Route::delete('/books/{book}', [LibraryController::class, 'destroyBook'])->name('books.destroy');
            Route::post('/books/bulk-delete', [LibraryController::class, 'bulkDestroyBooks'])->name('books.bulk-delete');
            Route::post('/books/bulk-category', [LibraryController::class, 'bulkUpdateBooksCategory'])->name('books.bulk-category');
            Route::post('/books/import/preview', [LibraryController::class, 'previewImportBooks'])->name('books.import.preview');
            Route::post('/books/import/confirm', [LibraryController::class, 'confirmImportBooks'])->name('books.import.confirm');
            Route::get('/books/import-template', [LibraryController::class, 'downloadBooksTemplate'])->name('books.import-template');
            Route::get('/books/{book}/history', [LibraryController::class, 'bookHistory'])->name('books.history');
            Route::get('/books/{book}/edit-data', [LibraryController::class, 'bookEditData'])->name('books.edit-data');
            Route::post('/categories', [LibraryController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [LibraryController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [LibraryController::class, 'destroyCategory'])->name('categories.destroy');
            Route::get('/overdue', [LibraryController::class, 'overdueList'])->name('overdue');
            Route::post('/overdue/notify', [LibraryController::class, 'sendOverdueNotifications'])->name('overdue.notify');
            Route::get('/overdue/export', [LibraryController::class, 'exportOverdueList'])->name('overdue.export');
            Route::get('/student/{student}/history', [LibraryController::class, 'studentHistory'])->name('student-history');
            Route::get('/fines', [LibraryController::class, 'finesReport'])->name('fines');
            Route::get('/fines/export', [LibraryController::class, 'exportFines'])->name('fines.export');
            Route::get('/settings', [LibraryController::class, 'settings'])->name('settings');
            Route::post('/settings', [LibraryController::class, 'updateSettings'])->name('settings.update');
            Route::get('/search-students', [LibraryController::class, 'searchStudents'])->name('search-students');
            Route::get('/reservations', [LibraryController::class, 'reservations'])->name('reservations');
            Route::post('/reservations', [LibraryController::class, 'storeReservation'])->name('reservations.store');
            Route::post('/reservations/{reservation}/cancel', [LibraryController::class, 'cancelReservation'])->name('reservations.cancel');
            Route::post('/reservations/{reservation}/fulfill', [LibraryController::class, 'fulfillReservation'])->name('reservations.fulfill');
            Route::get('/bulk-issue', [LibraryController::class, 'bulkIssueForm'])->name('bulk-issue');
            Route::post('/bulk-issue/preview', [LibraryController::class, 'previewBulkIssue'])->name('bulk-issue.preview');
            Route::post('/bulk-issue', [LibraryController::class, 'bulkIssue'])->name('bulk-issue.store');
            Route::get('/analytics', [LibraryController::class, 'analytics'])->name('analytics');
            Route::get('/accession-register', [LibraryController::class, 'accessionRegister'])->name('accession-register');
            Route::get('/accession-register/export', [LibraryController::class, 'exportAccessionPdf'])->name('accession-register.export');
            Route::get('/accession-register/export-excel', [LibraryController::class, 'exportAccessionExcel'])->name('accession-register.export-excel');
            Route::get('/stock-audits', [LibraryController::class, 'stockAudits'])->name('stock-audits');
            Route::post('/stock-audits/start', [LibraryController::class, 'startStockAudit'])->name('stock-audits.start');
            Route::get('/stock-audits/{audit}', [LibraryController::class, 'showStockAudit'])->name('stock-audits.show');
            Route::post('/stock-audits/{audit}/cancel', [LibraryController::class, 'cancelStockAudit'])->name('stock-audits.cancel');
            Route::post('/stock-audits/{audit}/complete', [LibraryController::class, 'completeStockAudit'])->name('stock-audits.complete');
            Route::post('/stock-audits/{audit}/mark-remaining-good', [LibraryController::class, 'markRemainingStockAuditItemsGood'])->name('stock-audits.mark-remaining-good');
            Route::post('/stock-audits/{audit}/apply-adjustments', [LibraryController::class, 'applyStockAuditAdjustments'])->name('stock-audits.apply-adjustments');
            Route::get('/stock-audits/{audit}/export', [LibraryController::class, 'exportStockAudit'])->name('stock-audits.export');
            Route::put('/stock-audits/{audit}/notes', [LibraryController::class, 'updateStockAuditNotes'])->name('stock-audits.notes');
            Route::put('/stock-audit-items/{item}', [LibraryController::class, 'updateStockAuditItem'])->name('stock-audit-items.update');
            Route::get('/budget', [LibraryController::class, 'budget'])->name('budget');
            Route::post('/budget', [LibraryController::class, 'storeBudget'])->name('budget.store');
            Route::put('/budget/{budget}', [LibraryController::class, 'updateBudget'])->name('budget.update');
            Route::delete('/budget/{budget}', [LibraryController::class, 'destroyBudget'])->name('budget.destroy');
            Route::get('/student/{student}/certificate', [LibraryController::class, 'readingCertificate'])->name('reading-certificate');
        });

        /* --- INVENTORY --- */
        Route::prefix('inventory')->name('inventory.')->group(function () {
            Route::get('/', [InventoryController::class, 'index'])->name('index');
            Route::get('/export/excel', [InventoryController::class, 'exportExcel'])->name('export.excel');
            Route::post('/categories', [InventoryController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [InventoryController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [InventoryController::class, 'destroyCategory'])->name('categories.destroy');
            Route::post('/items', [InventoryController::class, 'storeItem'])->name('items.store');
            Route::put('/items/{item}', [InventoryController::class, 'updateItem'])->name('items.update');
            Route::delete('/items/{item}', [InventoryController::class, 'destroyItem'])->name('items.destroy');
            Route::post('/batches/{batch}/adjust', [InventoryController::class, 'adjustBatch'])->name('batches.adjust');
            Route::get('/items/lookup-sku', [InventoryController::class, 'lookupBySku'])->name('items.lookup-sku');
            Route::get('/recipients/search', [InventoryController::class, 'searchRecipients'])->name('recipients.search');
            Route::post('/batch', [InventoryController::class, 'receiveBatch'])->name('batch.store');
            Route::post('/issue', [InventoryController::class, 'issueStock'])->name('issue');
            Route::get('/bulk-issue', [InventoryController::class, 'bulkIssueForm'])->name('bulk-issue');
            Route::post('/bulk-issue/preview', [InventoryController::class, 'previewClassIssuance'])->name('bulk-issue.preview');
            Route::post('/bulk-issue', [InventoryController::class, 'bulkIssueToClass'])->name('bulk-issue.store');
            Route::get('/issuances', [InventoryController::class, 'issuances'])->name('issuances');
            Route::get('/issuances/export', [InventoryController::class, 'exportIssuances'])->name('issuances.export');
            Route::get('/low-stock', [InventoryController::class, 'lowStock'])->name('low-stock');
            Route::get('/low-stock/export', [InventoryController::class, 'exportLowStock'])->name('low-stock.export');
            Route::get('/expiry', [InventoryController::class, 'expiryReport'])->name('expiry');
            Route::get('/expiry/export', [InventoryController::class, 'exportExpiry'])->name('expiry.export');
            Route::get('/purchases', [InventoryController::class, 'purchases'])->name('purchases');
            Route::get('/purchases/export', [InventoryController::class, 'exportPurchases'])->name('purchases.export');

            Route::get('/vendors', [InventoryController::class, 'vendors'])->name('vendors');
            Route::post('/vendors', [InventoryController::class, 'storeVendor'])->name('vendors.store');
            Route::put('/vendors/{vendor}', [InventoryController::class, 'updateVendor'])->name('vendors.update');
            Route::delete('/vendors/{vendor}', [InventoryController::class, 'destroyVendor'])->name('vendors.destroy');
            Route::post('/vendors/{vendor}/toggle', [InventoryController::class, 'toggleVendor'])->name('vendors.toggle');

            Route::get('/reorder-requests', [InventoryController::class, 'reorderRequests'])->name('reorder-requests');
            Route::get('/reorder-requests/export', [InventoryController::class, 'exportReorderRequests'])->name('reorder-requests.export');
            Route::post('/reorder-requests', [InventoryController::class, 'storeReorderRequest'])->name('reorder-requests.store');
            Route::post('/reorder-requests/bulk-low-stock', [InventoryController::class, 'bulkReorderLowStock'])->name('reorder-requests.bulk-low-stock');
            Route::post('/reorder-requests/{reorderRequest}/approve', [InventoryController::class, 'approveReorderRequest'])->name('reorder-requests.approve');
            Route::post('/reorder-requests/{reorderRequest}/reject', [InventoryController::class, 'rejectReorderRequest'])->name('reorder-requests.reject');

            Route::get('/approvals', [InventoryController::class, 'approvals'])->name('approvals');
            Route::post('/issuances/bulk-approve', [InventoryController::class, 'bulkApproveIssuances'])->name('issuances.bulk-approve');
            Route::post('/issuances/{issuance}/approve', [InventoryController::class, 'approveIssuanceAction'])->name('issuances.approve');
            Route::post('/issuances/{issuance}/reject', [InventoryController::class, 'rejectIssuanceAction'])->name('issuances.reject');

            Route::get('/stock-audits', [InventoryController::class, 'stockAudits'])->name('stock-audits');
            Route::post('/stock-audits/start', [InventoryController::class, 'startStockAudit'])->name('stock-audits.start');
            Route::get('/stock-audits/{stockAudit}', [InventoryController::class, 'showStockAudit'])->name('stock-audits.show');
            Route::post('/stock-audits/{stockAudit}/cancel', [InventoryController::class, 'cancelStockAudit'])->name('stock-audits.cancel');
            Route::post('/stock-audits/{stockAudit}/complete', [InventoryController::class, 'completeStockAudit'])->name('stock-audits.complete');
            Route::post('/stock-audits/{stockAudit}/mark-remaining-good', [InventoryController::class, 'markRemainingStockAuditItemsGood'])->name('stock-audits.mark-remaining-good');
            Route::post('/stock-audits/{stockAudit}/apply-adjustments', [InventoryController::class, 'applyStockAuditAdjustments'])->name('stock-audits.apply-adjustments');
            Route::get('/stock-audits/{stockAudit}/export', [InventoryController::class, 'exportStockAudit'])->name('stock-audits.export');
            Route::put('/stock-audit-items/{item}', [InventoryController::class, 'updateStockAuditItem'])->name('stock-audit-items.update');

            Route::get('/budget', [InventoryController::class, 'budget'])->name('budget');
            Route::get('/budget/export', [InventoryController::class, 'exportBudget'])->name('budget.export');
            Route::post('/budget', [InventoryController::class, 'storeBudget'])->name('budget.store');
            Route::put('/budget/{budget}', [InventoryController::class, 'updateBudget'])->name('budget.update');
            Route::delete('/budget/{budget}', [InventoryController::class, 'destroyBudget'])->name('budget.destroy');

            Route::get('/analytics', [InventoryController::class, 'analytics'])->name('analytics');

            Route::get('/settings', [InventoryController::class, 'settings'])->name('settings');
            Route::post('/settings', [InventoryController::class, 'updateSettings'])->name('settings.update');
            Route::get('/settings/preview-impact', [InventoryController::class, 'previewSettingImpact'])->name('settings.preview-impact');

            Route::get('/{item}/batches', [InventoryController::class, 'batches'])->name('batches');
        });

        /* --- HEALTH --- */
        Route::prefix('health')->name('health.')->group(function () {
            Route::get('/', [HealthController::class, 'index'])->name('index');
            Route::get('/sick-bay', [HealthController::class, 'sickBayLog'])->name('sick-bay');
            Route::get('/analytics', [HealthController::class, 'analytics'])->name('analytics');
            Route::get('/records', [HealthController::class, 'recordsIndex'])->name('records');
            Route::get('/records/export/excel', [HealthController::class, 'recordsExportExcel'])->name('records.export.excel');
            Route::get('/export/excel', [HealthController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [HealthController::class, 'exportPdf'])->name('export.pdf');

            // Medication Stock
            Route::get('/stock', [HealthController::class, 'stockIndex'])->name('stock');
            Route::get('/stock/export/excel', [HealthController::class, 'stockExportExcel'])->name('stock.export.excel');
            Route::post('/stock', [HealthController::class, 'stockStore'])->name('stock.store');
            Route::patch('/stock/{medication}/adjust', [HealthController::class, 'stockAdjust'])->name('stock.adjust');
            Route::get('/stock/{medication}/history', [HealthController::class, 'stockHistory'])->name('stock.history');
            Route::post('/visits/{visit}/dispense', [HealthController::class, 'dispenseMedication'])->name('visit.dispense');

            // Incident Reports
            Route::get('/incidents', [HealthController::class, 'incidentIndex'])->name('incidents');
            Route::post('/incidents', [HealthController::class, 'incidentStore'])->name('incidents.store');
            Route::get('/incidents/{incident}', [HealthController::class, 'incidentShow'])->name('incidents.show');
            Route::patch('/incidents/{incident}', [HealthController::class, 'incidentUpdate'])->name('incidents.update');

            // Health Screenings
            Route::get('/screenings', [HealthController::class, 'screeningIndex'])->name('screenings');
            Route::post('/screenings', [HealthController::class, 'screeningStore'])->name('screenings.store');
            Route::get('/screenings/{screening}', [HealthController::class, 'screeningShow'])->name('screening.show');
            Route::post('/screenings/{screening}/results', [HealthController::class, 'screeningSaveResults'])->name('screening.results');
            Route::patch('/visits/{visit}/discharge', [HealthController::class, 'discharge'])->name('discharge');
            Route::put('/visits/{visit}', [HealthController::class, 'updateVisit'])->name('visit.update');
            Route::delete('/visits/{visit}', [HealthController::class, 'destroyVisit'])->name('visit.destroy');
            Route::get('/visits/{visit}/sick-note', [HealthController::class, 'sickNote'])->name('sick-note');
            Route::get('/visits/{visit}/attachment/{index}', [HealthController::class, 'viewAttachment'])->name('visit.attachment');
            Route::delete('/vaccinations/{vaccination}', [HealthController::class, 'destroyVaccination'])->name('vaccination.destroy');
            Route::get('/{student}/health-card', [HealthController::class, 'healthCard'])->name('health-card');
            Route::get('/{student}', [HealthController::class, 'show'])->name('show');
            Route::post('/{student}/record', [HealthController::class, 'storeRecord'])->name('record.store');
            Route::post('/{student}/visit', [HealthController::class, 'storeVisit'])->name('visit.store');
            Route::post('/{student}/vaccination', [HealthController::class, 'storeVaccination'])->name('vaccination.store');
        });

        /* --- TIMETABLE --- */
        Route::prefix('timetable')->name('timetable.')->group(function () {
            Route::get('/', [TimetableController::class, 'index'])->name('index');
            Route::get('/periods', [TimetableController::class, 'periods'])->name('periods');
            Route::post('/periods', [TimetableController::class, 'storePeriod'])->name('periods.store');
            Route::put('/periods/{period}', [TimetableController::class, 'updatePeriod'])->name('periods.update');
            Route::delete('/periods/{period}', [TimetableController::class, 'destroyPeriod'])->name('periods.destroy');
            Route::post('/periods/bulk', [TimetableController::class, 'bulkStorePeriods'])->name('periods.bulk-store');
            Route::post('/slots', [TimetableController::class, 'storeSlot'])->name('slots.store');
            Route::post('/slots/move', [TimetableController::class, 'moveSlot'])->name('slots.move');
            Route::delete('/slots/{slot}', [TimetableController::class, 'deleteSlot'])->name('slots.destroy');
            Route::post('/slots/swap', [TimetableController::class, 'swapSlots'])->name('slots.swap');

            // Rooms
            Route::get('/rooms', [TimetableController::class, 'rooms'])->name('rooms');
            Route::post('/rooms', [TimetableController::class, 'storeRoom'])->name('rooms.store');
            Route::delete('/rooms/{room}', [TimetableController::class, 'destroyRoom'])->name('rooms.destroy');

            // Subject requirements
            Route::get('/requirements', [TimetableController::class, 'requirements'])->name('requirements');
            Route::post('/requirements', [TimetableController::class, 'storeRequirement'])->name('requirements.store');
            Route::put('/requirements/{requirement}', [TimetableController::class, 'updateRequirement'])->name('requirements.update');
            Route::delete('/requirements/{requirement}', [TimetableController::class, 'destroyRequirement'])->name('requirements.destroy');

            // Auto-generate & copy
            Route::post('/auto-generate', [TimetableController::class, 'autoGenerate'])->name('auto-generate');
            Route::post('/copy', [TimetableController::class, 'copy'])->name('copy');

            // Teacher view
            Route::get('/teacher', [TimetableController::class, 'teacherView'])->name('teacher');

            // Substitutions
            Route::get('/substitutions', [TimetableController::class, 'substitutions'])->name('substitutions');
            Route::post('/substitutions', [TimetableController::class, 'storeSubstitution'])->name('substitutions.store');

            // Analytics
            Route::get('/analytics', [TimetableController::class, 'analytics'])->name('analytics');

            // Versions
            Route::post('/versions', [TimetableController::class, 'saveVersion'])->name('versions.store');
            Route::post('/versions/{version}/restore', [TimetableController::class, 'restoreVersion'])->name('versions.restore');

            // Exam Timetable
            Route::get('/exams', [TimetableController::class, 'examTimetable'])->name('exams');
            Route::post('/exams/schedule', [TimetableController::class, 'storeExamSchedule'])->name('exams.schedule.store');
            Route::post('/exams/slot', [TimetableController::class, 'storeExamSlot'])->name('exams.slot.store');
            Route::delete('/exams/slot/{examSlot}', [TimetableController::class, 'destroyExamSlot'])->name('exams.slot.destroy');
            Route::get('/exams/{schedule}/pdf', [TimetableController::class, 'exportExamPdf'])->name('exams.pdf');

            // Clash & Validation
            Route::get('/clash-report', [TimetableController::class, 'clashReport'])->name('clash-report');
            Route::get('/compare', [TimetableController::class, 'compareVersions'])->name('compare');

            // Bulk Print
            Route::get('/bulk-print', [TimetableController::class, 'bulkPrint'])->name('bulk-print');
            Route::post('/bulk-print', [TimetableController::class, 'bulkPrintGenerate'])->name('bulk-print.generate');

            // Cover Sheet
            Route::get('/cover-sheet/{substitution}', [TimetableController::class, 'coverSheet'])->name('cover-sheet');

            // Generate
            Route::get('/generate', [TimetableController::class, 'generatePage'])->name('generate');
            Route::post('/generate', [TimetableController::class, 'generateRun'])->name('generate.run');
            Route::get('/generate/status', [TimetableController::class, 'generateStatus'])->name('generate.status');

            // Teacher Assignments
            Route::get('/teacher-assignments', [TimetableController::class, 'teacherAssignments'])->name('teacher-assignments');
            Route::post('/teacher-assignments', [TimetableController::class, 'storeTeacherAssignment'])->name('teacher-assignments.store');
            Route::put('/teacher-assignments/{assignment}', [TimetableController::class, 'updateTeacherAssignment'])->name('teacher-assignments.update');
            Route::delete('/teacher-assignments/{assignment}', [TimetableController::class, 'destroyTeacherAssignment'])->name('teacher-assignments.destroy');
            Route::post('/teacher-capacity', [TimetableController::class, 'updateTeacherCapacity'])->name('teacher-capacity');
            Route::post('/teacher-availability', [TimetableController::class, 'updateTeacherAvailability'])->name('teacher-availability');
            Route::get('/class-subjects-for-teacher', [TimetableController::class, 'classSubjectsForTeacher'])->name('class-subjects-for-teacher');

            // AJAX
            Route::get('/available-teachers', [TimetableController::class, 'availableTeachers'])->name('available-teachers');
            Route::get('/check-conflict', [TimetableController::class, 'checkConflict'])->name('check-conflict');
            Route::get('/slots-for-sub', [TimetableController::class, 'slotsForSubstitution'])->name('slots-for-sub');
            Route::get('/subject-teacher', [TimetableController::class, 'subjectTeacher'])->name('subject-teacher');

            // Exports
            Route::get('/export/pdf', [TimetableController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/teacher-pdf', [TimetableController::class, 'exportTeacherPdf'])->name('export.teacher-pdf');
            Route::get('/export/master-pdf', [TimetableController::class, 'exportMasterPdf'])->name('export.master-pdf');
            Route::get('/export/ical', [TimetableController::class, 'exportIcal'])->name('export.ical');
        });

        /* --- LMS --- */
        Route::prefix('lms')->name('lms.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\LmsController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\Admin\LmsController::class, 'createCourse'])->name('create');
            Route::post('/courses', [App\Http\Controllers\Admin\LmsController::class, 'storeCourse'])->name('courses.store');
            Route::get('/courses/{course}', [App\Http\Controllers\Admin\LmsController::class, 'showCourse'])->name('course');
            Route::put('/courses/{course}', [App\Http\Controllers\Admin\LmsController::class, 'updateCourse'])->name('courses.update');
            Route::delete('/courses/{course}', [App\Http\Controllers\Admin\LmsController::class, 'destroyCourse'])->name('courses.destroy');
            Route::post('/courses/{course}/clone', [App\Http\Controllers\Admin\LmsController::class, 'cloneCourse'])->name('courses.clone');

            // Modules
            Route::post('/courses/{course}/modules', [App\Http\Controllers\Admin\LmsController::class, 'storeModule'])->name('modules.store');
            Route::put('/modules/{module}', [App\Http\Controllers\Admin\LmsController::class, 'updateModule'])->name('modules.update');
            Route::delete('/modules/{module}', [App\Http\Controllers\Admin\LmsController::class, 'destroyModule'])->name('modules.destroy');
            Route::post('/courses/{course}/modules/reorder', [App\Http\Controllers\Admin\LmsController::class, 'reorderModules'])->name('modules.reorder');
            Route::post('/modules/{module}/lessons/reorder', [App\Http\Controllers\Admin\LmsController::class, 'reorderLessons'])->name('lessons.reorder');

            // Lessons
            Route::get('/modules/{module}/lessons/create', [App\Http\Controllers\Admin\LmsController::class, 'createLesson'])->name('lessons.create');
            Route::post('/modules/{module}/lessons', [App\Http\Controllers\Admin\LmsController::class, 'storeLesson'])->name('lessons.store');
            Route::get('/lessons/{lesson}', [App\Http\Controllers\Admin\LmsController::class, 'showLesson'])->name('lessons.show');
            Route::put('/lessons/{lesson}', [App\Http\Controllers\Admin\LmsController::class, 'updateLesson'])->name('lessons.update');
            Route::delete('/lessons/{lesson}', [App\Http\Controllers\Admin\LmsController::class, 'destroyLesson'])->name('lessons.destroy');

            // Enrollments
            Route::get('/courses/{course}/enrollments', [App\Http\Controllers\Admin\LmsController::class, 'enrollments'])->name('enrollments');
            Route::post('/courses/{course}/enroll', [App\Http\Controllers\Admin\LmsController::class, 'enrollStudents'])->name('enroll');
            Route::post('/courses/{course}/enroll-all', [App\Http\Controllers\Admin\LmsController::class, 'enrollAll'])->name('enroll-all');

            // Assignments
            Route::get('/courses/{course}/assignments/create', [App\Http\Controllers\Admin\LmsController::class, 'createAssignment'])->name('assignments.create');
            Route::post('/courses/{course}/assignments', [App\Http\Controllers\Admin\LmsController::class, 'storeAssignment'])->name('assignments.store');
            Route::get('/assignments/{assignment}', [App\Http\Controllers\Admin\LmsController::class, 'showAssignment'])->name('assignments.show');
            Route::post('/submissions/{submission}/grade', [App\Http\Controllers\Admin\LmsController::class, 'gradeSubmission'])->name('submissions.grade');
            Route::post('/submissions/{submission}/return', [App\Http\Controllers\Admin\LmsController::class, 'returnSubmission'])->name('submissions.return');

            // Quizzes
            Route::get('/courses/{course}/quizzes/create', [App\Http\Controllers\Admin\LmsController::class, 'createQuiz'])->name('quizzes.create');
            Route::post('/courses/{course}/quizzes', [App\Http\Controllers\Admin\LmsController::class, 'storeQuiz'])->name('quizzes.store');
            Route::get('/quizzes/{quiz}', [App\Http\Controllers\Admin\LmsController::class, 'showQuiz'])->name('quiz');
            Route::post('/quizzes/{quiz}/questions', [App\Http\Controllers\Admin\LmsController::class, 'storeQuestion'])->name('questions.store');
            Route::delete('/questions/{question}', [App\Http\Controllers\Admin\LmsController::class, 'destroyQuestion'])->name('questions.destroy');
            Route::post('/quizzes/{quiz}/import-questions', [App\Http\Controllers\Admin\LmsController::class, 'importQuestions'])->name('questions.import');
            Route::get('/questions/template', [App\Http\Controllers\Admin\LmsController::class, 'downloadQuestionTemplate'])->name('questions.template');
            Route::post('/answers/{answer}/grade', [App\Http\Controllers\Admin\LmsController::class, 'gradeQuizAnswer'])->name('answers.grade');
            Route::post('/quizzes/{quiz}/publish', [App\Http\Controllers\Admin\LmsController::class, 'publishQuiz'])->name('quizzes.publish');
            Route::get('/quizzes/{quiz}/results', [App\Http\Controllers\Admin\LmsController::class, 'quizResults'])->name('quizzes.results');
            Route::post('/quizzes/{quiz}/sync-grades', [App\Http\Controllers\Admin\LmsController::class, 'syncQuizToGradebook'])->name('quizzes.sync-grades');

            // Discussions
            Route::get('/courses/{course}/discussions', [App\Http\Controllers\Admin\LmsController::class, 'discussions'])->name('discussions');
            Route::post('/courses/{course}/discussions', [App\Http\Controllers\Admin\LmsController::class, 'storeDiscussion'])->name('discussions.store');
            Route::get('/discussions/{discussion}', [App\Http\Controllers\Admin\LmsController::class, 'showDiscussion'])->name('discussions.show');
            Route::post('/discussions/{discussion}/replies', [App\Http\Controllers\Admin\LmsController::class, 'storeReply'])->name('discussions.replies.store');
            Route::post('/replies/{reply}/best', [App\Http\Controllers\Admin\LmsController::class, 'markBestAnswer'])->name('replies.best');
            Route::post('/discussions/{discussion}/pin', [App\Http\Controllers\Admin\LmsController::class, 'pinDiscussion'])->name('discussions.pin');
            Route::post('/discussions/{discussion}/lock', [App\Http\Controllers\Admin\LmsController::class, 'lockDiscussion'])->name('discussions.lock');

            // Announcements
            Route::post('/courses/{course}/announcements', [App\Http\Controllers\Admin\LmsController::class, 'storeAnnouncement'])->name('announcements.store');

            // Progress
            Route::get('/courses/{course}/progress', [App\Http\Controllers\Admin\LmsController::class, 'courseProgress'])->name('progress');

            // Calendar
            Route::get('/calendar', [App\Http\Controllers\Admin\LmsController::class, 'calendar'])->name('calendar');

            // Resources
            Route::get('/resources', [App\Http\Controllers\Admin\LmsController::class, 'resources'])->name('resources');
            Route::post('/resources', [App\Http\Controllers\Admin\LmsController::class, 'storeResource'])->name('resources.store');
            Route::get('/resources/{resource}/download', [App\Http\Controllers\Admin\LmsController::class, 'downloadResource'])->name('resources.download');
            Route::delete('/resources/{resource}', [App\Http\Controllers\Admin\LmsController::class, 'destroyResource'])->name('resources.destroy');

            // Analytics
            Route::get('/analytics', [App\Http\Controllers\Admin\LmsController::class, 'analytics'])->name('analytics');

            // Templates
            Route::get('/templates', [App\Http\Controllers\Admin\LmsController::class, 'templates'])->name('templates');
            Route::post('/templates', [App\Http\Controllers\Admin\LmsController::class, 'storeTemplate'])->name('templates.store');
            Route::delete('/templates/{template}', [App\Http\Controllers\Admin\LmsController::class, 'destroyTemplate'])->name('templates.destroy');

            // Copy to next term
            Route::post('/courses/{course}/copy-term', [App\Http\Controllers\Admin\LmsController::class, 'copyToNextTerm'])->name('courses.copy-term');

            // Live Classes
            Route::get('/courses/{course}/live', [App\Http\Controllers\Admin\LmsController::class, 'liveClasses'])->name('live-classes');
            Route::post('/courses/{course}/live', [App\Http\Controllers\Admin\LmsController::class, 'storeLiveClass'])->name('live-classes.store');
            Route::put('/live/{liveClass}', [App\Http\Controllers\Admin\LmsController::class, 'updateLiveClass'])->name('live-classes.update');
            Route::delete('/live/{liveClass}', [App\Http\Controllers\Admin\LmsController::class, 'destroyLiveClass'])->name('live-classes.destroy');

            // Completion Certificate
            Route::get('/enrollments/{enrollment}/certificate', [App\Http\Controllers\Admin\LmsController::class, 'completionCertificate'])->name('certificate');

            // Settings
            Route::get('/settings', [App\Http\Controllers\Admin\LmsController::class, 'settings'])->name('settings');
            Route::post('/settings', [App\Http\Controllers\Admin\LmsController::class, 'updateSettings'])->name('settings.update');
        });

        /* --- PTA --- */
        Route::prefix('pta')->name('pta.')->group(function () {
            Route::get('/', [PtaController::class, 'index'])->name('index');

            Route::get('/members', [PtaController::class, 'members'])->name('members');
            Route::post('/members', [PtaController::class, 'storeMember'])->name('members.store');
            Route::put('/members/{member}', [PtaController::class, 'updateMember'])->name('members.update');
            Route::delete('/members/{member}', [PtaController::class, 'destroyMember'])->name('members.destroy');
            Route::get('/members/export', [PtaController::class, 'exportMembers'])->name('members.export');
            Route::get('/members/search', [PtaController::class, 'searchMembers'])->name('members.search');
            Route::get('/members/{member}/profile', [PtaController::class, 'memberProfile'])->name('members.profile');

            Route::get('/settings', [PtaController::class, 'settings'])->name('settings');
            Route::put('/settings', [PtaController::class, 'saveSettings'])->name('settings.save');
            Route::get('/meetings', [PtaController::class, 'meetings'])->name('meetings');
            Route::get('/meetings/audience-preview', [PtaController::class, 'audiencePreview'])->name('meetings.audience-preview');
            Route::post('/meetings', [PtaController::class, 'storeMeeting'])->name('meetings.store');
            Route::get('/meetings/{meeting}', [PtaController::class, 'showMeeting'])->name('meetings.show');
            Route::put('/meetings/{meeting}', [PtaController::class, 'updateMeeting'])->name('meetings.update');
            Route::put('/meetings/{meeting}/audience', [PtaController::class, 'updateAudience'])->name('meetings.audience');
            Route::put('/meetings/{meeting}/details', [PtaController::class, 'updateDetails'])->name('meetings.details');
            // Attendance: smart list, gate check-in, projector, poster, live stats, exports
            Route::controller(\App\Http\Controllers\Admin\PtaAttendanceController::class)->prefix('/meetings/{meeting}')->name('meetings.')->group(function () {
                Route::get('/attendance', 'data')->name('attendance.data');
                Route::get('/attendance/stats', 'stats')->name('attendance.stats');
                Route::get('/attendance/insights', 'insights')->name('attendance.insights');
                Route::post('/attendance/code', 'checkInCode')->name('attendance.code');
                Route::post('/attendance/sync', 'sync')->name('attendance.sync');
                Route::post('/attendance/bulk', 'bulk')->name('attendance.bulk');
                Route::post('/attendance/bulk-undo', 'bulkUndo')->name('attendance.bulk-undo');
                Route::get('/attendance/outsiders', 'outsiders')->name('attendance.outsiders');
                Route::post('/attendance/walk-in', 'walkIn')->name('attendance.walk-in');
                Route::post('/attendance/{attendance}', 'checkIn')->name('attendance.check-in');
                Route::delete('/attendance/{attendance}', 'undo')->name('attendance.undo');
                Route::get('/checkin', 'checkinMode')->name('checkin');
                Route::get('/screen', 'screen')->name('screen');
                Route::get('/poster', 'poster')->name('poster');
                Route::get('/register', 'register')->name('register');
                Route::get('/export', 'export')->name('export');
                Route::put('/settings', 'settings')->name('settings');
                Route::post('/follow-up', 'followUp')->name('follow-up');
                Route::post('/ai', 'ai')->name('ai')->middleware('throttle:20,1');
            });
            Route::post('/meetings/{meeting}/resolutions', [PtaController::class, 'storeResolution'])->name('meetings.resolutions.store');

            // Dues: Finance, billing, payments, reminders, who owes and statements
            Route::controller(\App\Http\Controllers\Admin\PtaDuesController::class)->group(function () {
                Route::get('/finance', 'finance')->name('finance');
                Route::post('/dues', 'store')->name('dues.store');
                Route::delete('/dues/{due}', 'cancel')->name('dues.cancel');
                Route::get('/bulk-dues', 'bulk')->name('bulk-dues');
                Route::post('/bulk-dues', 'bulkGenerate')->name('bulk-dues.generate');
                Route::get('/bulk-dues/preview', 'bulkPreview')->name('bulk-dues.preview');
                Route::delete('/bulk-dues/{batch}', 'bulkCancel')->name('bulk-dues.cancel')->where('batch', '[0-9a-f-]{36}');
                Route::post('/dues-reminder', 'sendReminders')->name('dues.reminder');
                Route::post('/online-payments/{payment}/check', 'checkOnlinePayment')->name('online-payments.check')->middleware('throttle:20,1');
                Route::get('/pay-poster', 'payPoster')->name('pay-poster');
                Route::post('/pay-link', 'newPayLink')->name('pay-link');
                Route::get('/collections', 'collections')->name('collections');
                Route::get('/collections/export', 'collectionsExport')->name('collections.export');
                Route::get('/members/{member}/statement', 'statement')->name('members.statement');
            });
            // Payments at the office, receipts and reversals, instalment plans, the money log (managers and treasurers)
            Route::controller(\App\Http\Controllers\Admin\PtaPaymentsController::class)->group(function () {
                Route::post('/dues/{due}/pay', 'store')->name('dues.pay');
                Route::get('/payments', 'index')->name('payments');
                Route::get('/payments/export', 'export')->name('payments.export');
                Route::get('/payments/{payment}/receipt', 'receipt')->name('payments.receipt');
                Route::post('/payments/{payment}/reverse', 'reverse')->name('payments.reverse');
                Route::get('/money-log', 'log')->name('money-log');
                Route::get('/money-log/export', 'logExport')->name('money-log.export');
                Route::post('/members/{member}/instalments', 'planStore')->name('instalments.store');
                Route::delete('/instalments/{plan}', 'planCancel')->name('instalments.cancel');
            });
            // Parents who keep owing or keep missing meetings: list, CSV, printed letters
            Route::controller(\App\Http\Controllers\Admin\PtaFollowUpController::class)->group(function () {
                Route::get('/follow-ups', 'index')->name('follow-ups');
                Route::get('/follow-ups/export', 'export')->name('follow-ups.export');
                Route::post('/follow-ups/letters', 'letters')->name('follow-ups.letters');
            });
            // Meeting fines: charge, review and excuse, waive, cancel, report
            Route::controller(\App\Http\Controllers\Admin\PtaFinesController::class)->group(function () {
                Route::post('/meetings/{meeting}/fines', 'charge')->name('meetings.fines');
                Route::delete('/meetings/{meeting}/fines', 'cancel')->name('meetings.fines.cancel');
                Route::get('/meetings/{meeting}/fines/roster', 'roster')->name('meetings.fines.roster');
                Route::post('/meetings/{meeting}/fines/excuse/{attendance}', 'excuse')->name('meetings.fines.excuse');
                Route::delete('/meetings/{meeting}/fines/excuse/{attendance}', 'unexcuse')->name('meetings.fines.unexcuse');
                Route::delete('/dues/{due}/waive', 'waive')->name('dues.waive');
                Route::get('/fines', 'report')->name('fines.report');
                Route::get('/fines/export', 'reportExport')->name('fines.report.export');
            });
            Route::post('/expenses', [PtaController::class, 'storeExpense'])->name('expenses.store');

            Route::get('/projects', [PtaController::class, 'projects'])->name('projects');
            Route::post('/projects', [PtaController::class, 'storeProject'])->name('projects.store');
            Route::get('/projects/{project}', [PtaController::class, 'showProject'])->name('projects.show');
            Route::put('/projects/{project}', [PtaController::class, 'updateProject'])->name('projects.update');
            Route::post('/projects/{project}/updates', [PtaController::class, 'storeProjectUpdate'])->name('projects.updates.store');
            Route::post('/projects/{project}/committee', [PtaController::class, 'addCommitteeMember'])->name('projects.committee.store');
            Route::delete('/committee/{committee}', [PtaController::class, 'removeCommitteeMember'])->name('committee.destroy');

            // Phase 1: Bulk Dues

            // Phase 1: SMS
            Route::post('/meetings/{meeting}/reminder', [PtaController::class, 'sendMeetingReminder'])->name('meetings.reminder');
            Route::post('/meetings/{meeting}/notify-resolutions', [PtaController::class, 'sendResolutionNotification'])->name('meetings.notify-resolutions');

            // Phase 1: RSVP
            Route::post('/meetings/{meeting}/rsvp', [PtaController::class, 'updateRsvp'])->name('meetings.rsvp');

            // Phase 1: Donations
            Route::get('/donations', [PtaController::class, 'donations'])->name('donations');
            Route::post('/donations', [PtaController::class, 'storeDonation'])->name('donations.store');

            // Phase 1: Budget & Expense Approval
            Route::post('/budgets', [PtaController::class, 'storeBudget'])->name('budgets.store');
            Route::put('/budgets/{budget}/approve', [PtaController::class, 'approveBudget'])->name('budgets.approve');
            Route::put('/expenses/{expense}/approve', [PtaController::class, 'approveExpense'])->name('expenses.approve');

            // Phase 2: PDFs & Reports
            Route::get('/meetings/{meeting}/minutes-pdf', [PtaController::class, 'minutesPdf'])->name('meetings.minutes-pdf');
            Route::get('/annual-report', [PtaController::class, 'annualReport'])->name('annual-report');

            // Phase 2: Calendar
            Route::post('/meetings/{meeting}/sync-calendar', [PtaController::class, 'syncToCalendar'])->name('meetings.sync-calendar');
            Route::get('/meetings/{meeting}/ical', [PtaController::class, 'meetingIcal'])->name('meetings.ical');

            // Phase 3: Auto-Enrollment
            Route::post('/auto-enroll', [PtaController::class, 'autoEnroll'])->name('auto-enroll');
            Route::post('/deactivate-graduated', [PtaController::class, 'deactivateGraduated'])->name('deactivate-graduated');

            // Phase 3: Live Voting
            Route::post('/resolutions/{resolution}/create-vote', [PtaController::class, 'createResolutionVote'])->name('resolutions.create-vote');
            Route::post('/resolutions/{resolution}/sync-vote', [PtaController::class, 'syncVoteResults'])->name('resolutions.sync-vote');

            // Phase 3: Executive Election
            Route::post('/create-election', [PtaController::class, 'createElection'])->name('create-election');
            Route::post('/apply-election-results', [PtaController::class, 'applyElectionResults'])->name('apply-election-results');
        });

        /* --- TRANSPORT --- */
        Route::prefix('transport')->name('transport.')->group(function () {
            Route::get('/', [TransportController::class, 'index'])->name('index');
            Route::get('/export/excel', [TransportController::class, 'exportExcel'])->name('export.excel');
            Route::resource('routes', TransportRouteController::class)->except(['show']);
            Route::post('/allocate', [TransportController::class, 'allocate'])->name('allocate');
            Route::get('/unallocated', [TransportController::class, 'unallocated'])->name('unallocated');
        });

        /* --- ELECTIONS --- */
        Route::prefix('elections')->name('elections.')->group(function () {
            Route::get('/', [VotingController::class, 'index'])->name('index');
            Route::get('/create', [VotingController::class, 'create'])->name('create');
            Route::post('/', [VotingController::class, 'store'])->name('store');
            // Standalone section pages — must come before /{vote} wildcard
            Route::get('/positions', [VotingController::class, 'standalonePositions'])->name('positions');
            Route::get('/candidates', [VotingController::class, 'standaloneCandidates'])->name('candidates');
            Route::get('/declare', [VotingController::class, 'standaloneResults'])->name('declare');
            Route::get('/live', [VotingController::class, 'standaloneLiveDashboard'])->name('live');
            Route::get('/{vote}/live-data', [VotingController::class, 'liveDashboardData'])->name('live-data');

            Route::get('/{vote}', [VotingController::class, 'show'])->name('show');
            Route::get('/{vote}/edit', [VotingController::class, 'edit'])->name('edit');
            Route::put('/{vote}', [VotingController::class, 'update'])->name('update');
            Route::delete('/{vote}', [VotingController::class, 'destroy'])->name('destroy');
            Route::patch('/{vote}/toggle', [VotingController::class, 'toggleOpen'])->name('toggle');
            Route::patch('/{vote}/publish', [VotingController::class, 'publishResults'])->name('publish');
            Route::get('/{vote}/results', [VotingController::class, 'results'])->name('results');
            Route::get('/{vote}/positions', [VotingController::class, 'positionsPage'])->name('positions.index');
            Route::post('/{vote}/positions', [VotingController::class, 'storePosition'])->name('positions.store');
            Route::put('/positions/{position}', [VotingController::class, 'updatePosition'])->name('positions.update');
            Route::delete('/positions/{position}', [VotingController::class, 'destroyPosition'])->name('positions.destroy');
            Route::get('/{vote}/candidates', [VotingController::class, 'candidatesPage'])->name('candidates.index');
            Route::post('/positions/{position}/candidates', [VotingController::class, 'storeCandidate'])->name('candidates.store');
            Route::post('/positions/{position}/declare', [VotingController::class, 'declarePosition'])->name('positions.declare');
            Route::post('/positions/{position}/rerun', [VotingController::class, 'createRerun'])->name('positions.rerun');
            Route::get('/positions/{position}/results-pdf', [VotingController::class, 'positionResultsPdf'])->name('positions.results-pdf');
            Route::put('/candidates/{candidate}', [VotingController::class, 'updateCandidate'])->name('candidates.update');
            Route::delete('/candidates/{candidate}', [VotingController::class, 'destroyCandidate'])->name('candidates.destroy');
            Route::get('/candidates/{candidate}/voters', [VotingController::class, 'candidateVoters'])->name('candidates.voters');
            Route::get('/candidates/{candidate}/voters/excel', [VotingController::class, 'candidateVotersExcel'])->name('candidates.voters.excel');
            Route::get('/candidates/{candidate}/voters/pdf', [VotingController::class, 'candidateVotersPdf'])->name('candidates.voters.pdf');
            Route::post('/{vote}/import-candidates', [VotingController::class, 'importCandidates'])->name('candidates.import');
            Route::get('/{vote}/results-export', [VotingController::class, 'resultsExport'])->name('results.export');
            Route::get('/{vote}/results-pdf', [VotingController::class, 'resultsPdf'])->name('results-pdf');
            Route::get('/{vote}/audit-log', [VotingController::class, 'auditLog'])->name('audit-log');
            Route::post('/{vote}/clone', [VotingController::class, 'clone'])->name('clone');
            Route::get('/{vote}/cast-vote', [VotingController::class, 'showCastVote'])->name('cast-vote.show');
            Route::post('/{vote}/cast-vote', [VotingController::class, 'castVote'])->name('cast-vote.store');
        });

        /* --- DISCIPLINE --- */
        Route::prefix('discipline')->name('discipline.')->group(function () {
            Route::get('/', [DisciplineController::class, 'index'])->name('index');
            Route::get('/export/excel', [DisciplineController::class, 'exportExcel'])->name('export.excel');
            Route::get('/analytics', [DisciplineController::class, 'analytics'])->name('analytics');
            Route::post('/records', [DisciplineController::class, 'storeRecord'])->name('records.store');
            Route::put('/records/{record}', [DisciplineController::class, 'updateRecord'])->name('records.update');
            Route::delete('/records/{record}', [DisciplineController::class, 'destroyRecord'])->name('records.destroy');
            Route::patch('/records/{record}/status', [DisciplineController::class, 'updateStatus'])->name('records.status');
            Route::post('/records/{record}/notify', [DisciplineController::class, 'resendNotification'])->name('records.notify');
            Route::get('/records/{record}/letter', [DisciplineController::class, 'generateLetter'])->name('records.letter');
            Route::post('/rewards', [DisciplineController::class, 'storeReward'])->name('rewards.store');
            Route::get('/offenses', [DisciplineController::class, 'offenses'])->name('offenses');
            Route::post('/offenses', [DisciplineController::class, 'storeOffense'])->name('offenses.store');
            Route::put('/offenses/{offense}', [DisciplineController::class, 'updateOffense'])->name('offenses.update');
            Route::delete('/offenses/{offense}', [DisciplineController::class, 'destroyOffense'])->name('offenses.destroy');
            Route::patch('/offenses/{offense}/toggle', [DisciplineController::class, 'toggleOffense'])->name('offenses.toggle');
            Route::post('/offenses/bulk', [DisciplineController::class, 'bulkOffenseAction'])->name('offenses.bulk');
            Route::post('/bulk', [DisciplineController::class, 'bulkAction'])->name('bulk');
            Route::get('/student/{student}', [DisciplineController::class, 'studentHistory'])->name('student');
        });

        /* --- CERTIFICATES & TRANSCRIPTS --- */
        Route::prefix('certificates')->name('certificates.')->group(function () {
            Route::get('/', [CertificateController::class, 'index'])->name('index');
            Route::get('/students/search', [CertificateController::class, 'searchStudents'])->name('students.search');
            Route::post('/{student}/generate', [CertificateController::class, 'generate'])->name('generate');
            Route::post('/{request}/approve', [CertificateController::class, 'approve'])->name('approve');
            Route::post('/{id}/regenerate', [CertificateController::class, 'regenerate'])->name('regenerate');
            Route::post('/{id}/restore', [CertificateController::class, 'restore'])->name('restore');
            Route::delete('/{id}', [CertificateController::class, 'destroy'])->name('destroy');
            Route::get('/{transcript}/download', [CertificateController::class, 'download'])->name('download');
            Route::get('/{id}/preview', [CertificateController::class, 'preview'])->name('preview');
            Route::post('/bulk/regenerate', [CertificateController::class, 'bulkRegenerate'])->name('bulk.regenerate');
            Route::post('/bulk/revoke', [CertificateController::class, 'bulkRevoke'])->name('bulk.revoke');
            Route::post('/bulk/download', [CertificateController::class, 'bulkDownload'])->name('bulk.download');
        });

        /* --- ID CARDS --- */
        Route::prefix('id-cards')->name('idcards.')->group(function () {
            Route::get('/', [IdCardController::class, 'index'])->name('index');
            Route::get('/generate/{type}/{id}', [IdCardController::class, 'generate'])->name('generate');
            Route::post('/generate-bulk', [IdCardController::class, 'generateBulk'])->name('bulk');
            Route::get('/download', [IdCardController::class, 'download'])->name('download');
            Route::get('/search/students', [IdCardController::class, 'searchStudents'])->name('search.students');
            Route::get('/search/staff', [IdCardController::class, 'searchStaff'])->name('search.staff');
            Route::get('/bulk-status', [IdCardController::class, 'bulkStatus'])->name('bulk.status');
            Route::post('/bulk-cancel', [IdCardController::class, 'cancelBulk'])->name('bulk.cancel');
            Route::get('/count', [IdCardController::class, 'countStudents'])->name('count');
        });

        /* --- EVENTS --- */
        Route::prefix('events')->name('events.')->group(function () {
            Route::get('/', [EventController::class, 'index'])->name('index');
            Route::get('/create', [EventController::class, 'create'])->name('create');
            Route::post('/', [EventController::class, 'store'])->name('store');
            Route::get('/{event}/edit', [EventController::class, 'edit'])->name('edit');
            Route::put('/{event}', [EventController::class, 'update'])->name('update');
            Route::delete('/{event}', [EventController::class, 'destroy'])->name('destroy');
            Route::get('/{event}/export', [EventController::class, 'exportIcal'])->name('ical');
        });

        /* --- COMMUNICATION --- */
        Route::prefix('communication')->name('communication.')->group(function () {
            Route::get('/', [CommunicationController::class, 'index'])->name('index');
            Route::post('/sms/preview', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'preview'])->name('sms.preview')->middleware('throttle:60,1');
            Route::post('/sms/test', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'test'])->name('sms.test')->middleware('throttle:5,1');
            Route::post('/sms/campaigns', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'store'])->name('sms.campaigns.store')->middleware('throttle:10,1');
            Route::get('/sms/campaigns/{campaign}', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'show'])->name('sms.campaigns.show');
            Route::get('/sms/campaigns/{campaign}/status', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'status'])->name('sms.campaigns.status');
            Route::post('/sms/campaigns/{campaign}/resend', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'resend'])->name('sms.campaigns.resend')->middleware('throttle:10,1');
            Route::post('/sms/campaigns/{campaign}/approve', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'approve'])->name('sms.campaigns.approve');
            Route::post('/sms/campaigns/{campaign}/reject', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'reject'])->name('sms.campaigns.reject');
            Route::post('/sms/campaigns/{campaign}/cancel', [\App\Http\Controllers\Admin\SmsCampaignController::class, 'cancel'])->name('sms.campaigns.cancel');
            Route::get('/sms/opt-outs', [\App\Http\Controllers\Admin\SmsToolsController::class, 'optOuts'])->name('sms.opt-outs');
            Route::get('/sms/numbers-to-fix', [\App\Http\Controllers\Admin\SmsToolsController::class, 'numbersToFix'])->name('sms.numbers-to-fix');
            Route::post('/sms/numbers-to-fix/tidy', [\App\Http\Controllers\Admin\SmsToolsController::class, 'tidyNumbers'])->name('sms.numbers-to-fix.tidy');
            Route::patch('/sms/numbers-to-fix/{kind}/{id}', [\App\Http\Controllers\Admin\SmsToolsController::class, 'fixNumber'])
                ->whereIn('kind', ['guardian', 'student', 'staff'])->whereNumber('id')->name('sms.numbers-to-fix.update');
            Route::post('/sms/opt-outs', [\App\Http\Controllers\Admin\SmsToolsController::class, 'storeOptOut'])->name('sms.opt-outs.store');
            Route::delete('/sms/opt-outs/{optOut}', [\App\Http\Controllers\Admin\SmsToolsController::class, 'destroyOptOut'])->name('sms.opt-outs.destroy');
            Route::post('/sms/audiences', [\App\Http\Controllers\Admin\SmsToolsController::class, 'storeAudience'])->name('sms.audiences.store');
            Route::delete('/sms/audiences/{audience}', [\App\Http\Controllers\Admin\SmsToolsController::class, 'destroyAudience'])->name('sms.audiences.destroy');
            Route::post('/sms/ai', [\App\Http\Controllers\Admin\SmsToolsController::class, 'rewrite'])->name('sms.ai')->middleware('throttle:20,1');
            Route::resource('announcements', AnnouncementController::class);
            Route::post('announcements/{announcement}/duplicate', [AnnouncementController::class, 'duplicate'])->name('announcements.duplicate');
            Route::get('/sms-log', [CommunicationController::class, 'smsLog'])->name('sms-log');
            Route::get('/sms-log/export', [CommunicationController::class, 'exportSmsLog'])->name('sms-log.export');
            Route::get('/sms-templates', [CommunicationController::class, 'templates'])->name('sms-templates');
            Route::post('/sms-templates', [CommunicationController::class, 'storeTemplate'])->name('sms-templates.store');
            Route::put('/sms-templates/{template}', [CommunicationController::class, 'updateTemplate'])->name('sms-templates.update');
            Route::delete('/sms-templates/{template}', [CommunicationController::class, 'destroyTemplate'])->name('sms-templates.destroy');
            Route::get('/email-templates', [CommunicationController::class, 'emailTemplates'])->name('email-templates');
            Route::post('/email-templates', [CommunicationController::class, 'storeEmailTemplate'])->name('email-templates.store');
            Route::put('/email-templates/{template}', [CommunicationController::class, 'updateEmailTemplate'])->name('email-templates.update');
            Route::delete('/email-templates/{template}', [CommunicationController::class, 'destroyEmailTemplate'])->name('email-templates.destroy');
            Route::post('/email/bulk', [CommunicationController::class, 'sendBulkEmail'])->name('email.bulk');
            Route::post('/whatsapp/bulk', [CommunicationController::class, 'sendBulkWhatsapp'])->name('whatsapp.bulk');
            Route::get('/whatsapp-log', [CommunicationController::class, 'whatsappLog'])->name('whatsapp-log');
        });

        /* --- PEER TUTORING MODERATION --- */
        Route::prefix('tutoring')->name('tutoring.')->group(function () {
            Route::get('/', [TutoringModerationController::class, 'index'])->name('index');
            Route::patch('/{request}/close', [TutoringModerationController::class, 'close'])->name('close');
        });

        /* --- AWARDS --- */
        Route::prefix('awards')->name('awards.')->group(function () {
            Route::get('/', [AwardController::class, 'index'])->name('index');
            Route::post('/', [AwardController::class, 'store'])->name('store');
            Route::put('/{award}', [AwardController::class, 'update'])->name('update');
            Route::delete('/{award}', [AwardController::class, 'destroy'])->name('destroy');
            Route::post('/{award}/toggle-featured', [AwardController::class, 'toggleFeatured'])->name('toggle-featured');
        });

        /* --- ALUMNI --- */
        Route::prefix('alumni')->name('alumni.')->group(function () {
            Route::get('/', [AlumniOverviewController::class, 'index'])->name('overview');

            Route::prefix('directory')->name('directory.')->group(function () {
                Route::get('/', [AlumniDirectoryController::class, 'index'])->name('index');
                Route::get('/export/excel', [AlumniDirectoryController::class, 'exportExcel'])->name('export.excel');
                Route::get('/create', [AlumniDirectoryController::class, 'create'])->name('create');
                Route::post('/', [AlumniDirectoryController::class, 'store'])->name('store');
                Route::get('/{alumni}', [AlumniDirectoryController::class, 'show'])->name('show');
                Route::get('/{alumni}/edit', [AlumniDirectoryController::class, 'edit'])->name('edit');
                Route::get('/{alumni}/photo', [AlumniDirectoryController::class, 'photo'])->name('photo');
                Route::get('/{alumni}/merge', [AlumniDirectoryController::class, 'mergePreview'])->name('merge.preview');
                Route::post('/{alumni}/merge/{duplicate}', [AlumniDirectoryController::class, 'merge'])->name('merge');
                Route::put('/{alumni}', [AlumniDirectoryController::class, 'update'])->name('update');
                Route::delete('/{alumni}', [AlumniDirectoryController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('signups')->name('signups.')->group(function () {
                Route::get('/', [AlumniSignupAdminController::class, 'index'])->name('index');
                Route::post('/{alumni}/approve', [AlumniSignupAdminController::class, 'approve'])->name('approve');
                Route::post('/{alumni}/reject', [AlumniSignupAdminController::class, 'reject'])->name('reject');
            });

            Route::get('/import', [AlumniImportController::class, 'index'])->name('import.index');
            Route::get('/import/template', [AlumniImportController::class, 'template'])->name('import.template');
            Route::post('/import', [AlumniImportController::class, 'store'])->name('import.store')->middleware('throttle:10,1');
            Route::get('/analytics', [AlumniAnalyticsController::class, 'index'])->name('analytics');
            Route::get('/settings', [AlumniAssociationController::class, 'settings'])->name('settings');

            Route::prefix('communication')->name('communication.')->group(function () {
                Route::get('/', [AlumniCommunicationController::class, 'index'])->name('index');
                Route::post('/sms', [AlumniCommunicationController::class, 'send'])->name('send')->middleware('throttle:10,1');
                Route::post('/opt-outs', [AlumniCommunicationController::class, 'storeOptOut'])->name('opt-outs.store');
                Route::delete('/opt-outs/{optOut}', [AlumniCommunicationController::class, 'destroyOptOut'])->name('opt-outs.destroy');
            });

            Route::prefix('year-groups')->name('year-groups.')->group(function () {
                Route::get('/', [AlumniYearGroupController::class, 'index'])->name('index');
                Route::get('/{year}', [AlumniYearGroupController::class, 'show'])->name('show')->where('year', '\d{4}');
                Route::put('/{year}', [AlumniYearGroupController::class, 'update'])->name('update')->where('year', '\d{4}');
                Route::post('/{year}/leaders', [AlumniYearGroupController::class, 'storeLeader'])->name('leaders.store')->where('year', '\d{4}');
            });

            Route::prefix('association')->name('association.')->group(function () {
                Route::get('/', [AlumniAssociationController::class, 'index'])->name('index');
                Route::put('/settings', [AlumniAssociationController::class, 'updateSettings'])->name('settings');
                Route::post('/officers', [AlumniAssociationController::class, 'storeOfficer'])->name('officers.store');
                Route::post('/officers/{officer}/end', [AlumniAssociationController::class, 'endOfficer'])->name('officers.end');
                Route::delete('/officers/{officer}', [AlumniAssociationController::class, 'destroyOfficer'])->name('officers.destroy');
            });

            Route::prefix('fundraising')->name('fundraising.')->group(function () {
                Route::get('/', [AlumniFundraisingController::class, 'index'])->name('index');
                Route::get('/create', [AlumniFundraisingController::class, 'create'])->name('create');
                Route::post('/', [AlumniFundraisingController::class, 'store'])->name('store');
                Route::get('/{project}', [AlumniFundraisingController::class, 'show'])->name('show');
                Route::get('/{project}/edit', [AlumniFundraisingController::class, 'edit'])->name('edit');
                Route::put('/{project}', [AlumniFundraisingController::class, 'update'])->name('update');
                Route::delete('/{project}', [AlumniFundraisingController::class, 'destroy'])->name('destroy');
                Route::post('/{project}/donations', [AlumniFundraisingController::class, 'recordDonation'])->name('donations.store');
                Route::get('/{project}/donations.csv', [AlumniFundraisingController::class, 'exportDonations'])->name('donations.export');
            });

            Route::prefix('mentorship')->name('mentorship.')->group(function () {
                Route::get('/', [AlumniMentorshipAdminController::class, 'index'])->name('index');
                Route::post('/mentors/{mentor}/review', [AlumniMentorshipAdminController::class, 'review'])->name('review');
                Route::post('/requests/{mentorshipRequest}/close', [AlumniMentorshipAdminController::class, 'closeRequest'])->name('requests.close');
            });

            Route::prefix('opportunities')->name('opportunities.')->group(function () {
                Route::get('/', [AlumniOpportunityAdminController::class, 'index'])->name('index');
                Route::get('/create', [AlumniOpportunityAdminController::class, 'create'])->name('create');
                Route::post('/', [AlumniOpportunityAdminController::class, 'store'])->name('store');
                Route::get('/{opportunity}/edit', [AlumniOpportunityAdminController::class, 'edit'])->name('edit');
                Route::put('/{opportunity}', [AlumniOpportunityAdminController::class, 'update'])->name('update');
                Route::post('/{opportunity}/review', [AlumniOpportunityAdminController::class, 'review'])->name('review');
                Route::delete('/{opportunity}', [AlumniOpportunityAdminController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('dues')->name('dues.')->group(function () {
                Route::get('/', [AlumniDuesAdminController::class, 'index'])->name('index');
                Route::get('/create', [AlumniDuesAdminController::class, 'create'])->name('create');
                Route::post('/', [AlumniDuesAdminController::class, 'store'])->name('store');
                Route::get('/{due}', [AlumniDuesAdminController::class, 'show'])->name('show');
                Route::get('/{due}/edit', [AlumniDuesAdminController::class, 'edit'])->name('edit');
                Route::put('/{due}', [AlumniDuesAdminController::class, 'update'])->name('update');
                Route::delete('/{due}', [AlumniDuesAdminController::class, 'destroy'])->name('destroy');
                Route::post('/{due}/payments', [AlumniDuesAdminController::class, 'recordPayment'])->name('payments.store');
                Route::get('/{due}/owing.csv', [AlumniDuesAdminController::class, 'exportOwing'])->name('owing.export');
                Route::post('/{due}/remind', [AlumniDuesAdminController::class, 'remind'])->name('remind')->middleware('throttle:5,1');
            });
        });

        /* --- LETTERS --- */
        Route::prefix('letters')->name('letters.')->group(function () {
            // Index + AJAX utilities
            Route::get('/', [LetterController::class, 'index'])->name('index');
            Route::get('/kanban', [LetterController::class, 'kanban'])->name('kanban');
            Route::post('/bulk', [LetterController::class, 'bulk'])->name('bulk');
            Route::post('/classify', [LetterController::class, 'classify'])->name('classify');
            Route::get('/match-sender', [LetterController::class, 'matchSender'])->name('match-sender');
            Route::get('/check-duplicate', [LetterController::class, 'checkDuplicate'])->name('check-duplicate');

            // Templates
            Route::prefix('templates')->name('templates.')->group(function () {
                Route::get('/', [LetterTemplateController::class, 'index'])->name('index');
                Route::post('/', [LetterTemplateController::class, 'store'])->name('store');
                Route::put('/{template}', [LetterTemplateController::class, 'update'])->name('update');
                Route::delete('/{template}', [LetterTemplateController::class, 'destroy'])->name('destroy');
                Route::get('/{template}/render', [LetterTemplateController::class, 'render'])->name('render');
                Route::get('/suggestions', [LetterTemplateController::class, 'suggestions'])->name('suggestions');
            });

            // Analytics
            Route::get('/analytics', [LetterAnalyticsController::class, 'index'])->name('analytics');
            Route::get('/analytics/export', [LetterAnalyticsController::class, 'export'])->name('analytics.export');

            // Settings
            Route::get('/settings', [\App\Http\Controllers\Admin\LetterSettingsController::class, 'index'])->name('settings');
            Route::put('/settings', [\App\Http\Controllers\Admin\LetterSettingsController::class, 'update'])->name('settings.update');

            // CRUD
            Route::get('/create', [LetterController::class, 'create'])->name('create');
            Route::post('/', [LetterController::class, 'store'])->name('store');
            Route::get('/{letter}', [LetterController::class, 'show'])->name('show');
            Route::get('/{letter}/edit', [LetterController::class, 'edit'])->name('edit');
            Route::put('/{letter}', [LetterController::class, 'update'])->name('update');
            Route::patch('/{letter}/status', [LetterController::class, 'updateStatus'])->name('status');

            // Watchers
            Route::post('/{letter}/watchers', [LetterController::class, 'addWatcher'])->name('watcher.add');
            Route::delete('/{letter}/watchers/{watcher}', [LetterController::class, 'removeWatcher'])->name('watcher.remove');

            // Reply PDF
            Route::post('/{letter}/reply-pdf', [LetterController::class, 'generateReplyPdf'])->name('reply-pdf');
            Route::get('/{letter}/reply-pdf/download', [LetterController::class, 'downloadReplyPdf'])->name('reply-pdf.download');

            // Attachments
            Route::get('/attachment/{attachment}', [LetterController::class, 'serveAttachment'])->name('attachment.serve');

            // Comments
            Route::post('/{letter}/comments', [LetterCommentController::class, 'store'])->name('comments.store');
            Route::delete('/{letter}/comments/{comment}', [LetterCommentController::class, 'destroy'])->name('comments.destroy');
        });

        /* --- FORCED PASSWORD CHANGE --- */
        Route::get('/change-password', [UserManagementController::class, 'changePassword'])->name('password.change');
        Route::post('/change-password', [UserManagementController::class, 'updatePassword'])->name('password.update');

        /* --- USER MANAGEMENT --- */
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserManagementController::class, 'index'])->name('index');
            Route::get('/create', [UserManagementController::class, 'create'])->name('create');
            Route::get('/check-availability', [UserManagementController::class, 'checkAvailability'])->name('check-availability');
            Route::post('/', [UserManagementController::class, 'store'])->name('store');
            Route::get('/{user}', [UserManagementController::class, 'show'])->name('show');
            Route::get('/{user}/edit', [UserManagementController::class, 'edit'])->name('edit');
            Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
            Route::patch('/{user}/toggle', [UserManagementController::class, 'toggleActive'])->name('toggle');
            Route::post('/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('reset-password');
            Route::post('/{user}/assign-roles', [UserManagementController::class, 'assignRoles'])->name('assign-roles');
            Route::post('/{user}/impersonate', [UserManagementController::class, 'impersonate'])->name('impersonate');
            Route::post('/stop-impersonate', [UserManagementController::class, 'stopImpersonate'])->name('stop-impersonate');
            Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('destroy');
            Route::get('/export/csv', [UserManagementController::class, 'exportCsv'])->name('export.csv');
        });

        /* --- ROLE MANAGEMENT --- */
        Route::prefix('roles')->name('roles.')->group(function () {
            Route::get('/', [RoleManagementController::class, 'index'])->name('index');
            Route::get('/create', [RoleManagementController::class, 'create'])->name('create');
            Route::post('/', [RoleManagementController::class, 'store'])->name('store');
            Route::get('/{role}', [RoleManagementController::class, 'show'])->name('show');
            Route::put('/{role}/permissions', [RoleManagementController::class, 'updatePermissions'])->name('permissions');
            Route::delete('/{role}', [RoleManagementController::class, 'destroy'])->name('destroy');
        });

        /* --- SETTINGS --- */
        Route::prefix('settings')->name('settings.')->group(function () {
            // School Settings
            Route::get('/', [SettingsController::class, 'index'])->name('index');
            Route::post('/school', [SettingsController::class, 'updateSchool'])->name('school');
            Route::post('/document-labels', [SettingsController::class, 'updateDocumentLabels'])->name('document-labels');

            // Admission Settings
            Route::get('/admission', [SettingsController::class, 'admissionSettings'])->name('admission');
            Route::post('/admission-config', [SettingsController::class, 'updateAdmissionConfig'])->name('admission-config');
            Route::post('/letter-template', [SettingsController::class, 'saveLetterTemplate'])->name('letter');
            Route::get('/letter-template/preview', [SettingsController::class, 'previewLetter'])->name('letter.preview');
            Route::get('/letter-template/preview/{student}', [SettingsController::class, 'previewLetter'])->name('letter.preview.student');
            Route::post('/documents', [SettingsController::class, 'updateDocumentTypes'])->name('documents');
            Route::delete('/document-types/{documentType}', [SettingsController::class, 'deleteDocumentType'])->name('document-type.delete');
            Route::get('/prospectus/{prospectus}/serve', [SettingsController::class, 'serveProspectus'])->name('prospectus.serve');

            // Integrations
            Route::get('/integrations', [SettingsController::class, 'integrationsSettings'])->name('integrations');
            Route::post('/sms', [SettingsController::class, 'updateSms'])->name('sms');
            Route::post('/payment-gateway', [SettingsController::class, 'updatePaymentGateway'])->name('payment-gateway');
            Route::post('/whatsapp', [SettingsController::class, 'updateWhatsapp'])->name('whatsapp');
            Route::post('/birthday', [SettingsController::class, 'updateBirthdaySettings'])->name('birthday');

            // Grading Settings
            Route::get('/grading', [SettingsController::class, 'gradingSettings'])->name('grading');
            Route::post('/grading', [SettingsController::class, 'updateGradingSettings'])->name('grading.update');
            Route::post('/remark-templates', [SettingsController::class, 'storeRemarkTemplate'])->name('remark-templates.store');
            Route::delete('/remark-templates/{remarkTemplate}', [SettingsController::class, 'destroyRemarkTemplate'])->name('remark-templates.destroy');

            // General Config
            Route::get('/general', [SettingsController::class, 'generalConfig'])->name('general');
            Route::post('/general', [SettingsController::class, 'updateGeneralConfig'])->name('general.update');

            // Notification Preferences
            Route::get('/notifications', [SettingsController::class, 'notificationSettings'])->name('notifications');
            Route::post('/notifications', [SettingsController::class, 'updateNotificationSettings'])->name('notifications.update');

            // Legacy — kept for any queued/cached requests
            Route::post('/downloads', [SettingsController::class, 'updateDownloads'])->name('downloads');
        });

        /* --- EXEAT MANAGEMENT --- */
        Route::prefix('exeat')->name('exeat.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\ExeatController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\Admin\ExeatController::class, 'create'])->name('create');
            Route::post('/', [App\Http\Controllers\Admin\ExeatController::class, 'store'])->name('store');
            Route::get('/{exeat}', [App\Http\Controllers\Admin\ExeatController::class, 'show'])->name('show');
            Route::post('/{exeat}/approve', [App\Http\Controllers\Admin\ExeatController::class, 'approve'])->name('approve');
            Route::post('/{exeat}/deny', [App\Http\Controllers\Admin\ExeatController::class, 'deny'])->name('deny');
            Route::post('/{exeat}/mark-out', [App\Http\Controllers\Admin\ExeatController::class, 'markOut'])->name('mark-out');
            Route::post('/{exeat}/mark-returned', [App\Http\Controllers\Admin\ExeatController::class, 'markReturned'])->name('mark-returned');
            Route::post('/bulk-approve', [App\Http\Controllers\Admin\ExeatController::class, 'bulkApprove'])->name('bulk-approve');
            Route::get('/search/students', [App\Http\Controllers\Admin\ExeatController::class, 'searchStudents'])->name('search-students');
        });

        /* --- VISITORS --- */
        Route::prefix('visitors')->name('visitors.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\VisitorController::class, 'index'])->name('index');
            Route::get('/{visitor}', [App\Http\Controllers\Admin\VisitorController::class, 'show'])->name('show');
            Route::post('/{visitor}/check-out', [App\Http\Controllers\Admin\VisitorController::class, 'checkOut'])->name('check-out');
            Route::get('/{visitor}/pass', [App\Http\Controllers\Admin\VisitorController::class, 'printPass'])->name('pass');
            Route::get('/search/host-staff', [App\Http\Controllers\Admin\VisitorController::class, 'searchHostStaff'])->name('search-host-staff');
        });

        /* --- BULK OPERATIONS --- */
        Route::prefix('bulk-operations')->name('bulk-ops.')->group(function () {
            Route::get('/', [BulkOperationsController::class, 'index'])->name('index');
            Route::post('/fee-waiver', [BulkOperationsController::class, 'bulkFeeWaiver'])->name('fee-waiver');
            Route::get('/search-students', [BulkOperationsController::class, 'searchStudents'])->name('search-students');
            Route::delete('/waiver/{waiver}', [BulkOperationsController::class, 'revokeWaiver'])->name('revoke-waiver');
        });

        /* --- REPORT BUILDER --- */
        Route::prefix('report-builder')->name('report-builder.')->group(function () {
            Route::get('/', [ReportBuilderController::class, 'index'])->name('index');
            Route::post('/generate', [ReportBuilderController::class, 'generate'])->name('generate');
        });

        /* --- PUSH NOTIFICATIONS --- */
        Route::post('/push/subscribe', [PushController::class, 'subscribe'])->name('push.subscribe');
        Route::post('/push/unsubscribe', [PushController::class, 'unsubscribe'])->name('push.unsubscribe');

        /* --- GLOBAL SEARCH --- */
        Route::get('/search', [SearchController::class, 'search'])->name('search');

        /* --- STUDENT PROMOTION --- */
        Route::prefix('promotion')->name('promotion.')->group(function () {
            Route::get('/', [PromotionController::class, 'index'])->name('index');
            Route::post('/preview', [PromotionController::class, 'preview'])->name('preview');
            Route::post('/execute', [PromotionController::class, 'execute'])->name('execute');
        });

        /* --- ACADEMIC CALENDAR --- */
        Route::prefix('calendar')->name('calendar.')->group(function () {
            Route::get('/', [CalendarController::class, 'index'])->name('index');
            Route::post('/events', [CalendarController::class, 'storeEvent'])->name('events.store');
            Route::put('/events/{event}', [CalendarController::class, 'updateEvent'])->name('events.update');
            Route::delete('/events/{event}', [CalendarController::class, 'destroyEvent'])->name('events.destroy');
            Route::get('/api', [CalendarController::class, 'apiEvents'])->name('api');
        });

        /* --- NOTIFICATIONS CENTER --- */
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::get('/latest', [NotificationController::class, 'latest'])->name('latest');
            Route::post('/{id}/read', [NotificationController::class, 'markRead'])->name('read');
            Route::post('/mark-all', [NotificationController::class, 'markAllRead'])->name('mark-all');
            Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('destroy');
            Route::post('/clear-all', [NotificationController::class, 'clearAll'])->name('clear-all');
        });

        /* --- AUDIT LOGS --- */
        Route::get('/audit-logs', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/login-history', [AuditController::class, 'loginHistory'])->name('audit.login-history');
    });

// ═══════════════════ ALUMNI PORTAL ═══════════════════
// Index numbers are unique per school only, so the school slug is part of every URL.
// SetKioskTenant resolves the tenant from the slug (also for logged-in alumni).
Route::prefix('alumni-portal/{school:slug}')
    ->name('alumni.')
    ->middleware('SetKioskTenant')
    ->group(function () {
        // SMS-code login
        Route::get('/login', [AlumniAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AlumniAuthController::class, 'sendCode'])->name('login.post')->middleware('throttle:5,1');
        Route::get('/login/verify', [AlumniAuthController::class, 'showVerify'])->name('verify');
        Route::post('/login/verify', [AlumniAuthController::class, 'verify'])->name('verify.post')->middleware('throttle:10,1');
        Route::post('/login/resend', [AlumniAuthController::class, 'resend'])->name('resend')->middleware('throttle:3,1');

        // Sign-up for alumni without an account (e.g. graduated before the system)
        Route::get('/signup', [AlumniSignupController::class, 'show'])->name('signup');
        Route::post('/signup', [AlumniSignupController::class, 'submit'])->name('signup.post')->middleware('throttle:5,10');
        Route::get('/signup/verify', [AlumniSignupController::class, 'showVerify'])->name('signup.verify');
        Route::post('/signup/verify', [AlumniSignupController::class, 'verify'])->name('signup.verify.post')->middleware('throttle:10,1');
        Route::get('/signup/pending', [AlumniSignupController::class, 'pending'])->name('signup.pending');

        // Paystack return — verified with Paystack, outside auth so a lost session still settles the payment
        Route::get('/dues/callback', [AlumniDuesController::class, 'callback'])->name('dues.callback');
        Route::get('/give/callback', [AlumniGivingController::class, 'callback'])->name('giving.callback');

        Route::middleware(['auth.alumni', CheckMaintenanceMode::class])->group(function () {
            Route::get('/', [AlumniPortalController::class, 'dashboard'])->name('dashboard');
            Route::get('/profile', [AlumniPortalController::class, 'profile'])->name('profile');
            Route::put('/profile', [AlumniPortalController::class, 'updateProfile'])->name('profile.update');
            Route::post('/profile/photo', [AlumniPortalController::class, 'updatePhoto'])->name('profile.photo')->middleware('throttle:10,10');
            Route::delete('/profile/photo', [AlumniPortalController::class, 'removePhoto'])->name('profile.photo.remove');
            Route::put('/profile/privacy', [AlumniPortalController::class, 'updatePrivacy'])->name('profile.privacy');
            Route::put('/profile/sms', [AlumniPortalController::class, 'updateSmsPreference'])->name('profile.sms');
            Route::post('/profile/education', [AlumniPortalController::class, 'storeEducation'])->name('profile.education.store');
            Route::delete('/profile/education/{education}', [AlumniPortalController::class, 'destroyEducation'])->name('profile.education.destroy');
            Route::post('/profile/removal', [AlumniPortalController::class, 'requestRemoval'])->name('profile.removal');
            Route::delete('/profile/removal', [AlumniPortalController::class, 'cancelRemoval'])->name('profile.removal.cancel');
            Route::get('/directory', [AlumniPortalController::class, 'directory'])->name('directory');
            Route::get('/year-group', [AlumniPortalController::class, 'yearGroup'])->name('year-group');
            Route::get('/dues', [AlumniDuesController::class, 'index'])->name('dues');
            Route::post('/dues/{due}/pay', [AlumniDuesController::class, 'pay'])->name('dues.pay')->middleware('throttle:10,1');
            Route::get('/dues/receipts/{payment}', [AlumniDuesController::class, 'receipt'])->name('dues.receipt');
            Route::get('/elections', [AlumniElectionController::class, 'index'])->name('elections');
            Route::get('/elections/{vote}', [AlumniElectionController::class, 'show'])->name('elections.show');
            Route::post('/elections/{vote}', [AlumniElectionController::class, 'cast'])->name('elections.cast')->middleware('throttle:10,1');
            Route::get('/elections/{vote}/results', [AlumniElectionController::class, 'results'])->name('elections.results');
            Route::get('/mentoring', [AlumniMentoringController::class, 'index'])->name('mentoring');
            Route::put('/mentoring', [AlumniMentoringController::class, 'save'])->name('mentoring.save');
            Route::post('/mentoring/requests/{mentorshipRequest}/respond', [AlumniMentoringController::class, 'respond'])->name('mentoring.respond');
            Route::post('/mentoring/requests/{mentorshipRequest}/end', [AlumniMentoringController::class, 'end'])->name('mentoring.end');
            Route::get('/opportunities', [AlumniOpportunityController::class, 'index'])->name('opportunities');
            Route::post('/opportunities', [AlumniOpportunityController::class, 'store'])->name('opportunities.store')->middleware('throttle:10,10');
            Route::delete('/opportunities/{opportunity}', [AlumniOpportunityController::class, 'destroy'])->name('opportunities.destroy');
            Route::get('/give', [AlumniGivingController::class, 'index'])->name('giving');
            Route::get('/give/{project}', [AlumniGivingController::class, 'show'])->name('giving.show');
            Route::post('/give/{project}', [AlumniGivingController::class, 'donate'])->name('giving.donate')->middleware('throttle:10,1');
            Route::get('/give/receipts/{donation}', [AlumniGivingController::class, 'receipt'])->name('giving.receipt');
            Route::get('/people/{person}/photo', [AlumniPortalController::class, 'photo'])->name('photo');
            Route::post('/profile/phone', [AlumniPortalController::class, 'requestPhoneChange'])->name('profile.phone')->middleware('throttle:3,10');
            Route::post('/profile/phone/confirm', [AlumniPortalController::class, 'confirmPhoneChange'])->name('profile.phone.confirm')->middleware('throttle:10,1');
            Route::post('/profile/phone/cancel', [AlumniPortalController::class, 'cancelPhoneChange'])->name('profile.phone.cancel');
            Route::post('/logout', [AlumniAuthController::class, 'logout'])->name('logout');
        });
    });

// ═══════════════════ PARENT PORTAL ═══════════════════
Route::prefix('parent-portal')->name('parent.')->group(function () {

    Route::middleware('guest:parent_portal')->group(function () {
        Route::get('/login', [App\Http\Controllers\Parent\AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [App\Http\Controllers\Parent\AuthController::class, 'login'])->name('login.post');
        // Phone + SMS code sign-in (email + password above stays available)
        Route::post('/login/code', [App\Http\Controllers\Parent\CodeLoginController::class, 'sendCode'])->name('login.code.send')->middleware('throttle:5,1');
        Route::get('/login/code/verify', [App\Http\Controllers\Parent\CodeLoginController::class, 'showVerify'])->name('login.code.verify');
        Route::post('/login/code/verify', [App\Http\Controllers\Parent\CodeLoginController::class, 'verify'])->name('login.code.verify.post')->middleware('throttle:10,1');
        Route::post('/login/code/resend', [App\Http\Controllers\Parent\CodeLoginController::class, 'resend'])->name('login.code.resend')->middleware('throttle:3,1');
    });

    Route::post('/logout', [App\Http\Controllers\Parent\AuthController::class, 'logout'])->name('logout');

    Route::middleware('guest:parent_portal')->group(function () {
        Route::get('/forgot-password', [App\Http\Controllers\Parent\AuthController::class, 'showForgot'])->name('forgot');
        Route::post('/forgot-password', [App\Http\Controllers\Parent\AuthController::class, 'sendReset'])->name('forgot.send');
        Route::get('/reset-password/{token}', [App\Http\Controllers\Parent\AuthController::class, 'showReset'])->name('reset');
        Route::post('/reset-password', [App\Http\Controllers\Parent\AuthController::class, 'resetPassword'])->name('reset.update');
    });

    Route::middleware(['auth.parent', CheckMaintenanceMode::class])->group(function () {
        Route::get('/', [App\Http\Controllers\Parent\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/student', [App\Http\Controllers\Parent\DashboardController::class, 'student'])->name('student');
        Route::get('/documents', [App\Http\Controllers\Parent\DashboardController::class, 'documents'])->name('documents');
        Route::get('/notifications', [App\Http\Controllers\Parent\DashboardController::class, 'notifications'])->name('notifications');
        Route::post('/contact', [App\Http\Controllers\Parent\DashboardController::class, 'contactSchool'])->name('contact.send')->middleware('throttle:5,10');
        Route::get('/results', [App\Http\Controllers\Parent\DashboardController::class, 'results'])->name('results');
        Route::get('/attendance', [App\Http\Controllers\Parent\DashboardController::class, 'attendance'])->name('attendance');
        Route::post('/attendance/excuse', [AttendanceExcuseController::class, 'store'])->name('attendance.excuse.store')->middleware('throttle:10,60');
        Route::get('/fees', [App\Http\Controllers\Parent\DashboardController::class, 'fees'])->name('fees');
        Route::post('/fees/pay', [App\Http\Controllers\Parent\FeePaymentController::class, 'initialize'])->name('fees.pay');
        Route::get('/fees/pay/callback', [App\Http\Controllers\Parent\FeePaymentController::class, 'callback'])->name('fees.pay.callback');
        Route::get('/events', [App\Http\Controllers\Parent\DashboardController::class, 'events'])->name('events');
        Route::get('/health', [App\Http\Controllers\Parent\DashboardController::class, 'health'])->name('health');
        Route::post('/switch-child', [App\Http\Controllers\Parent\DashboardController::class, 'switchChild'])->name('switch-child');
        Route::get('/pta', [App\Http\Controllers\Parent\DashboardController::class, 'pta'])->name('pta');
        Route::post('/pta/rsvp', [App\Http\Controllers\Parent\DashboardController::class, 'ptaRsvp'])->name('pta.rsvp');
        Route::get('/pta/statement', [App\Http\Controllers\Parent\DashboardController::class, 'ptaStatement'])->name('pta.statement');
        Route::get('/pta/receipts/{payment}', [App\Http\Controllers\Parent\DashboardController::class, 'ptaReceipt'])->name('pta.receipt');
        Route::post('/pta/pay', [App\Http\Controllers\Parent\DashboardController::class, 'ptaPay'])->name('pta.pay')->middleware('throttle:10,1');
        Route::get('/pta/pay/callback', [App\Http\Controllers\Parent\DashboardController::class, 'ptaPayCallback'])->name('pta.pay.callback');
        // Library
        Route::get('/library', [App\Http\Controllers\Parent\DashboardController::class, 'library'])->name('library');
        // Exeat
        Route::get('/exeat', [App\Http\Controllers\Parent\DashboardController::class, 'exeatIndex'])->name('exeat');
        Route::post('/exeat', [App\Http\Controllers\Parent\DashboardController::class, 'exeatStore'])->name('exeat.store');
        Route::get('/exeat/{exeat}', [App\Http\Controllers\Parent\DashboardController::class, 'exeatShow'])->name('exeat.show');
        // Elections
        Route::get('/elections', [App\Http\Controllers\ParentPortal\VotingController::class, 'index'])->name('voting.index');
        Route::get('/elections/{vote}', [App\Http\Controllers\ParentPortal\VotingController::class, 'show'])->name('voting.show');
        Route::post('/elections/{vote}/vote', [App\Http\Controllers\ParentPortal\VotingController::class, 'cast'])->name('voting.cast');
        Route::get('/elections/{vote}/voted', [App\Http\Controllers\ParentPortal\VotingController::class, 'voted'])->name('voting.voted');
        Route::get('/elections/{vote}/results', [App\Http\Controllers\ParentPortal\VotingController::class, 'results'])->name('voting.results');
    });
});

/*
|--------------------------------------------------------------------------
| Super Admin Panel (school management — no tenant scope)
|--------------------------------------------------------------------------
*/
Route::prefix('super-admin')
    ->name('super_admin.')
    ->middleware(['auth', 'force.password.change'])
    ->group(function () {

        Route::get('/schools', [SchoolController::class, 'index'])->name('schools.index');
        Route::get('/schools/create', [SchoolController::class, 'create'])->name('schools.create');
        Route::post('/schools', [SchoolController::class, 'store'])->name('schools.store');
        Route::get('/schools/{school}/edit', [SchoolController::class, 'edit'])->name('schools.edit');
        Route::put('/schools/{school}', [SchoolController::class, 'update'])->name('schools.update');
        Route::patch('/schools/{school}/toggle', [SchoolController::class, 'toggleActive'])->name('schools.toggle');
        Route::post('/schools/{school}/impersonate', [SchoolController::class, 'impersonate'])->name('schools.impersonate');
        Route::post('/stop-impersonate', [SchoolController::class, 'stopImpersonate'])->name('stop-impersonate');
    });

// Redirect root to admin or login
Route::get('/', function () {
    return auth()->check() ? redirect()->route('admin.dashboard') : redirect()->route('login');
});
