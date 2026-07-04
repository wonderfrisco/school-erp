<?php
namespace App\Services;

use App\Models\Letter;
use App\Models\LetterLog;

class LetterActivityService
{
    public function log(Letter $letter, string $event, array $payload = [], ?int $userId = null): void
    {
        try {
            LetterLog::create([
                'school_id' => $letter->school_id,
                'letter_id' => $letter->id,
                'user_id'   => $userId ?? auth()->id(),
                'event'     => $event,
                'payload'   => $payload ?: null,
            ]);
        } catch (\Throwable) {
            // Never break the main request
        }
    }

    public function logStatusChange(Letter $letter, string $oldStatus, string $newStatus): void
    {
        $this->log($letter, 'status_changed', ['from' => $oldStatus, 'to' => $newStatus]);
    }

    public function logComment(Letter $letter, int $commentId): void
    {
        $this->log($letter, 'comment_added', ['comment_id' => $commentId]);
    }

    public function logAttachment(Letter $letter, string $fileName): void
    {
        $this->log($letter, 'attachment_added', ['file_name' => $fileName]);
    }

    public function logEscalation(Letter $letter): void
    {
        $this->log($letter, 'escalated', ['escalation_count' => $letter->escalation_count], null);
    }

    public function logNotification(Letter $letter, string $method): void
    {
        $this->log($letter, 'notified', ['method' => $method]);
    }

    public function logReplyGenerated(Letter $letter): void
    {
        $this->log($letter, 'reply_generated');
    }
}
