<?php

namespace App\Console\Commands;

use App\Services\PtaInstalmentService;
use Illuminate\Console\Command;

/** Text parents on an instalment plan a couple of days before each part is due (once per part). */
class SendPtaInstalmentReminders extends Command
{
    protected $signature = 'pta:instalment-reminders';

    protected $description = 'Remind parents on a PTA instalment plan that a part is nearly due';

    public function handle(PtaInstalmentService $instalments): int
    {
        $this->info('Queued '.$instalments->sendReminders().' instalment reminders.');

        return self::SUCCESS;
    }
}
