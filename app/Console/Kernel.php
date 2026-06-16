<?php

namespace App\Console;

use App\Jobs\CheckInventoryExpiryJob;
use App\Jobs\SendEventReminderJob;
use App\Jobs\SendOverdueBookSMSJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Check for expiring inventory batches — run daily at 6 AM
        $schedule->job(new CheckInventoryExpiryJob())
            ->dailyAt('06:00')
            ->withoutOverlapping()
            ->name('check-inventory-expiry')
            ->onOneServer();

        // Send SMS reminders to students with overdue library books — daily at 8 AM
        $schedule->job(new SendOverdueBookSMSJob())
            ->dailyAt('08:00')
            ->withoutOverlapping()
            ->name('send-overdue-book-sms')
            ->onOneServer();

        // Send event reminders 24 hours before events — every hour
        $schedule->job(new SendEventReminderJob())
            ->hourly()
            ->withoutOverlapping()
            ->name('send-event-reminders')
            ->onOneServer();

        // Prune Telescope entries (if installed)
        // $schedule->command('telescope:prune --hours=48')->daily();

        // Prune Horizon metrics snapshots older than 2 days
        $schedule->command('horizon:snapshot')->everyFiveMinutes();

        // Clear failed jobs older than 7 days
        $schedule->command('queue:prune-failed --hours=168')->dailyAt('02:00');

        // Prune old Sanctum tokens (expired)
        $schedule->command('sanctum:prune-expired --hours=24')->dailyAt('03:00');

        // Prune stale cache
        $schedule->command('cache:prune-stale-tags')->hourly();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}
