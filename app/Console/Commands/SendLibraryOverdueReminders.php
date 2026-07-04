<?php
namespace App\Console\Commands;

use App\Services\LibraryService;
use Illuminate\Console\Command;

class SendLibraryOverdueReminders extends Command
{
    protected $signature = 'library:send-overdue-reminders';
    protected $description = 'Send overdue-book reminders to guardians at the day-offsets configured in each school\'s "Overdue Reminder Schedule" library setting.';

    public function handle(LibraryService $library): int
    {
        $sent = $library->sendScheduledOverdueReminders();
        $this->info("Sent {$sent} overdue reminder(s).");
        return Command::SUCCESS;
    }
}
