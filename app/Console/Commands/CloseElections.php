<?php
namespace App\Console\Commands;

use App\Models\Vote;
use App\Notifications\VotingDeadlineReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CloseElections extends Command
{
    protected $signature   = 'elections:close {--dry-run : Preview without making changes}';
    protected $description = 'Auto-close elections past their scheduled_end_at and send 24-hour reminder notifications.';

    public function handle(): int
    {
        $dry = $this->option('dry-run');

        // ── 1. Close overdue open elections ──────────────────────────────────
        $overdue = Vote::where('is_open', true)
            ->whereNotNull('scheduled_end_at')
            ->where('scheduled_end_at', '<', now())
            ->get();

        if ($overdue->isEmpty()) {
            $this->info('No elections to close.');
        }

        foreach ($overdue as $vote) {
            $this->line("Closing: {$vote->name} (ended {$vote->scheduled_end_at->diffForHumans()})");
            if (!$dry) {
                $vote->update([
                    'is_open'   => false,
                    'closed_at' => now(),
                ]);
                DB::table('audit_logs')->insert([
                    'action'      => 'election.auto_closed',
                    'model_type'  => 'App\Models\Vote',
                    'model_id'    => $vote->id,
                    'user_id'     => null,
                    'school_id'   => $vote->school_id,
                    'description' => 'Auto-closed: scheduled_end_at passed',
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        }

        // ── 2. Send 24-hour deadline reminders ────────────────────────────────
        $closingSoon = Vote::where('is_open', true)
            ->whereNotNull('scheduled_end_at')
            ->whereBetween('scheduled_end_at', [now()->addHours(23), now()->addHours(25)])
            ->get();

        foreach ($closingSoon as $vote) {
            $this->line("Sending 24h reminder for: {$vote->name}");
            if (!$dry) {
                try {
                    $this->notifyEligibleVoters($vote, new VotingDeadlineReminderNotification($vote));
                } catch (\Throwable $e) {
                    $this->warn("  Failed to notify: " . $e->getMessage());
                }
            }
        }

        if ($dry) $this->warn('[dry-run] No changes made.');
        $this->info('Done.');
        return Command::SUCCESS;
    }

    private function notifyEligibleVoters(Vote $vote, \Illuminate\Notifications\Notification $notification): void
    {
        $query = match($vote->eligible_voters) {
            'student' => \App\Models\User::whereHas('student', fn($q) => $q->where('is_active', true)->admitted()),
            // scheduled messages to parents are off unless the school turns them on
            'parent'  => config('school-erp.scheduler.message_parents') ? \App\Models\User::where('role', 'parent') : \App\Models\User::whereRaw('1=0'),
            'staff'   => \App\Models\User::where('role', 'staff'),
            'alumni'  => \App\Models\User::where('role', 'alumni'),
            default   => \App\Models\User::whereRaw('1=0'),
        };

        $query->where('school_id', $vote->school_id)
              ->chunkById(100, function ($users) use ($notification) {
                  foreach ($users as $user) {
                      $user->notify(clone $notification);
                  }
              });
    }
}
