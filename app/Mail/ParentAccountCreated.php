<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ParentAccountCreated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $parentName,
        public string $studentName,
        public string $email,
        public string $password,
    ) {}

    public function build(): static
    {
        return $this->subject("Your Parent Portal Account — {$this->studentName}")
            ->view('emails.parent-account-created');
    }
}
