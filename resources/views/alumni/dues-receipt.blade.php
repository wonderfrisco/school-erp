@include('alumni._receipt', [
    'number'    => $payment->receipt_number,
    'kind'      => 'Dues receipt',
    'amount'    => $payment->amount,
    'back'      => route('alumni.dues', $school->slug),
    'backLabel' => 'Back to dues',
    'rows'      => [
        'Receipt no.'   => $payment->receipt_number,
        'Date'          => $payment->paid_at?->format('d M Y, g:i A'),
        'Received from' => $alumni->full_name,
        'Year group'    => 'Class of '.$alumni->graduation_year,
        'For'           => $payment->due?->title,
        'Method'        => $payment->methodLabel().($payment->channel ? ' ('.str_replace('_', ' ', $payment->channel).')' : ''),
        'Reference'     => $payment->reference,
    ],
])
