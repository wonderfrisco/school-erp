<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Durable DB-backed progress tracker for GenerateTimetableBatchJob.
 * Replaces the fragile Cache::put approach (TTL expiry + Redis-down failures).
 */
class TimetableBatchJob extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'results' => 'array',
    ];

    public function school(): BelongsTo { return $this->belongsTo(School::class); }
    public function user(): BelongsTo   { return $this->belongsTo(User::class); }

    public function isRunning(): bool { return $this->status === 'running'; }
    public function isDone(): bool    { return in_array($this->status, ['done', 'failed'], true); }

    public function progressPercent(): int
    {
        if (!$this->total) return 0;
        return (int) min(100, round(($this->current / $this->total) * 100));
    }

    /**
     * Create a new batch record and return it.
     */
    public static function start(int $schoolId, int $userId, string $batchKey, int $total): self
    {
        return self::create([
            'school_id' => $schoolId,
            'user_id'   => $userId,
            'batch_key' => $batchKey,
            'status'    => 'queued',
            'total'     => $total,
            'current'   => 0,
        ]);
    }

    public function markRunning(int $current, string $className): void
    {
        $this->update([
            'status'        => 'running',
            'current'       => $current,
            'current_class' => $className,
        ]);
    }

    public function markDone(array $results, string $summary): void
    {
        $this->update([
            'status'  => 'done',
            'current' => $this->total,
            'results' => $results,
            'summary' => $summary,
        ]);
    }

    public function markFailed(string $message): void
    {
        $this->update([
            'status'  => 'failed',
            'summary' => $message,
        ]);
    }
}
