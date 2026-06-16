<?php
namespace App\Listeners;
use App\Events\InventoryExpiring;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Notifications\InventoryExpiryNotification;

class HandleInventoryExpiring implements ShouldQueue {
    public string $queue = 'notifications';
    public int $tries = 3;

    public function __construct(private SmsService $sms) {}

    public function handle(InventoryExpiring $event): void {
        $batch  = $event->batch->load('item.school');
        $school = $batch->item->school;
        $days   = $event->daysLeft;

        $urgency = $days <= 0 ? 'EXPIRED' : ($days <= 7 ? 'EXPIRING IN 7 DAYS' : 'EXPIRING IN 30 DAYS');
        $expDate = $batch->expiry_date->format('d/m/Y');

        $msg = "INVENTORY {$urgency} at {$school->name}: {$batch->item->name} (Batch: {$batch->batch_number}) expires on {$expDate}. Qty remaining: {$batch->quantity_remaining}.";

        $targets = User::where('school_id', $school->id)
            ->whereHas('roles', fn($q) => $q->whereIn('name', ['school_admin','storekeeper']))
            ->get();

        foreach ($targets as $user) {
            if ($user->phone) $this->sms->send($user->phone, $msg, $school);
            $user->notify(new InventoryExpiryNotification($batch, $days));
        }
    }
}
