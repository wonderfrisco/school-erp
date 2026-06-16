<?php
namespace App\Events;
use App\Models\Letter;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LetterStatusChanged {
    use Dispatchable, SerializesModels;
    public function __construct(public readonly Letter $letter, public readonly string $oldStatus) {}
}
