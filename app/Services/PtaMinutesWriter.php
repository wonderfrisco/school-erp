<?php

namespace App\Services;

use App\Models\PtaMeeting;
use Illuminate\Support\Str;

/**
 * AI help for PTA meetings: a first draft of the minutes from what the system
 * knows (agenda, attendance, quorum, resolutions and any rough notes), and a
 * short follow-up SMS for parents who missed it, optionally in a Ghanaian
 * language. Uses the same Claude setup as the bulk SMS writing help.
 */
class PtaMinutesWriter extends SmsWriterService
{
    private const MINUTES_SYSTEM = <<<'PROMPT'
You draft the minutes of a Parent-Teacher Association (PTA) meeting at a Ghanaian senior high school, for the PTA secretary to check and edit. You get the facts the school's system holds, and sometimes the secretary's rough notes.

Write plain text minutes with short headings in capitals on their own lines, in this order: MEETING DETAILS, ATTENDANCE, OPENING, then one heading per agenda item that the notes or resolutions cover, RESOLUTIONS, ANY OTHER BUSINESS, CLOSING. Use formal, simple English as Ghanaian school minutes are written.

Use only the facts given. Never invent who said what, figures, times or decisions. Where the minutes need a detail you don't have (such as who opened the meeting with prayer, or the closing time), write a clear blank in square brackets, for example [name of chairperson] or [closing time], so the secretary can fill it in. Record every resolution with its vote counts and result exactly as given. No markdown symbols such as # or **.

In "note", tell the secretary in one sentence what they must fill in or check.
PROMPT;

    private const SUMMARY_SYSTEM = <<<'PROMPT'
You write one SMS from a Ghanaian senior high school's PTA to parents who missed a PTA meeting. You get the meeting details and its resolutions. Say briefly that they were missed, give the key decisions they need to know or act on (amounts, dates, what to do), and nothing else. The system adds a link to the full minutes after your text, so don't write a link or say "click".

Keep it to at most 300 characters in English. Use only facts given. Plain text only: no emoji, no markdown. In English use plain keyboard characters only (straight quotes, hyphens, three dots), because other characters make each SMS hold fewer letters and cost more.

When asked for a Ghanaian language, write it as people in Ghana write that language in text messages, using its own letters (such as ɛ and ɔ) where they belong, keeping it as short as a natural translation allows.

In "note", tell the sender in one short sentence anything to check before sending, such as that a translation should be read by a fluent speaker. Leave it empty when there is nothing to say.
PROMPT;

    /** @return array{text: string, note: string} */
    public function draftMinutes(PtaMeeting $meeting, array $stats, ?string $notes = null): array
    {
        $this->guard();

        return $this->clean($this->callModel(self::MINUTES_SYSTEM, $this->facts($meeting, $stats)
            .($notes ? "\n\nSecretary's rough notes:\n<notes>\n".Str::limit($notes, 8000)."\n</notes>" : '')));
    }

    /** @return array{text: string, note: string} */
    public function absenteeSummary(PtaMeeting $meeting, array $stats, ?string $language = null): array
    {
        $this->guard();
        $lang = $language ? (self::LANGUAGES[$language] ?? null) : null;

        return $this->clean($this->callModel(self::SUMMARY_SYSTEM, $this->facts($meeting, $stats)
            ."\n\nWrite the SMS in ".($lang ?: 'English').'.'));
    }

    private function guard(): void
    {
        if (! self::enabled()) {
            throw new \RuntimeException('AI writing help is not set up for this school.');
        }
    }

    private function clean(array $result): array
    {
        $text = trim((string) ($result['text'] ?? ''));
        if ($text === '') {
            throw new \RuntimeException('The AI could not write a draft. Try again.');
        }

        return ['text' => $text, 'note' => trim((string) ($result['note'] ?? ''))];
    }

    private function facts(PtaMeeting $meeting, array $stats): string
    {
        $meeting->loadMissing('resolutions');
        $lines = [
            'School: '.(current_school()?->name ?? ''),
            'Meeting: '.$meeting->title.' ('.(PtaMeeting::TYPES[$meeting->type] ?? $meeting->type).' meeting)',
            'Date: '.$meeting->meeting_date->format('l j F Y').', '.$meeting->timeRange(),
            'Venue: '.($meeting->venue ?: 'not recorded'),
            'Invited: '.app(PtaAudienceService::class)->describe($meeting->audience).' ('.$stats['total'].' parents)',
            'Members present: '.$stats['present'].' of '.$stats['total'].' invited',
            'Quorum: '.$stats['quorum_pct'].'% of '.$stats['active'].' '.($stats['quorum_of'] ?? 'members').' = '.$stats['quorum_needed'].' needed; '.($stats['quorum_met'] ? 'met' : 'NOT met'),
        ];
        if ($agenda = $meeting->agendaItems()) {
            $lines[] = "Agenda:\n".collect($agenda)->map(fn ($a, $i) => ($i + 1).'. '.$a)->implode("\n");
        }
        $lines[] = $meeting->resolutions->isEmpty() ? 'Resolutions: none recorded' : "Resolutions:\n".$meeting->resolutions->values()
            ->map(fn ($r, $i) => ($i + 1).'. '.$r->description.' - '.$r->votes_yes.' for, '.$r->votes_no.' against, '
                .$r->votes_abstain.' abstained - '.strtoupper($r->result).($r->deadline ? ' - deadline '.$r->deadline->format('j M Y') : ''))
            ->implode("\n");

        return "<facts>\n".implode("\n", $lines)."\n</facts>";
    }
}
