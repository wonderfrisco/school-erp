<?php
namespace App\Jobs;
use App\Models\{Student,User};
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};
use Illuminate\Support\Facades\Mail;

class SendParentWelcomeEmail implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 3;

    public function __construct(
        private User $user,
        private Student $student,
        private string $password
    ) {}

    public function handle(): void {
        Mail::send('emails.parent-welcome', [
            'user'    => $this->user,
            'student' => $this->student,
            'school'  => $this->student->school,
            'password'=> $this->password,
            'url'     => config('app.url'),
        ], function($m) {
            $m->to($this->user->email)
              ->subject("Welcome to {$this->student->school->name} — Parent Portal Access");
        });
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendParentWelcomeEmail permanently failed: user=$this->user->id: ' . $e->getMessage());
    }
}