<?php
namespace App\Events;
use App\Models\Document;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StudentDocumentStatusChanged {
    use Dispatchable, SerializesModels;
    public function __construct(public readonly Document $document, public readonly string $status) {}
}
