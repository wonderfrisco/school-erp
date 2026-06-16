<?php
namespace App\Listeners;
use App\Events\GradesLocked;
use App\Services\AuditService;

class LogGradeLock {
    public function __construct(private AuditService $audit) {}
    public function handle(GradesLocked $event): void {
        $this->audit->log('grade.locked', null, null, [
            'class_id' => $event->classId,
            'term_id'  => $event->termId,
        ]);
    }
}
