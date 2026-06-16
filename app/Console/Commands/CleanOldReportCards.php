<?php
namespace App\Console\Commands;

use App\Services\ReportCardService;
use Illuminate\Console\Command;

class CleanOldReportCards extends Command
{
    protected $signature   = 'reports:clean {--years=2 : Delete PDFs from terms older than this many years}';
    protected $description = 'Delete stored report card PDFs for old terms to free up disk space. DB records are kept; PDFs are re-generated on demand.';

    public function handle(ReportCardService $service): int
    {
        $years = (int) $this->option('years');

        $this->info("Deleting stored report card PDFs from terms older than {$years} year(s)...");

        $deleted = $service->cleanOldFiles($years);

        $this->info("Done. {$deleted} file(s) deleted. Records preserved — PDFs will be re-generated on demand.");

        return Command::SUCCESS;
    }
}
