<?php

namespace App\Console\Commands;

use App\Models\Certificate;
use App\Models\Transcript;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanOldDocuments extends Command
{
    protected $signature   = 'documents:clean {--years=1 : Delete PDFs for downloaded documents older than this many years}';
    protected $description = 'Delete stored certificate and transcript PDFs for old downloaded documents. DB records are kept; files are re-generated on demand.';

    public function handle(): int
    {
        $years   = (int) $this->option('years');
        $cutoff  = now()->subYears($years);
        $deleted = 0;

        $this->info("Cleaning downloaded certificate/transcript PDFs older than {$years} year(s)...");

        foreach ([Certificate::class, Transcript::class] as $model) {
            $model::where('status', 'downloaded')
                ->where('generated_at', '<', $cutoff)
                ->whereNotNull('file_path')
                ->chunk(100, function ($docs) use (&$deleted) {
                    foreach ($docs as $doc) {
                        if ($doc->file_path && Storage::exists($doc->file_path)) {
                            Storage::delete($doc->file_path);
                            $deleted++;
                        }
                        $doc->update(['file_path' => null]);
                    }
                });
        }

        $this->info("Done. {$deleted} file(s) deleted. Records preserved — PDFs will be re-generated on demand.");
        return Command::SUCCESS;
    }
}
