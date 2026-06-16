<?php
namespace App\Events;
use App\Models\DisciplineRecord;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DisciplineRecordCreated {
    use Dispatchable, SerializesModels;
    public function __construct(public readonly DisciplineRecord $record) {}
}
