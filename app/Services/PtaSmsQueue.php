<?php

namespace App\Services;

use App\Jobs\SendPtaSmsBatchJob;

/**
 * Sends PTA texts in the background: a query is walked in chunks and each
 * chunk becomes one SendPtaSmsBatchJob, so texting a thousand parents never
 * holds up the page.
 */
class PtaSmsQueue
{
    /** Recipients per background job. */
    public const BATCH = 100;

    /**
     * $item turns a row into [phone, message|null, mark id(s)|null]. With a
     * $markTable the job sets reminder_sent on the marked rows once sent.
     * Returns how many texts were queued.
     */
    public function queue(int $schoolId, $query, callable $item, ?string $message = null, ?string $markTable = null, string $idColumn = 'pta_members.id'): int
    {
        $queued = 0;
        $query->chunkById(self::BATCH, function ($rows) use (&$queued, $schoolId, $item, $message, $markTable) {
            $items = $rows->map($item)->values()->all();
            if ($items) {
                SendPtaSmsBatchJob::dispatch($schoolId, $items, $message, $markTable);
                $queued += count($items);
            }
        }, $idColumn, 'id');

        return $queued;
    }

    /** One text, sent once the surrounding database transaction (if any) has committed. */
    public function one(int $schoolId, string $phone, string $message): void
    {
        SendPtaSmsBatchJob::dispatch($schoolId, [[$phone, $message, null]])->afterCommit();
    }
}
