@include('alumni._receipt', [
    'number'    => $donation->receipt_number,
    'kind'      => 'Donation receipt',
    'amount'    => $donation->amount,
    'back'      => route('alumni.giving', $school->slug),
    'backLabel' => 'Back to giving',
    'thanks'    => 'Thank you for giving back to your school.',
    'rows'      => [
        'Receipt no.'   => $donation->receipt_number,
        'Date'          => $donation->paid_at?->format('d M Y, g:i A'),
        'Received from' => $alumni->full_name,
        'Year group'    => 'Class of '.$alumni->graduation_year,
        'Project'       => $donation->project?->title,
        'Method'        => $donation->methodLabel().($donation->channel ? ' ('.str_replace('_', ' ', $donation->channel).')' : ''),
        'Reference'     => $donation->reference,
    ],
])
