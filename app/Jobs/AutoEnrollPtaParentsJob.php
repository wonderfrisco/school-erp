<?php

namespace App\Jobs;

use App\Services\PtaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/**
 * Finishes a large PTA auto-enrolment in ~40-second slices, re-queuing itself
 * until no guardian is left (each slice fits inside the cron worker's minute).
 */
class AutoEnrollPtaParentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 1;
    public int $timeout = 80;

    public function __construct(public int $schoolId, public ?int $previousRemaining = null) {}

    public static function statusKey(int $schoolId): string { return "pta_autoenroll_status_{$schoolId}"; }

    public function handle(PtaService $pta): void
    {
        $lock = Cache::lock("pta_autoenroll_run_{$this->schoolId}", 120);
        if (!$lock->get()) return; // another slice is already running

        try {
            $r = $pta->autoEnrollParents($this->schoolId, microtime(true) + 40);

            $status = Cache::get(self::statusKey($this->schoolId), ['enrolled' => 0, 'accounts_created' => 0]);
            $status['enrolled']         += $r['enrolled'];
            $status['accounts_created'] += $r['accounts_created'];
            $status['remaining']         = $r['remaining'];
            $status['running']           = $r['remaining'] > 0;
            $status['updated_at']        = now()->toIso8601String();

            // Stop when finished, or when a slice made no progress (only failing rows left).
            if ($r['remaining'] > 0 && ($this->previousRemaining === null || $r['remaining'] < $this->previousRemaining)) {
                self::dispatch($this->schoolId, $r['remaining'])->onQueue('default');
            } else {
                $status['running'] = false;
            }
            Cache::put(self::statusKey($this->schoolId), $status, now()->addDay());
        } finally {
            $lock->release();
        }
    }
}
