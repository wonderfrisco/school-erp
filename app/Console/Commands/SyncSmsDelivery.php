<?php

namespace App\Console\Commands;

use App\Services\SmsDeliveryService;
use Illuminate\Console\Command;

class SyncSmsDelivery extends Command
{
    protected $signature = 'sms:sync-delivery';

    protected $description = 'Fetch delivery reports for recent bulk SMS that have none yet';

    public function handle(SmsDeliveryService $delivery): int
    {
        $this->info('Updated '.$delivery->sync().' delivery report(s).');

        return self::SUCCESS;
    }
}
