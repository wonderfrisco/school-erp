<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-close overdue elections and send 24h deadline reminders — runs every 30 minutes
Schedule::command('elections:close')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// Send low-attendance alerts to guardians — runs weekly on Monday morning
Schedule::command('attendance:alerts')
    ->weeklyOn(1, '07:00')
    ->withoutOverlapping()
    ->runInBackground();

// Send weekly attendance digest emails to guardians — runs Friday afternoon
Schedule::job(new \App\Jobs\SendWeeklyAttendanceDigestJob)
    ->weeklyOn(5, '15:00')
    ->withoutOverlapping();

// Escalate stale attendance alerts (unacknowledged > 48h) — runs every 6 hours
Schedule::call(function () {
    app(\App\Services\AttendanceAlertService::class)->escalateStale();
})->name('attendance:escalate-alerts')->everySixHours()->withoutOverlapping();

// Clean up report card PDFs — threshold from config (default 2 years), runs 1st of month
Schedule::command('reports:clean --years=' . config('school-erp.cleanup.report_cards_years', 2))
    ->monthlyOn(1, '02:00')
    ->withoutOverlapping()
    ->runInBackground();

// Clean up certificate/transcript PDFs — threshold from config (default 1 year), runs 2nd of month
Schedule::command('documents:clean --years=' . config('school-erp.cleanup.documents_years', 1))
    ->monthlyOn(2, '02:00')
    ->withoutOverlapping()
    ->runInBackground();

