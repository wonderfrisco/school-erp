<?php
namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WelcomeUser extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User   $user,
        public string $plainPassword,
        public string $loginUrl,
    ) {}

    public function build(): static
    {
        $school = $this->user->school?->name ?? config('app.name');

        return $this->subject("Welcome to {$school} — Your Login Details")
                    ->view('emails.welcome-user');
    }
}
