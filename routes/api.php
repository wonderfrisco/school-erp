<?php

use App\Http\Controllers\Api\V1\{
    AuthController, StudentController, StaffController,
    AttendanceController, GradeController, FinanceController,
    AnnouncementController, EventController, DocumentController,
    InventoryController, LetterController
};
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 Routes — Laravel Sanctum Auth
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->name('api.v1.')->group(function () {

    // Public token auth
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login')
         ->middleware('throttle:60,1');
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout')
         ->middleware('auth:sanctum');

    // Protected endpoints
    Route::middleware(['auth:sanctum', 'SetActiveTenant', 'throttle:60,1'])->group(function () {

        // Students
        Route::apiResource('students', StudentController::class);
        Route::get('students/{student}/grades', [StudentController::class, 'grades'])->name('students.grades');
        Route::get('students/{student}/attendance', [StudentController::class, 'attendance'])->name('students.attendance');
        Route::get('students/{student}/documents', [StudentController::class, 'documents'])->name('students.documents');

        // Staff
        Route::apiResource('staff', StaffController::class);

        // Grades/Results
        Route::apiResource('grades', GradeController::class)->only(['index', 'show']);
        Route::get('results/class/{class}/term/{term}', [GradeController::class, 'classResults'])->name('grades.class-results');

        // Attendance
        Route::apiResource('attendance', AttendanceController::class)->only(['index', 'store', 'show']);

        // Finance
        Route::apiResource('finance/payments', FinanceController::class)->only(['index', 'show']);
        Route::get('finance/summary', [FinanceController::class, 'summary'])->name('finance.summary');

        // Announcements
        Route::apiResource('announcements', AnnouncementController::class)->only(['index', 'show']);

        // Events
        Route::apiResource('events', EventController::class)->only(['index', 'show']);

        // Documents (status only)
        Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');

        // Inventory (view only)
        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('inventory/{item}', [InventoryController::class, 'show'])->name('inventory.show');

        // Letters (status only)
        Route::get('letters', [LetterController::class, 'index'])->name('letters.index');
        Route::get('letters/{letter}', [LetterController::class, 'show'])->name('letters.show');

        // Auth user info
        Route::get('me', [AuthController::class, 'me'])->name('auth.me');
    });
});

// Fallback 404
Route::fallback(function () {
    return response()->json([
        'status'  => 'error',
        'message' => 'Endpoint not found.',
    ], 404);
});
