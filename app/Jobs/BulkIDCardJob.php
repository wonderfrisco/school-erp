<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};
use Illuminate\Support\Facades\Cache;

class BulkIDCardJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 2;
    public int $timeout = 600;

    public function __construct(
        private string $type,
        private array $ids,
        private int $userId,
        private ?int $themeIndex = null
    ) {}

    public function handle(): void {
        $cacheKey = "bulk_idcards_{$this->type}_{$this->userId}";
        $total    = count($this->ids);
        $paths    = [];
        $done     = 0;
        $service  = app(\App\Services\IdCardService::class);

        // Stamp started_at so the UI can detect a truly-running job vs a stuck one
        $existing  = Cache::get($cacheKey, []);
        Cache::put($cacheKey, array_merge($existing, [
            'done'       => false,
            'count'      => 0,
            'total'      => $total,
            'zip'        => null,
            'started_at' => now()->timestamp,
        ]), 7200);

        foreach ($this->ids as $id) {
            try {
                $model = $this->type === 'student'
                    ? \App\Models\Student::with(['program', 'class', 'house'])->findOrFail($id)
                    : \App\Models\Staff::with(['department'])->findOrFail($id);

                $paths[] = $service->generate($model, $this->type, $this->themeIndex);
                $done++;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning(
                    "ID card failed for {$this->type} {$id}: " . $e->getMessage(),
                    ['file' => $e->getFile(), 'line' => $e->getLine(), 'trace' => $e->getTraceAsString()]
                );
            }

            // Update progress after every card so the UI never shows stale 0%
            // Use array_merge so metadata keys like download_name are preserved.
            Cache::put($cacheKey, array_merge($existing, [
                'done'       => false,
                'count'      => $done,
                'total'      => $total,
                'zip'        => null,
                'started_at' => $existing['started_at'] ?? now()->timestamp,
            ]), 7200);
        }

        // Zip all generated PDFs
        $zipPath = storage_path("app/private/idcards/bulk_{$this->type}_{$this->userId}.zip");
        @mkdir(dirname($zipPath), 0755, true);
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            foreach ($paths as $path) {
                if (file_exists($path)) $zip->addFile($path, basename($path));
            }
            $zip->close();
        }

        Cache::put($cacheKey, array_merge($existing, [
            'done'       => true,
            'count'      => count($paths),
            'total'      => $total,
            'zip'        => $zipPath,
            'started_at' => $existing['started_at'] ?? now()->timestamp,
        ]), 7200);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('BulkIDCardJob permanently failed: type=$this->type userId=$this->userId: ' . $e->getMessage());
    }
}