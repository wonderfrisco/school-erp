<?php
namespace App\Listeners;
use App\Events\HouseCapacityWarning;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use App\Notifications\HouseNearCapacityNotification;

class HandleHouseCapacityWarning implements ShouldQueue {
    public string $queue = 'notifications';
    public int $tries = 3;

    public function __construct(private SmsService $sms) {}

    public function handle(HouseCapacityWarning $event): void {
        $house  = $event->house;
        $school = $house->school;
        $pct    = $house->occupancy_percentage;

        $msg = "ALERT: {$house->name} House at {$school->name} is at {$pct}% capacity ({$house->current_count}/{$house->capacity} students). Action required.";

        // Notify school_admin and relevant senior house master/mistress
        $admins = User::where('school_id', $school->id)
            ->whereHas('roles', fn($q) => $q->whereIn('name', ['school_admin','senior_house_master','senior_house_mistress']))
            ->get();

        foreach ($admins as $admin) {
            if ($admin->phone) $this->sms->send($admin->phone, $msg, $school);
            $admin->notify(new HouseNearCapacityNotification($house));
        }
    }
}
