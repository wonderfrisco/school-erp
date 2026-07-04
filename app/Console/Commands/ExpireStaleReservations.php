<?php
namespace App\Console\Commands;

use App\Models\BookReservation;
use Illuminate\Console\Command;

class ExpireStaleReservations extends Command
{
    protected $signature   = 'library:expire-reservations';
    protected $description = 'Expire uncollected "ready" reservations and stale pending ones, advancing the queue.';

    public function handle(): void
    {
        // Expire "ready" reservations whose collection window has passed
        $readyExpired = BookReservation::where('status', 'ready')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($readyExpired as $res) {
            $res->update(['status' => 'expired']);
            // Advance to next in queue
            $next = BookReservation::nextInQueue($res->book_id);
            if ($next) {
                $next->update(['status' => 'ready', 'notified_at' => now(), 'expires_at' => now()->addDays(3)]);
            }
        }

        // Cancel "pending" reservations older than 30 days with no activity
        BookReservation::where('status', 'pending')
            ->where('created_at', '<', now()->subDays(30))
            ->update(['status' => 'expired']);

        $this->info("Expired {$readyExpired->count()} ready + stale pending reservations.");
    }
}
