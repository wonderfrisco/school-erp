<?php

namespace App\Console\Commands;

use App\Models\PtaMeeting;
use App\Models\School;
use App\Services\PtaService;
use Illuminate\Console\Command;

/**
 * Scheduled PTA meeting reminders: a week before, two days before and on the
 * morning of the meeting, each with the parent's own RSVP link and entry
 * pass. Each stage goes out once; a stage that was missed (the meeting was
 * set up late) is skipped rather than sent next to the following one.
 */
class SendPtaMeetingReminders extends Command
{
    protected $signature = 'pta:meeting-reminders';

    protected $description = 'Send the scheduled PTA meeting reminders that are due';

    public function handle(PtaService $pta): int
    {
        $meetings = PtaMeeting::withoutGlobalScopes()->where('auto_reminders', true)->where('status', 'scheduled')
            ->whereBetween('meeting_date', [today(), today()->addDays(7)])->get();

        foreach ($meetings as $meeting) {
            $stage = $this->dueStage($meeting);
            if (! $stage || in_array($stage, (array) $meeting->reminders_sent, true)) {
                continue;
            }
            // Record first, so an overlapping run can never send the same stage twice.
            $meeting->update(['reminders_sent' => [...(array) $meeting->reminders_sent, $stage]]);
            $queued = $pta->sendMeetingReminder($meeting, School::find($meeting->school_id), $stage);
            $this->info("Meeting {$meeting->id}: {$stage} reminder queued for {$queued} members.");
        }

        return self::SUCCESS;
    }

    private function dueStage(PtaMeeting $meeting): ?string
    {
        $days = (int) today()->diffInDays($meeting->meeting_date, false);

        return match (true) {
            $days === 0 => now()->hour >= 7 && now()->lt($meeting->startsAt()) ? 'day' : null,
            $days >= 1 && $days <= 2 => now()->hour >= 9 ? '2d' : null,
            $days >= 6 && $days <= 7 => now()->hour >= 9 ? '7d' : null,
            default => null,
        };
    }
}
