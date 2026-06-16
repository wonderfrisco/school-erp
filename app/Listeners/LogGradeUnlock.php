<?php
namespace App\Listeners;
use App\Events\GradesUnlocked;
use App\Services\AuditService;

class LogGradeUnlock {
    public function __construct(private AuditService $audit) {}
    public function handle(GradesUnlocked $event): void {
        $this->audit->log('grade.unlocked', null, null, [
            'class_id'      => $event->classId,
            'term_id'       => $event->termId,
            'justification' => $event->justification,
        ]);
    }
}
