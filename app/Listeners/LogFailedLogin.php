<?php
namespace App\Listeners;
use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Auth\Events\Failed;

class LogFailedLogin {
    public function handle(Failed $event): void {
        if ($event->user) {
            LoginHistory::create([
                'user_id'    => $event->user->id,
                'school_id'  => $event->user->school_id,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'login_at'   => now(),
                'status'     => 'failed',
            ]);
            $event->user->incrementFailedLogins();
        }
    }
}
