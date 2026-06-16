<?php

use App\Http\Controllers\Admin\{
    AdmissionController, AttendanceController, DashboardController,
    GradeController, HouseController, InventoryController,
    LetterController, LibraryController, VotingController,
    FinanceController, StaffController, DisciplineController,
    CertificateController, IdCardController, LeaveController,
    CommunicationController, EventController, AlumniController,
    HealthController, TransportController, ReportCardController,
    UserManagementController, RoleManagementController,
    SettingsController, AuditController, AwardController
};
use App\Http\Controllers\Auth\{LoginController, LogoutController, ForgotPasswordController};
use App\Http\Controllers\PublicDocumentController;
use App\Http\Controllers\Student\{
    DashboardController as StudentDashboardController,
    VotingController as StudentVotingController
};
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

// Document verification (public — no auth)
Route::get('/verify/{type}/{token}', function (string $type, string $token) {
    // withTrashed() so revoked documents still resolve (we show a revoked page, not 404)
    $model = match($type) {
        'transcript'  => \App\Models\Transcript::withTrashed()->where('unique_token', $token)->first(),
        'certificate' => \App\Models\Certificate::withTrashed()->where('unique_token', $token)->first(),
        default       => null,
    };
    abort_if(!$model, 404, 'Document not found or invalid token.');
    $revoked = $model->trashed();
    return view('public.verify-document', compact('model', 'type', 'revoked'));
})->name('verify.document');

// Public document access — scan QR to get the actual PDF (no auth, token is the credential)
Route::get('/t/{token}',   [PublicDocumentController::class, 'transcript'])->name('public.transcript');
Route::get('/c/{token}',   [PublicDocumentController::class, 'certificate'])->name('public.certificate');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post')
         ->middleware('throttle:5,1');

    Route::get('/forgot-password',        [ForgotPasswordController::class, 'showForm'])->name('password.forgot');
    Route::post('/forgot-password',       [ForgotPasswordController::class, 'send'])->name('password.forgot.send');
    Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showReset'])->name('password.reset.form');
    Route::post('/reset-password',        [ForgotPasswordController::class, 'reset'])->name('password.reset');
});

Route::post('/logout', [LogoutController::class, 'logout'])
     ->name('logout')
     ->middleware('auth');

// Theme preference
Route::post('/preferences/theme', function () {
    $user = auth()->user();
    \App\Models\UserPreference::updateOrCreate(
        ['user_id' => $user->id],
        ['theme' => request('theme', 'light')]
    );
    return response()->json(['status' => 'ok']);
})->middleware('auth')->name('preferences.theme');

// Districts AJAX
Route::get('/ajax/districts', function () {
    $districts = \App\Models\GhanaDistrict::where('ghana_region_id', request('region_id'))
        ->orderBy('name')->get(['id', 'name']);
    return response()->json($districts);
})->name('ajax.districts');

// Classes by program (for student edit form)
Route::get('/ajax/classes', function () {
    $programId = request('program_id');
    $classes = \App\Models\SchoolClass::where('is_active', true)
        ->when($programId, fn($q) => $q->where('program_id', $programId))
        ->orderBy('level_number')->orderBy('name')
        ->get(['id', 'name']);
    return response()->json($classes);
})->middleware('auth')->name('ajax.classes');

// Subjects for a class (for student edit form)
Route::get('/ajax/class-subjects', function () {
    $classId = request('class_id');
    if (!$classId) return response()->json([]);
    $class = \App\Models\SchoolClass::find($classId);
    if (!$class) return response()->json([]);
    $subjects = $class->subjects()
        ->orderBy('class_subjects.sort_order')
        ->orderBy('subjects.name')
        ->get()
        ->map(fn($s) => [
            'id'             => $s->id,
            'name'           => $s->name,
            'code'           => $s->code,
            'subject_type'   => $s->pivot->subject_type,
            'elective_group' => $s->pivot->elective_group,
        ]);
    return response()->json($subjects);
})->middleware('auth')->name('ajax.class-subjects');

/*
|--------------------------------------------------------------------------
| Student Self-Admission Portal (separate guard)
|--------------------------------------------------------------------------
*/

// Paystack webhook — no auth needed, verified by signature
Route::post('/paystack/webhook', [\App\Http\Controllers\Student\PaymentController::class, 'webhook'])
    ->name('paystack.webhook');

Route::prefix('student-portal')->name('student.')->group(function () {
    Route::middleware('guest:student_portal')->group(function () {
        Route::get('/login',  [\App\Http\Controllers\Student\AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [\App\Http\Controllers\Student\AuthController::class, 'login'])->name('login.post');
    });

    // Paystack callback — outside auth middleware to survive cross-site redirect (SameSite cookie)
    Route::get('/payment/callback', [\App\Http\Controllers\Student\PaymentController::class, 'callback'])->name('payment.callback');

    Route::middleware(['auth:student_portal', 'SetActiveTenant'])->group(function () {
        Route::post('/logout', [\App\Http\Controllers\Student\AuthController::class, 'logout'])->name('logout');

        // Payment flow (no admission status gate)
        Route::get('/payment',             [\App\Http\Controllers\Student\PaymentController::class, 'show'])->name('payment');
        Route::post('/payment/initialize', [\App\Http\Controllers\Student\PaymentController::class, 'initialize'])->name('payment.initialize');

        // Admission form (paid but not submitted)
        Route::get('/admission-form',     [\App\Http\Controllers\Student\AdmissionFormController::class, 'show'])->name('admission-form');
        Route::post('/admission-form',    [\App\Http\Controllers\Student\AdmissionFormController::class, 'saveDetails'])->name('admission-form.save');
        Route::post('/admission-form/upload',       [\App\Http\Controllers\Student\AdmissionFormController::class, 'uploadDocument'])->name('admission-form.upload');
        Route::post('/admission-form/photo',        [\App\Http\Controllers\Student\AdmissionFormController::class, 'uploadPhoto'])->name('admission-form.photo');

        // Full portal (paid + submitted)
        Route::get('/dashboard',                [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/grades',                   [StudentDashboardController::class, 'grades'])->name('grades');
        Route::get('/attendance',               [StudentDashboardController::class, 'attendance'])->name('attendance');
        Route::get('/fees',                     [StudentDashboardController::class, 'fees'])->name('fees');
        Route::get('/documents',                [StudentDashboardController::class, 'documents'])->name('documents');
        Route::get('/events',                    [StudentDashboardController::class, 'events'])->name('events');
        Route::get('/events/calendar-data',      [StudentDashboardController::class, 'eventsCalendarData'])->name('events.calendar');
        Route::get('/documents/{document}/view',  [StudentDashboardController::class, 'serveStudentDocument'])->name('documents.view');
        Route::post('/documents/upload',        [StudentDashboardController::class, 'uploadDocument'])->name('documents.upload');

        Route::get('/profile',                  [StudentDashboardController::class, 'profile'])->name('profile');
        Route::get('/profile/download',         [StudentDashboardController::class, 'profilePdf'])->name('profile.pdf');
        Route::get('/notifications',                      [StudentDashboardController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/mark-all-read',       [StudentDashboardController::class, 'markAllNotificationsRead'])->name('notifications.mark-read');
        Route::post('/notifications/{id}/read',           [StudentDashboardController::class, 'markOneRead'])->name('notifications.mark-one');

        // Admission wizard
        // Old step routes removed — use /admission-form instead

        // Downloads
        Route::get('/downloads/prospectus/serve',  [StudentDashboardController::class, 'serveProspectus'])->name('downloads.prospectus');
        Route::get('/downloads/{download}/serve',  [StudentDashboardController::class, 'serveDownload'])->name('downloads.serve');
        Route::get('/downloads',                   [StudentDashboardController::class, 'downloads'])->name('downloads');
        Route::get('/personal-record',             [StudentDashboardController::class, 'profilePdf'])->name('personal-record');
        Route::get('/admission-letter',            [StudentDashboardController::class, 'admissionLetterPdf'])->name('admission-letter');

        // Alias for document upload from step4 view
        // Removed duplicate doc upload route

        // Voting
        Route::get('/elections',                   [StudentVotingController::class, 'index'])->name('voting.index');
        Route::get('/elections/{vote}',            [StudentVotingController::class, 'show'])->name('voting.show');
        Route::post('/elections/{vote}/vote',      [StudentVotingController::class, 'cast'])->name('voting.cast')->middleware('throttle:5,1');
        Route::get('/elections/{vote}/voted',      [StudentVotingController::class, 'voted'])->name('voting.voted');
        Route::get('/elections/{vote}/results',    [StudentVotingController::class, 'results'])->name('voting.results');
    });
});

/*
|--------------------------------------------------------------------------
| Admin Panel Routes (main guard)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
     ->name('admin.')
     ->middleware(['auth', 'SetActiveTenant', 'force.password.change'])
     ->group(function () {

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    /*--- ADMISSION ---*/
    Route::prefix('admission')->name('admission.')->group(function () {
        Route::get('/',                    [AdmissionController::class, 'index'])->name('index');
        Route::get('/export',              [AdmissionController::class, 'export'])->name('export');
        Route::post('/bulk-admit',         [AdmissionController::class, 'bulkAdmit'])->name('bulk-admit');
        Route::post('/bulk-class',         [AdmissionController::class, 'bulkAssignClass'])->name('bulk-class');
        Route::post('/bulk-house',         [AdmissionController::class, 'bulkAssignHouse'])->name('bulk-house');
        Route::post('/bulk-status',        [AdmissionController::class, 'bulkStatusChange'])->name('bulk-status');
        Route::get('/import',                 [AdmissionController::class, 'importPage'])->name('import');
        Route::post('/import',                [AdmissionController::class, 'import'])->name('import.post')->middleware('throttle:15,1');
        Route::get('/template',               [AdmissionController::class, 'importTemplate'])->name('template');
        Route::post('/import-protocol',       [AdmissionController::class, 'importProtocol'])->name('import.protocol')->middleware('throttle:15,1');
        Route::get('/template-protocol',      [AdmissionController::class, 'protocolTemplate'])->name('template.protocol');
        Route::post('/import-full',           [AdmissionController::class, 'importFull'])->name('import.full')->middleware('throttle:15,1');
        Route::get('/template-full',          [AdmissionController::class, 'fullTemplate'])->name('template.full');
        Route::get('/import-progress',        [AdmissionController::class, 'importProgress'])->name('import.progress');
        Route::post('/import-check-duplicates', [AdmissionController::class, 'importCheckDuplicates'])->name('import.check-duplicates')->middleware('throttle:30,1');
        Route::get('/{student}/photo',     [AdmissionController::class, 'photo'])->name('photo');
        Route::get('/{student}',           [AdmissionController::class, 'show'])->name('show');
        Route::get('/{student}/edit',      [AdmissionController::class, 'edit'])->name('edit');
        Route::put('/{student}',           [AdmissionController::class, 'update'])->name('update');
        Route::delete('/{student}',        [AdmissionController::class, 'destroy'])->name('destroy');
        Route::patch('/{student}/status',                [AdmissionController::class, 'updateStatus'])->name('update-status');
        Route::post('/{student}/deactivate',             [AdmissionController::class, 'deactivateStudent'])->name('deactivate');
        Route::get('/{student}/transfer-certificate',    [AdmissionController::class, 'generateTransferCertificate'])->name('transfer-certificate');
        Route::post('/document/{document}/review', [AdmissionController::class, 'reviewDocument'])->name('document.review');
        Route::post('/{student}/letter',          [AdmissionController::class, 'uploadAdmissionLetter'])->name('letter.upload');
        Route::get('/{student}/letter/generate',      [AdmissionController::class, 'generateAdmissionLetter'])->name('letter.generate');
        Route::get('/{student}/personal-record',       [AdmissionController::class, 'generatePersonalRecord'])->name('personal-record');
        Route::get('/document/{document}/serve', [AdmissionController::class, 'serveDocument'])->name('document.serve');
        Route::post('/prospectus',         [AdmissionController::class, 'uploadProspectus'])->name('prospectus.upload');
    });

    /*--- DOCUMENTS ---*/
    Route::prefix('documents')->name('documents.')->group(function () {
        Route::get('/',                              [\App\Http\Controllers\Admin\DocumentController::class, 'index'])->name('index');
        Route::patch('{document}/approve',           [\App\Http\Controllers\Admin\DocumentController::class, 'approve'])->name('approve');
        Route::patch('{document}/reject',            [\App\Http\Controllers\Admin\DocumentController::class, 'reject'])->name('reject');
        Route::post('/bulk-approve',                 [\App\Http\Controllers\Admin\DocumentController::class, 'bulkApprove'])->name('bulk-approve');
        Route::post('/bulk-reject',                  [\App\Http\Controllers\Admin\DocumentController::class, 'bulkReject'])->name('bulk-reject');
        Route::get('{document}/serve',               [\App\Http\Controllers\Admin\DocumentController::class, 'serve'])->name('serve');
        Route::get('/student/{student}',             [\App\Http\Controllers\Admin\DocumentController::class, 'studentDocuments'])->name('student');
    });

    /*--- ACADEMIC STRUCTURE ---*/
    Route::prefix('programs')->name('programs.')->group(function () {
        Route::get('/',                            [\App\Http\Controllers\Admin\ProgramController::class, 'index'])->name('index');
        Route::post('/',                           [\App\Http\Controllers\Admin\ProgramController::class, 'store'])->name('store');
        Route::put('/{program}',                   [\App\Http\Controllers\Admin\ProgramController::class, 'update'])->name('update');
        Route::delete('/{program}',                [\App\Http\Controllers\Admin\ProgramController::class, 'destroy'])->name('destroy');
        Route::patch('/{program}/toggle',          [\App\Http\Controllers\Admin\ProgramController::class, 'toggleActive'])->name('toggle');
    });

    Route::prefix('academic')->name('academic.')->group(function () {
        Route::get('/years',                    [\App\Http\Controllers\Admin\AcademicController::class, 'years'])->name('years');
        Route::post('/years',                   [\App\Http\Controllers\Admin\AcademicController::class, 'storeYear'])->name('years.store');
        Route::patch('/years/{year}/activate',  [\App\Http\Controllers\Admin\AcademicController::class, 'activateYear'])->name('years.activate');
        Route::put('/years/{year}',             [\App\Http\Controllers\Admin\AcademicController::class, 'updateYear'])->name('years.update');
        Route::delete('/years/{year}',          [\App\Http\Controllers\Admin\AcademicController::class, 'destroyYear'])->name('years.destroy');
        Route::post('/years/{year}/terms',      [\App\Http\Controllers\Admin\AcademicController::class, 'storeTerm'])->name('terms.store');
        Route::patch('/terms/{term}/activate',  [\App\Http\Controllers\Admin\AcademicController::class, 'activateTerm'])->name('terms.activate');
        Route::put('/terms/{term}',             [\App\Http\Controllers\Admin\AcademicController::class, 'updateTerm'])->name('terms.update');
        Route::delete('/terms/{term}',          [\App\Http\Controllers\Admin\AcademicController::class, 'destroyTerm'])->name('terms.destroy');
        Route::get('/classes',                  [\App\Http\Controllers\Admin\AcademicController::class, 'classes'])->name('classes');
        Route::post('/classes',                 [\App\Http\Controllers\Admin\AcademicController::class, 'storeClass'])->name('classes.store');
        Route::get('/classes/{class}',                [\App\Http\Controllers\Admin\AcademicController::class, 'showClass'])->name('classes.show');
        Route::get('/classes/{class}/download/{fmt}', [\App\Http\Controllers\Admin\AcademicController::class, 'downloadClassList'])->name('classes.download');
        Route::post('/classes/{class}/reassign-stream', [\App\Http\Controllers\Admin\AcademicController::class, 'reassignStream'])->name('classes.reassign-stream');
        Route::post('/classes/{class}/streams',       [\App\Http\Controllers\Admin\AcademicController::class, 'storeStream'])->name('streams.store');
        Route::delete('/classes/{class}/streams/{stream}', [\App\Http\Controllers\Admin\AcademicController::class, 'destroyStream'])->name('streams.destroy');
        Route::put('/classes/{class}',          [\App\Http\Controllers\Admin\AcademicController::class, 'updateClass'])->name('classes.update');
        Route::delete('/classes/{class}',       [\App\Http\Controllers\Admin\AcademicController::class, 'destroyClass'])->name('classes.destroy');
        Route::post('/classes/{class}/subjects',[\App\Http\Controllers\Admin\AcademicController::class, 'updateClassSubjects'])->name('classes.subjects.update');
        Route::get('/subjects',                      [\App\Http\Controllers\Admin\AcademicController::class, 'subjects'])->name('subjects');
        Route::post('/subjects',                     [\App\Http\Controllers\Admin\AcademicController::class, 'storeSubject'])->name('subjects.store');
        Route::put('/subjects/{subject}',            [\App\Http\Controllers\Admin\AcademicController::class, 'updateSubject'])->name('subjects.update');
        Route::delete('/subjects/{subject}',         [\App\Http\Controllers\Admin\AcademicController::class, 'destroySubject'])->name('subjects.destroy');
        Route::patch('/subjects/{subject}/toggle',   [\App\Http\Controllers\Admin\AcademicController::class, 'toggleSubject'])->name('subjects.toggle');
        Route::get('/promotion',                     [\App\Http\Controllers\Admin\AcademicController::class, 'promotionPreview'])->name('promotion');
        Route::post('/promotion',                    [\App\Http\Controllers\Admin\AcademicController::class, 'executePromotion'])->name('promotion.execute');
        Route::post('/promotion/preview',            [\App\Http\Controllers\Admin\AcademicController::class, 'previewPromotion'])->name('promotion.preview');
        Route::get('/promotion/class-counts',        [\App\Http\Controllers\Admin\AcademicController::class, 'classCountsByYear'])->name('promotion.class-counts');
        Route::get('/graduation',                    [\App\Http\Controllers\Admin\AcademicController::class, 'graduationPage'])->name('graduation');
        Route::post('/graduation',                   [\App\Http\Controllers\Admin\AcademicController::class, 'executeGraduation'])->name('graduation.execute');
        Route::post('/graduation/preview',           [\App\Http\Controllers\Admin\AcademicController::class, 'previewGraduation'])->name('graduation.preview');
    });

    /*--- DEPARTMENTS ---*/
    Route::prefix('departments')->name('departments.')->group(function () {
        Route::get('/',                      [\App\Http\Controllers\Admin\DepartmentController::class, 'index'])->name('index');
        Route::post('/',                     [\App\Http\Controllers\Admin\DepartmentController::class, 'store'])->name('store');
        Route::put('/{department}',          [\App\Http\Controllers\Admin\DepartmentController::class, 'update'])->name('update');
        Route::delete('/{department}',       [\App\Http\Controllers\Admin\DepartmentController::class, 'destroy'])->name('destroy');
    });

    /*--- GRADES ---*/
    Route::prefix('grades')->name('grades.')->group(function () {
        Route::get('/',                          [GradeController::class, 'index'])->name('index');
        Route::get('/entry',                     [GradeController::class, 'entry'])->name('entry');
        Route::post('/entry',                    [GradeController::class, 'store'])->name('store');
        Route::post('/import',                   [GradeController::class, 'import'])->name('import')->middleware('throttle:30,1');
        Route::post('/lock',                     [GradeController::class, 'lock'])->name('lock');
        Route::post('/unlock',                   [GradeController::class, 'unlock'])->name('unlock');
        Route::get('/class-results',             [GradeController::class, 'classResults'])->name('class-results');
        Route::get('/analytics',                 [GradeController::class, 'analytics'])->name('analytics');
        Route::get('/transcript/{student}',      [GradeController::class, 'transcript'])->name('transcript');
        Route::post('/recalculate',              [GradeController::class, 'recalculate'])->name('recalculate');
        Route::get('/export-class',              [GradeController::class, 'exportClass'])->name('export-class');
        Route::get('/download-template',         [GradeController::class, 'downloadTemplate'])->name('download-template');
        Route::post('/autosave',                 [GradeController::class, 'autosave'])->name('autosave');
        Route::get('/subject-results',    [\App\Http\Controllers\Admin\DepartmentController::class, 'subjectResults'])->name('subject-results');
        Route::get('/department-results', [\App\Http\Controllers\Admin\DepartmentController::class, 'departmentResults'])->name('department-results');
        // Legacy individual progress routes — kept for bookmarks / existing links
        Route::get('/subject-progress',     [\App\Http\Controllers\Admin\DepartmentController::class, 'subjectProgress'])->name('subject-progress');
        Route::get('/dept-progress',        [\App\Http\Controllers\Admin\DepartmentController::class, 'deptProgress'])->name('dept-progress');
        Route::get('/subject-entry-status', [\App\Http\Controllers\Admin\DepartmentController::class, 'subjectEntryStatus'])->name('subject-entry-status');
        Route::post('/subject-entry-status/remind', [\App\Http\Controllers\Admin\DepartmentController::class, 'sendGradeReminder'])->name('subject-entry-status.remind');
        // New consolidated routes
        Route::get('/progress',      [\App\Http\Controllers\Admin\DepartmentController::class, 'gradeProgress'])->name('progress');
        Route::get('/transcripts',   [GradeController::class, 'transcriptSearch'])->name('transcripts');
        Route::get('/lock-overview', [GradeController::class, 'lockOverview'])->name('lock-overview');
    });

    /*--- REPORT CARDS ---*/
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/',                            [ReportCardController::class, 'index'])->name('index');
        Route::post('/generate/{student}',         [ReportCardController::class, 'generate'])->name('generate');
        Route::post('/generate-bulk',              [ReportCardController::class, 'generateBulk'])->name('generate-bulk');
        Route::post('/publish',                    [ReportCardController::class, 'publish'])->name('publish');
        Route::post('/publish-selected',           [ReportCardController::class, 'publishSelected'])->name('publish-selected');
        Route::post('/unpublish-selected',         [ReportCardController::class, 'unpublishSelected'])->name('unpublish-selected');
        Route::patch('/bulk-remarks',              [ReportCardController::class, 'bulkRemarks'])->name('bulk-remarks');
        Route::get('/preview/{reportCard}',        [ReportCardController::class, 'preview'])->name('preview');
        Route::get('/download/{reportCard}',       [ReportCardController::class, 'download'])->name('download');
        Route::get('/bulk-download',               [ReportCardController::class, 'bulkDownload'])->name('bulk-download');
        Route::patch('/{reportCard}/remarks',      [ReportCardController::class, 'updateRemarks'])->name('remarks');
    });

    /*--- ATTENDANCE ---*/
    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::get('/',                 [AttendanceController::class, 'index'])->name('index');
        Route::get('/mark',             [AttendanceController::class, 'mark'])->name('mark');
        Route::post('/mark',            [AttendanceController::class, 'mark'])->name('mark.store');
        Route::post('/mark-all-present', [AttendanceController::class, 'markAllPresent'])->name('mark-all-present');
        Route::post('/copy-previous',    [AttendanceController::class, 'copyPrevious'])->name('copy-previous');
        Route::post('/bulk-holiday',     [AttendanceController::class, 'bulkHoliday'])->name('bulk-holiday');
        Route::get('/class/{class}',    [AttendanceController::class, 'classAttendance'])->name('class');
        Route::get('/export',           [AttendanceController::class, 'export'])->name('export');
        Route::get('/summary-pdf',      [AttendanceController::class, 'summaryPdf'])->name('summary-pdf');
        Route::get('/heatmap',          [AttendanceController::class, 'heatmap'])->name('heatmap');
        Route::get('/staff',            [AttendanceController::class, 'staffIndex'])->name('staff.index');
        Route::get('/staff/mark',       [AttendanceController::class, 'staffMark'])->name('staff.mark');
        Route::post('/staff/mark',      [AttendanceController::class, 'staffMark'])->name('staff.mark.store');
        Route::get('/staff/summary',    [AttendanceController::class, 'staffSummary'])->name('staff.summary');
        Route::get('/analytics',        [AttendanceController::class, 'analytics'])->name('analytics');
        Route::get('/holidays',         [AttendanceController::class, 'holidays'])->name('holidays');
        Route::post('/holidays',        [AttendanceController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/holidays/{holiday}', [AttendanceController::class, 'destroyHoliday'])->name('holidays.destroy');

        // Alerts
        Route::prefix('alerts')->name('alerts.')->group(function () {
            Route::get('/',                           [AttendanceController::class, 'alerts'])->name('index');
            Route::patch('/{alert}/acknowledge',      [AttendanceController::class, 'acknowledgeAlert'])->name('acknowledge');
            Route::post('/acknowledge-all',           [AttendanceController::class, 'acknowledgeAllAlerts'])->name('acknowledge-all');
        });

        // Excuses
        Route::prefix('excuses')->name('excuses.')->group(function () {
            Route::get('/',                           [\App\Http\Controllers\Admin\AttendanceExcuseController::class, 'index'])->name('index');
            Route::patch('/{excuse}/review',          [\App\Http\Controllers\Admin\AttendanceExcuseController::class, 'review'])->name('review');
            Route::delete('/{excuse}',                [\App\Http\Controllers\Admin\AttendanceExcuseController::class, 'destroy'])->name('destroy');
        });

        // Attendance certificate PDF
        Route::get('/certificate',
            [\App\Http\Controllers\Admin\AttendanceCertificateController::class, 'download']
        )->name('certificate');
    });

    /*--- HOUSES ---*/
    Route::prefix('houses')->name('houses.')->group(function () {
        Route::get('/',                        [HouseController::class, 'index'])->name('index');
        Route::get('/create',                  [HouseController::class, 'create'])->name('create');
        Route::post('/',                       [HouseController::class, 'store'])->name('store');
        Route::get('/{house}',                 [HouseController::class, 'show'])->name('show');
        Route::get('/{house}/edit',            [HouseController::class, 'edit'])->name('edit');
        Route::put('/{house}',                 [HouseController::class, 'update'])->name('update');
        Route::post('/reassign',               [HouseController::class, 'reassign'])->name('reassign');
        Route::post('/sync-all-counts',        [HouseController::class, 'syncAllCounts'])->name('sync-all');
        Route::get('/{house}/download/{fmt}',  [HouseController::class, 'downloadList'])->name('download');
        Route::patch('/{house}/toggle-closed', [HouseController::class, 'toggleClosed'])->name('toggle-closed');
        Route::post('/{house}/sync-count',     [HouseController::class, 'syncCount'])->name('sync-count');
    });

    /*--- FINANCE ---*/
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::get('/',             [FinanceController::class, 'index'])->name('index');
        Route::post('/income',      [FinanceController::class, 'storePayment'])->name('income.store');
        Route::patch('/income/{payment}/void', [FinanceController::class, 'voidPayment'])->name('income.void');
        Route::patch('/income/bulk-void',      [FinanceController::class, 'bulkVoid'])->name('income.bulk-void');
        Route::get('/receipt/{payment}',       [FinanceController::class, 'serveReceipt'])->name('receipt');
        Route::post('/expense',                [FinanceController::class, 'storeExpense'])->name('expense.store');
        Route::put('/expense/{expense}',       [FinanceController::class, 'updateExpense'])->name('expense.update');
        Route::delete('/expense/{expense}',    [FinanceController::class, 'destroyExpense'])->name('expense.destroy');
        Route::get('/categories',              [FinanceController::class, 'categories'])->name('categories');
        Route::post('/categories',             [FinanceController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}',   [FinanceController::class, 'updateCategory'])->name('categories.update');
        Route::patch('/categories/{category}/toggle', [FinanceController::class, 'toggleCategory'])->name('categories.toggle');
        Route::delete('/categories/{category}', [FinanceController::class, 'destroyCategory'])->name('categories.destroy');
        Route::get('/reports',  [FinanceController::class, 'reports'])->name('reports');
        Route::get('/export/excel',          [FinanceController::class, 'exportExcel'])->name('export.excel');
        Route::get('/export/pdf',            [FinanceController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/export/expenses/excel', [FinanceController::class, 'exportExpensesExcel'])->name('export.expenses.excel');
        Route::get('/export/expenses/pdf',   [FinanceController::class, 'exportExpensesPdf'])->name('export.expenses.pdf');
        Route::get('/fee-categories',                  [FinanceController::class, 'feeCategoryIndex'])->name('fee-categories');
        Route::post('/fee-categories',                 [FinanceController::class, 'storeFeeCategory'])->name('fee-categories.store');
        Route::put('/fee-categories/{feeCategory}',    [FinanceController::class, 'updateFeeCategory'])->name('fee-categories.update');
        Route::patch('/fee-categories/{feeCategory}/toggle', [FinanceController::class, 'toggleFeeCategory'])->name('fee-categories.toggle');
        Route::delete('/fee-categories/{feeCategory}', [FinanceController::class, 'destroyFeeCategory'])->name('fee-categories.destroy');
        Route::get('/fee-schedules',                [FinanceController::class, 'feeSchedules'])->name('fee-schedules');
        Route::post('/fee-schedules',               [FinanceController::class, 'storeFeeSchedule'])->name('fee-schedules.store');
        Route::put('/fee-schedules/{schedule}',     [FinanceController::class, 'updateFeeSchedule'])->name('fee-schedules.update');
        Route::delete('/fee-schedules/{schedule}',  [FinanceController::class, 'destroyFeeSchedule'])->name('fee-schedules.destroy');
        Route::post('/fee-schedules/copy',          [FinanceController::class, 'copyFeeSchedule'])->name('fee-schedules.copy');
        Route::get('/student-ledger',               [FinanceController::class, 'studentLedger'])->name('student-ledger');
    });

    /*--- STAFF ---*/
    Route::prefix('staff')->name('staff.')->group(function () {
        Route::get('/',               [StaffController::class, 'index'])->name('index');
        Route::get('/teaching-load',  [StaffController::class, 'teachingLoad'])->name('teaching-load');
        Route::get('/create',         [StaffController::class, 'create'])->name('create');
        Route::post('/',              [StaffController::class, 'store'])->name('store');

        // Leave — must be BEFORE /{staff} wildcard to avoid conflict
        Route::prefix('leave')->name('leave.')->group(function () {
            Route::get('/',                         [LeaveController::class, 'index'])->name('index');
            Route::post('/apply',                   [LeaveController::class, 'apply'])->name('apply');
            Route::patch('/{application}/approve',  [LeaveController::class, 'approve'])->name('approve');
            Route::patch('/{application}/reject',   [LeaveController::class, 'reject'])->name('reject');
        });

        Route::get('/export',         [StaffController::class, 'export'])->name('export');
        Route::get('/{staff}/photo',  [StaffController::class, 'photo'])->name('photo');

        // Wildcard routes AFTER named sub-paths
        Route::get('/{staff}',           [StaffController::class, 'show'])->name('show');
        Route::get('/{staff}/edit',      [StaffController::class, 'edit'])->name('edit');
        Route::put('/{staff}',           [StaffController::class, 'update'])->name('update');
        Route::patch('/{staff}/toggle',  [StaffController::class, 'toggleStatus'])->name('toggle-status');
        Route::delete('/{staff}',        [StaffController::class, 'destroy'])->name('destroy');
    });

    /*--- LIBRARY ---*/
    Route::prefix('library')->name('library.')->group(function () {
        Route::get('/',             [LibraryController::class, 'index'])->name('index');
        Route::get('/books',        [LibraryController::class, 'books'])->name('books');
        Route::post('/books',       [LibraryController::class, 'storeBook'])->name('books.store');
        Route::post('/borrow',      [LibraryController::class, 'borrow'])->name('borrow');
        Route::patch('/{borrow}/return', [LibraryController::class, 'returnBook'])->name('return');
        Route::get('/overdue',      [LibraryController::class, 'overdueList'])->name('overdue');
    });

    /*--- INVENTORY ---*/
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/',                    [InventoryController::class, 'index'])->name('index');
        Route::post('/categories',         [InventoryController::class, 'storeCategory'])->name('categories.store');
        Route::post('/items',              [InventoryController::class, 'storeItem'])->name('items.store');
        Route::post('/batch',              [InventoryController::class, 'receiveBatch'])->name('batch.store');
        Route::post('/issue',              [InventoryController::class, 'issueStock'])->name('issue');
        Route::get('/issuances',           [InventoryController::class, 'issuances'])->name('issuances');
        Route::get('/low-stock',           [InventoryController::class, 'lowStock'])->name('low-stock');
        Route::get('/expiry',              [InventoryController::class, 'expiryReport'])->name('expiry');
        Route::get('/{item}/batches',      [InventoryController::class, 'batches'])->name('batches');
    });

    /*--- HEALTH ---*/
    Route::prefix('health')->name('health.')->group(function () {
        Route::get('/',                                   [HealthController::class, 'index'])->name('index');
        Route::get('/sick-bay',                           [HealthController::class, 'sickBayLog'])->name('sick-bay');
        Route::get('/analytics',                          [HealthController::class, 'analytics'])->name('analytics');
        Route::patch('/visits/{visit}/discharge',         [HealthController::class, 'discharge'])->name('discharge');
        Route::delete('/visits/{visit}',                  [HealthController::class, 'destroyVisit'])->name('visit.destroy');
        Route::get('/visits/{visit}/sick-note',           [HealthController::class, 'sickNote'])->name('sick-note');
        Route::delete('/vaccinations/{vaccination}',      [HealthController::class, 'destroyVaccination'])->name('vaccination.destroy');
        Route::get('/{student}',                          [HealthController::class, 'show'])->name('show');
        Route::post('/{student}/record',                  [HealthController::class, 'storeRecord'])->name('record.store');
        Route::post('/{student}/visit',                   [HealthController::class, 'storeVisit'])->name('visit.store');
        Route::post('/{student}/vaccination',             [HealthController::class, 'storeVaccination'])->name('vaccination.store');
    });

    /*--- TRANSPORT ---*/
    Route::prefix('transport')->name('transport.')->group(function () {
        Route::get('/',                     [TransportController::class, 'index'])->name('index');
        Route::resource('routes', \App\Http\Controllers\Admin\TransportRouteController::class)->except(['show']);
        Route::post('/allocate',            [TransportController::class, 'allocate'])->name('allocate');
        Route::get('/unallocated',          [TransportController::class, 'unallocated'])->name('unallocated');
    });

    /*--- ELECTIONS ---*/
    Route::prefix('elections')->name('elections.')->group(function () {
        Route::get('/',                         [VotingController::class, 'index'])->name('index');
        Route::get('/create',                   [VotingController::class, 'create'])->name('create');
        Route::post('/',                        [VotingController::class, 'store'])->name('store');
        // Standalone section pages — must come before /{vote} wildcard
        Route::get('/positions',   [VotingController::class, 'standalonePositions'])->name('positions');
        Route::get('/candidates',  [VotingController::class, 'standaloneCandidates'])->name('candidates');
        Route::get('/declare',     [VotingController::class, 'standaloneResults'])->name('declare');
        Route::get('/live',        [VotingController::class, 'standaloneLiveDashboard'])->name('live');
        Route::get('/{vote}/live-data', [VotingController::class, 'liveDashboardData'])->name('live-data');

        Route::get('/{vote}',                              [VotingController::class, 'show'])->name('show');
        Route::get('/{vote}/edit',                         [VotingController::class, 'edit'])->name('edit');
        Route::put('/{vote}',                              [VotingController::class, 'update'])->name('update');
        Route::delete('/{vote}',                           [VotingController::class, 'destroy'])->name('destroy');
        Route::patch('/{vote}/toggle',                     [VotingController::class, 'toggleOpen'])->name('toggle');
        Route::patch('/{vote}/publish',                    [VotingController::class, 'publishResults'])->name('publish');
        Route::get('/{vote}/results',                      [VotingController::class, 'results'])->name('results');
        Route::get('/{vote}/positions',                    [VotingController::class, 'positionsPage'])->name('positions.index');
        Route::post('/{vote}/positions',                   [VotingController::class, 'storePosition'])->name('positions.store');
        Route::put('/positions/{position}',                [VotingController::class, 'updatePosition'])->name('positions.update');
        Route::delete('/positions/{position}',             [VotingController::class, 'destroyPosition'])->name('positions.destroy');
        Route::get('/{vote}/candidates',                   [VotingController::class, 'candidatesPage'])->name('candidates.index');
        Route::post('/positions/{position}/candidates',    [VotingController::class, 'storeCandidate'])->name('candidates.store');
        Route::post('/positions/{position}/declare',         [VotingController::class, 'declarePosition'])->name('positions.declare');
        Route::post('/positions/{position}/rerun',           [VotingController::class, 'createRerun'])->name('positions.rerun');
        Route::get('/positions/{position}/results-pdf',      [VotingController::class, 'positionResultsPdf'])->name('positions.results-pdf');
        Route::put('/candidates/{candidate}',                [VotingController::class, 'updateCandidate'])->name('candidates.update');
        Route::delete('/candidates/{candidate}',             [VotingController::class, 'destroyCandidate'])->name('candidates.destroy');
        Route::get('/candidates/{candidate}/voters',         [VotingController::class, 'candidateVoters'])->name('candidates.voters');
        Route::get('/candidates/{candidate}/voters/excel',   [VotingController::class, 'candidateVotersExcel'])->name('candidates.voters.excel');
        Route::get('/candidates/{candidate}/voters/pdf',     [VotingController::class, 'candidateVotersPdf'])->name('candidates.voters.pdf');
        Route::post('/{vote}/import-candidates',             [VotingController::class, 'importCandidates'])->name('candidates.import');
        Route::get('/{vote}/results-export',                 [VotingController::class, 'resultsExport'])->name('results.export');
        Route::get('/{vote}/results-pdf',                    [VotingController::class, 'resultsPdf'])->name('results-pdf');
        Route::get('/{vote}/audit-log',                      [VotingController::class, 'auditLog'])->name('audit-log');
        Route::post('/{vote}/clone',                         [VotingController::class, 'clone'])->name('clone');
        Route::get('/{vote}/cast-vote',                      [VotingController::class, 'showCastVote'])->name('cast-vote.show');
        Route::post('/{vote}/cast-vote',                     [VotingController::class, 'castVote'])->name('cast-vote.store');
    });

    /*--- DISCIPLINE ---*/
    Route::prefix('discipline')->name('discipline.')->group(function () {
        Route::get('/',                                    [DisciplineController::class, 'index'])->name('index');
        Route::get('/analytics',                           [DisciplineController::class, 'analytics'])->name('analytics');
        Route::post('/records',                            [DisciplineController::class, 'storeRecord'])->name('records.store');
        Route::put('/records/{record}',                    [DisciplineController::class, 'updateRecord'])->name('records.update');
        Route::delete('/records/{record}',                 [DisciplineController::class, 'destroyRecord'])->name('records.destroy');
        Route::patch('/records/{record}/status',           [DisciplineController::class, 'updateStatus'])->name('records.status');
        Route::post('/records/{record}/notify',            [DisciplineController::class, 'resendNotification'])->name('records.notify');
        Route::get('/records/{record}/letter',             [DisciplineController::class, 'generateLetter'])->name('records.letter');
        Route::post('/rewards',                            [DisciplineController::class, 'storeReward'])->name('rewards.store');
        Route::get('/offenses',                            [DisciplineController::class, 'offenses'])->name('offenses');
        Route::post('/offenses',                           [DisciplineController::class, 'storeOffense'])->name('offenses.store');
        Route::put('/offenses/{offense}',                  [DisciplineController::class, 'updateOffense'])->name('offenses.update');
        Route::delete('/offenses/{offense}',               [DisciplineController::class, 'destroyOffense'])->name('offenses.destroy');
        Route::patch('/offenses/{offense}/toggle',         [DisciplineController::class, 'toggleOffense'])->name('offenses.toggle');
        Route::post('/offenses/bulk',                      [DisciplineController::class, 'bulkOffenseAction'])->name('offenses.bulk');
        Route::post('/bulk',                               [DisciplineController::class, 'bulkAction'])->name('bulk');
        Route::get('/student/{student}',                   [DisciplineController::class, 'studentHistory'])->name('student');
    });

    /*--- CERTIFICATES & TRANSCRIPTS ---*/
    Route::prefix('certificates')->name('certificates.')->group(function () {
        Route::get('/',                           [CertificateController::class, 'index'])->name('index');
        Route::get('/students/search',            [CertificateController::class, 'searchStudents'])->name('students.search');
        Route::post('/{student}/generate',        [CertificateController::class, 'generate'])->name('generate');
        Route::post('/{request}/approve',         [CertificateController::class, 'approve'])->name('approve');
        Route::post('/{id}/regenerate',           [CertificateController::class, 'regenerate'])->name('regenerate');
        Route::post('/{id}/restore',              [CertificateController::class, 'restore'])->name('restore');
        Route::delete('/{id}',                    [CertificateController::class, 'destroy'])->name('destroy');
        Route::get('/{transcript}/download',      [CertificateController::class, 'download'])->name('download');
        Route::get('/{id}/preview',               [CertificateController::class, 'preview'])->name('preview');
        Route::post('/bulk/regenerate',           [CertificateController::class, 'bulkRegenerate'])->name('bulk.regenerate');
        Route::post('/bulk/revoke',               [CertificateController::class, 'bulkRevoke'])->name('bulk.revoke');
        Route::post('/bulk/download',             [CertificateController::class, 'bulkDownload'])->name('bulk.download');
    });

    /*--- ID CARDS ---*/
    Route::prefix('id-cards')->name('idcards.')->group(function () {
        Route::get('/',                           [IdCardController::class, 'index'])->name('index');
        Route::get('/generate/{type}/{id}',       [IdCardController::class, 'generate'])->name('generate');
        Route::post('/generate-bulk',             [IdCardController::class, 'generateBulk'])->name('bulk');
        Route::get('/download',                   [IdCardController::class, 'download'])->name('download');
        Route::get('/search/students',            [IdCardController::class, 'searchStudents'])->name('search.students');
        Route::get('/search/staff',               [IdCardController::class, 'searchStaff'])->name('search.staff');
        Route::get('/bulk-status',                [IdCardController::class, 'bulkStatus'])->name('bulk.status');
        Route::post('/bulk-cancel',               [IdCardController::class, 'cancelBulk'])->name('bulk.cancel');
        Route::get('/count',                      [IdCardController::class, 'countStudents'])->name('count');
    });

    /*--- EVENTS ---*/
    Route::prefix('events')->name('events.')->group(function () {
        Route::get('/',                 [EventController::class, 'index'])->name('index');
        Route::get('/create',           [EventController::class, 'create'])->name('create');
        Route::post('/',                [EventController::class, 'store'])->name('store');
        Route::get('/{event}/edit',     [EventController::class, 'edit'])->name('edit');
        Route::put('/{event}',          [EventController::class, 'update'])->name('update');
        Route::delete('/{event}',       [EventController::class, 'destroy'])->name('destroy');
        Route::get('/{event}/export',   [EventController::class, 'exportIcal'])->name('ical');
    });

    /*--- COMMUNICATION ---*/
    Route::prefix('communication')->name('communication.')->group(function () {
        Route::get('/',                           [CommunicationController::class, 'index'])->name('index');
        Route::post('/sms/bulk',                  [CommunicationController::class, 'sendBulkSms'])->name('sms.bulk');
        Route::resource('announcements',          \App\Http\Controllers\Admin\AnnouncementController::class);
        Route::post('announcements/{announcement}/duplicate', [\App\Http\Controllers\Admin\AnnouncementController::class, 'duplicate'])->name('announcements.duplicate');
        Route::get('/sms-log',                    [CommunicationController::class, 'smsLog'])->name('sms-log');
    });

    /*--- AWARDS ---*/
    Route::prefix('awards')->name('awards.')->group(function () {
        Route::get('/',                            [AwardController::class, 'index'])->name('index');
        Route::post('/',                           [AwardController::class, 'store'])->name('store');
        Route::put('/{award}',                     [AwardController::class, 'update'])->name('update');
        Route::delete('/{award}',                  [AwardController::class, 'destroy'])->name('destroy');
        Route::post('/{award}/toggle-featured',    [AwardController::class, 'toggleFeatured'])->name('toggle-featured');
    });

    /*--- ALUMNI ---*/
    Route::prefix('alumni')->name('alumni.')->group(function () {
        Route::get('/',            [AlumniController::class, 'index'])->name('index');
        Route::get('/create',      [AlumniController::class, 'create'])->name('create');
        Route::post('/',           [AlumniController::class, 'store'])->name('store');
        Route::get('/{alumni}',    [AlumniController::class, 'show'])->name('show');
        Route::get('/{alumni}/edit', [AlumniController::class, 'edit'])->name('edit');
        Route::put('/{alumni}',    [AlumniController::class, 'update'])->name('update');
        Route::post('/bulk-sms',   [AlumniController::class, 'bulkSms'])->name('bulk-sms');
    });

    /*--- LETTERS ---*/
    Route::prefix('letters')->name('letters.')->group(function () {
        Route::get('/',                         [LetterController::class, 'index'])->name('index');
        Route::get('/create',                   [LetterController::class, 'create'])->name('create');
        Route::post('/',                        [LetterController::class, 'store'])->name('store');
        Route::get('/{letter}',                 [LetterController::class, 'show'])->name('show');
        Route::get('/{letter}/edit',            [LetterController::class, 'edit'])->name('edit');
        Route::put('/{letter}',                 [LetterController::class, 'update'])->name('update');
        Route::patch('/{letter}/status',        [LetterController::class, 'updateStatus'])->name('status');
        Route::get('/attachment/{attachment}',  [LetterController::class, 'serveAttachment'])->name('attachment.serve');
    });

    /*--- FORCED PASSWORD CHANGE ---*/
    Route::get('/change-password',  [UserManagementController::class, 'changePassword'])->name('password.change');
    Route::post('/change-password', [UserManagementController::class, 'updatePassword'])->name('password.update');

    /*--- USER MANAGEMENT ---*/
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/',                         [UserManagementController::class, 'index'])->name('index');
        Route::get('/create',                   [UserManagementController::class, 'create'])->name('create');
        Route::get('/check-availability',       [UserManagementController::class, 'checkAvailability'])->name('check-availability');
        Route::post('/',                        [UserManagementController::class, 'store'])->name('store');
        Route::get('/{user}',                   [UserManagementController::class, 'show'])->name('show');
        Route::get('/{user}/edit',              [UserManagementController::class, 'edit'])->name('edit');
        Route::put('/{user}',                   [UserManagementController::class, 'update'])->name('update');
        Route::patch('/{user}/toggle',          [UserManagementController::class, 'toggleActive'])->name('toggle');
        Route::post('/{user}/reset-password',   [UserManagementController::class, 'resetPassword'])->name('reset-password');
        Route::post('/{user}/assign-roles',     [UserManagementController::class, 'assignRoles'])->name('assign-roles');
        Route::post('/{user}/impersonate',      [UserManagementController::class, 'impersonate'])->name('impersonate');
        Route::post('/stop-impersonate',        [UserManagementController::class, 'stopImpersonate'])->name('stop-impersonate');
        Route::delete('/{user}',                [UserManagementController::class, 'destroy'])->name('destroy');
    });

    /*--- ROLE MANAGEMENT ---*/
    Route::prefix('roles')->name('roles.')->group(function () {
        Route::get('/',                         [RoleManagementController::class, 'index'])->name('index');
        Route::get('/create',                   [RoleManagementController::class, 'create'])->name('create');
        Route::post('/',                        [RoleManagementController::class, 'store'])->name('store');
        Route::get('/{role}',                   [RoleManagementController::class, 'show'])->name('show');
        Route::put('/{role}/permissions',       [RoleManagementController::class, 'updatePermissions'])->name('permissions');
        Route::delete('/{role}',                [RoleManagementController::class, 'destroy'])->name('destroy');
    });

    /*--- SETTINGS ---*/
    Route::prefix('settings')->name('settings.')->group(function () {
        // School Settings
        Route::get('/',    [SettingsController::class, 'index'])->name('index');
        Route::post('/school', [SettingsController::class, 'updateSchool'])->name('school');
        Route::post('/document-labels', [SettingsController::class, 'updateDocumentLabels'])->name('document-labels');

        // Admission Settings
        Route::get('/admission',         [SettingsController::class, 'admissionSettings'])->name('admission');
        Route::post('/admission-config', [SettingsController::class, 'updateAdmissionConfig'])->name('admission-config');
        Route::post('/letter-template',  [SettingsController::class, 'saveLetterTemplate'])->name('letter');
        Route::get('/letter-template/preview',           [SettingsController::class, 'previewLetter'])->name('letter.preview');
        Route::get('/letter-template/preview/{student}', [SettingsController::class, 'previewLetter'])->name('letter.preview.student');
        Route::post('/documents',    [SettingsController::class, 'updateDocumentTypes'])->name('documents');
        Route::delete('/document-types/{documentType}',  [SettingsController::class, 'deleteDocumentType'])->name('document-type.delete');
        Route::get('/prospectus/{prospectus}/serve',     [SettingsController::class, 'serveProspectus'])->name('prospectus.serve');

        // Integrations
        Route::get('/integrations', [SettingsController::class, 'integrationsSettings'])->name('integrations');
        Route::post('/sms',         [SettingsController::class, 'updateSms'])->name('sms');

        // Grading Settings
        Route::get('/grading',  [SettingsController::class, 'gradingSettings'])->name('grading');
        Route::post('/grading', [SettingsController::class, 'updateGradingSettings'])->name('grading.update');
        Route::post('/remark-templates',                    [SettingsController::class, 'storeRemarkTemplate'])->name('remark-templates.store');
        Route::delete('/remark-templates/{remarkTemplate}', [SettingsController::class, 'destroyRemarkTemplate'])->name('remark-templates.destroy');

        // Legacy — kept for any queued/cached requests
        Route::post('/downloads', [SettingsController::class, 'updateDownloads'])->name('downloads');
    });

    /*--- AUDIT LOGS ---*/
    Route::get('/audit-logs', [AuditController::class, 'index'])->name('audit.index');
    Route::get('/login-history', [AuditController::class, 'loginHistory'])->name('audit.login-history');
});

// ═══════════════════ PARENT PORTAL ═══════════════════
Route::prefix('parent-portal')->name('parent.')->group(function () {

    Route::middleware('guest:parent_portal')->group(function () {
        Route::get('/login',  [\App\Http\Controllers\Parent\AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [\App\Http\Controllers\Parent\AuthController::class, 'login'])->name('login.post');
    });

    Route::post('/logout', [\App\Http\Controllers\Parent\AuthController::class, 'logout'])->name('logout');

    Route::middleware('guest:parent_portal')->group(function () {
        Route::get('/forgot-password',  [\App\Http\Controllers\Parent\AuthController::class, 'showForgot'])->name('forgot');
        Route::post('/forgot-password', [\App\Http\Controllers\Parent\AuthController::class, 'sendReset'])->name('forgot.send');
        Route::get('/reset-password/{token}', [\App\Http\Controllers\Parent\AuthController::class, 'showReset'])->name('reset');
        Route::post('/reset-password', [\App\Http\Controllers\Parent\AuthController::class, 'resetPassword'])->name('reset.update');
    });

    Route::middleware('auth.parent')->group(function () {
        Route::get('/',              [\App\Http\Controllers\Parent\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/student',       [\App\Http\Controllers\Parent\DashboardController::class, 'student'])->name('student');
        Route::get('/documents',     [\App\Http\Controllers\Parent\DashboardController::class, 'documents'])->name('documents');
        Route::get('/notifications', [\App\Http\Controllers\Parent\DashboardController::class, 'notifications'])->name('notifications');
        Route::post('/contact',      [\App\Http\Controllers\Parent\DashboardController::class, 'contactSchool'])->name('contact.send')->middleware('throttle:5,10');
        Route::get('/results',       [\App\Http\Controllers\Parent\DashboardController::class, 'results'])->name('results');
        Route::get('/attendance',    [\App\Http\Controllers\Parent\DashboardController::class, 'attendance'])->name('attendance');
        Route::post('/attendance/excuse', [\App\Http\Controllers\Admin\AttendanceExcuseController::class, 'store'])->name('attendance.excuse.store')->middleware('throttle:10,60');
        Route::get('/fees',          [\App\Http\Controllers\Parent\DashboardController::class, 'fees'])->name('fees');
        Route::get('/events',        [\App\Http\Controllers\Parent\DashboardController::class, 'events'])->name('events');
        Route::get('/health',        [\App\Http\Controllers\Parent\DashboardController::class, 'health'])->name('health');
        Route::post('/switch-child', [\App\Http\Controllers\Parent\DashboardController::class, 'switchChild'])->name('switch-child');
        // Elections
        Route::get('/elections',                   [\App\Http\Controllers\ParentPortal\VotingController::class, 'index'])->name('voting.index');
        Route::get('/elections/{vote}',            [\App\Http\Controllers\ParentPortal\VotingController::class, 'show'])->name('voting.show');
        Route::post('/elections/{vote}/vote',      [\App\Http\Controllers\ParentPortal\VotingController::class, 'cast'])->name('voting.cast');
        Route::get('/elections/{vote}/voted',      [\App\Http\Controllers\ParentPortal\VotingController::class, 'voted'])->name('voting.voted');
        Route::get('/elections/{vote}/results',    [\App\Http\Controllers\ParentPortal\VotingController::class, 'results'])->name('voting.results');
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

    Route::get('/schools',                  [\App\Http\Controllers\SuperAdmin\SchoolController::class, 'index'])->name('schools.index');
    Route::get('/schools/create',           [\App\Http\Controllers\SuperAdmin\SchoolController::class, 'create'])->name('schools.create');
    Route::post('/schools',                 [\App\Http\Controllers\SuperAdmin\SchoolController::class, 'store'])->name('schools.store');
    Route::get('/schools/{school}/edit',    [\App\Http\Controllers\SuperAdmin\SchoolController::class, 'edit'])->name('schools.edit');
    Route::put('/schools/{school}',         [\App\Http\Controllers\SuperAdmin\SchoolController::class, 'update'])->name('schools.update');
    Route::patch('/schools/{school}/toggle',[\App\Http\Controllers\SuperAdmin\SchoolController::class, 'toggleActive'])->name('schools.toggle');
    Route::post('/schools/{school}/impersonate', [\App\Http\Controllers\SuperAdmin\SchoolController::class, 'impersonate'])->name('schools.impersonate');
    Route::post('/stop-impersonate',        [\App\Http\Controllers\SuperAdmin\SchoolController::class, 'stopImpersonate'])->name('stop-impersonate');
});

// Redirect root to admin or login
Route::get('/', function () {
    return auth()->check() ? redirect()->route('admin.dashboard') : redirect()->route('login');
});
