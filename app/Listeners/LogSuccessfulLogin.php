<?php
namespace App\Listeners;
use App\Models\LoginHistory;
use Illuminate\Auth\Events\Login;

class LogSuccessfulLogin {
    public function handle(Login $event): void {
        LoginHistory::create([
            'user_id'    => $event->user->id,
            'school_id'  => $event->user->school_id,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'login_at'   => now(),
            'status'     => 'success',
        ]);
        $event->user->resetFailedLogins();
    }
}
