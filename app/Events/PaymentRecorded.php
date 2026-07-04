<?php
namespace App\Events;
use App\Models\FinancePayment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentRecorded
{
    use Dispatchable, SerializesModels;
    public function __construct(public readonly FinancePayment $payment) {}
}
