<?php
namespace App\Events;
use App\Models\House;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class HouseCapacityWarning {
    use Dispatchable, SerializesModels;
    public function __construct(public readonly House $house) {}
}
