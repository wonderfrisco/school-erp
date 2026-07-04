<?php
namespace App\Events;
use App\Models\HealthVisit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class HealthVisitRecorded
{
    use Dispatchable, SerializesModels;
    public function __construct(public readonly HealthVisit $visit) {}
}
