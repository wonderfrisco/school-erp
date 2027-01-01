<?php

use App\Jobs\CheckInventoryExpiryJob;
use App\Jobs\CheckLetterSlaJob;
use App\Jobs\MarkOverdueTranchesJob;
use App\Jobs\SendBirthdayMessagesJob;
use App\Jobs\SendFeeReminderJob;
use App\Jobs\SendWeeklyAttendanceDigestJob;
use App\Services\AttendanceAlertService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-close overdue elections and send 24h deadline reminders — runs every 30 minutes
// Scheduled jobs that text or email parents run only when SCHEDULED_PARENT_MESSAGES=true
$messageParents = fn (): bool => (bool) config('school-erp.scheduler.message_parents');

Schedule::command('elections:close')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// Send low-attendance alerts to guardians — runs weekly on Monday morning
Schedule::command('attendance:alerts')
    ->when($messageParents)
    ->weeklyOn(1, '07:00')
    ->withoutOverlapping()
    ->runInBackground();

// Send weekly attendance digest emails to guardians — runs Friday afternoon
Schedule::job(new SendWeeklyAttendanceDigestJob)
    ->when($messageParents)
    ->weeklyOn(5, '15:00')
    ->withoutOverlapping();

// Escalate stale attendance alerts (unacknowledged > 48h) — runs every 6 hours
Schedule::call(function () {
    app(AttendanceAlertService::class)->escalateStale();
})->name('attendance:escalate-alerts')->everySixHours()->withoutOverlapping();

// Clean up report card PDFs — threshold from config (default 2 years), runs 1st of month
Schedule::command('reports:clean --years='.config('school-erp.cleanup.report_cards_years', 2))
    ->monthlyOn(1, '02:00')
    ->withoutOverlapping()
    ->runInBackground();

// Clean up certificate/transcript PDFs — threshold from config (default 1 year), runs 2nd of month
Schedule::command('documents:clean --years='.config('school-erp.cleanup.documents_years', 1))
    ->monthlyOn(2, '02:00')
    ->withoutOverlapping()
    ->runInBackground();

// Send overdue library book reminders at each school's configured day-offsets — runs daily
Schedule::command('library:send-overdue-reminders')
    ->when($messageParents)
    ->dailyAt('08:00')
    ->withoutOverlapping()
    ->runInBackground();

// Expire uncollected reservations and advance the queue — runs daily at midnight
Schedule::command('library:expire-reservations')
    ->dailyAt('00:05')
    ->withoutOverlapping()
    ->runInBackground();

// Auto check-out any visitor still on site from a previous day — runs daily just after midnight
Schedule::command('visitors:auto-checkout')
    ->dailyAt('00:10')
    ->withoutOverlapping()
    ->runInBackground();

// Flag inventory batches nearing expiry (lead time configurable per school) — runs daily
Schedule::job(new CheckInventoryExpiryJob)
    ->dailyAt('07:30')
    ->withoutOverlapping();

// Flag SLA breaches and escalate overdue letters — runs every 2 hours
Schedule::job(new CheckLetterSlaJob)
    ->everyTwoHours()
    ->withoutOverlapping();

// Mark overdue fee payment plan tranches + send upcoming payment reminders
Schedule::job(new MarkOverdueTranchesJob)
    ->when($messageParents)
    ->dailyAt('06:00')
    ->withoutOverlapping();

Schedule::job(new SendFeeReminderJob)
    ->when($messageParents)
    ->dailyAt('08:00')
    ->withoutOverlapping();

// Send birthday messages to students/parents via SMS and/or WhatsApp — runs daily at 07:00
Schedule::job(new SendBirthdayMessagesJob)
    ->when($messageParents)
    ->dailyAt('07:00')
    ->withoutOverlapping();

// Bulk SMS delivery reports the provider's callback missed — every 15 minutes
Schedule::command('sms:sync-delivery')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// PTA meeting reminders (a week, two days and the morning before) — hourly
Schedule::command('pta:meeting-reminders')
    ->when($messageParents)
    ->hourly()
    ->withoutOverlapping();

// PTA instalment plans: a text two days before each part is due — daily at 9am
Schedule::command('pta:instalment-reminders')
    ->when($messageParents)
    ->dailyAt('09:00')
    ->withoutOverlapping();
