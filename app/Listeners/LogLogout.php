<?php
namespace App\Listeners;
use App\Models\LoginHistory;
use Illuminate\Auth\Events\Logout;

class LogLogout {
    public function handle(Logout $event): void {
        LoginHistory::where('user_id', $event->user->id)
            ->whereNull('logout_at')
            ->latest('login_at')
            ->first()
            ?->update(['logout_at' => now()]);
    }
}
