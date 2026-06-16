<?php
namespace App\Listeners;
use App\Events\InventoryLowStock;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Notifications\InventoryLowStockNotification;

class HandleInventoryLowStock implements ShouldQueue {
    public string $queue = 'notifications';
    public int $tries = 3;

    public function __construct(private SmsService $sms) {}

    public function handle(InventoryLowStock $event): void {
        $item   = $event->item;
        $batch  = $event->batch;
        $school = $item->school;

        $msg = "LOW STOCK ALERT at {$school->name}: {$item->name} has only {$batch->quantity_remaining} {$item->unit_of_measurement} remaining (reorder level: {$item->reorder_level}). Please restock.";

        $targets = User::where('school_id', $school->id)
            ->whereHas('roles', fn($q) => $q->whereIn('name', ['school_admin','storekeeper']))
            ->get();

        foreach ($targets as $user) {
            if ($user->phone) $this->sms->send($user->phone, $msg, $school);
            $user->notify(new InventoryLowStockNotification($item, $batch));
        }
    }
}
