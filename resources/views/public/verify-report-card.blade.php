<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Report Card Check</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
<div class="max-w-lg w-full">
    <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
        @if(!$card)
        <div class="bg-red-600 p-6 text-white text-center">
            <h1 class="text-2xl font-bold">Not found</h1>
            <p class="text-red-100 mt-1">No report card matches this code.</p>
        </div>
        <div class="p-6 text-sm text-gray-600">
            The QR code may be damaged, or the card was not issued by the school. Contact the school to confirm.
        </div>
        @else
        @php $published = (bool) $card->published_at; @endphp
        <div class="{{ $published ? 'bg-emerald-600' : 'bg-amber-500' }} p-6 text-white text-center">
            <h1 class="text-2xl font-bold">{{ $published ? 'Genuine report card' : 'Not yet issued' }}</h1>
            <p class="mt-1 {{ $published ? 'text-emerald-100' : 'text-amber-50' }}">
                {{ $published ? 'These are the results held by the school. Compare them with the printed card.' : 'The school has this report card on record but has not released it yet.' }}
            </p>
        </div>
        <div class="p-6 space-y-4">
            <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                <dt class="text-gray-500">School</dt><dd class="font-semibold text-right">{{ $card->student->school?->name }}</dd>
                <dt class="text-gray-500">Student</dt><dd class="font-semibold text-right">{{ $card->student->full_name }}</dd>
                <dt class="text-gray-500">Index number</dt><dd class="font-mono text-right">{{ $card->student->index_number }}</dd>
                <dt class="text-gray-500">Class</dt><dd class="font-semibold text-right">{{ $card->class?->name ?? '—' }}</dd>
                <dt class="text-gray-500">Term</dt><dd class="font-semibold text-right">{{ $card->term?->name }} · {{ $card->academicYear?->name }}</dd>
                <dt class="text-gray-500">Average</dt><dd class="font-semibold text-right">{{ $average !== null ? number_format($average, 1) : '—' }}</dd>
                <dt class="text-gray-500">Total</dt><dd class="font-semibold text-right">{{ number_format($total, 1) }}</dd>
                <dt class="text-gray-500">Position</dt><dd class="font-semibold text-right">{{ $position ? $position.' of '.$classSize : '—' }}</dd>
                @if($published)
                <dt class="text-gray-500">Issued</dt><dd class="text-right">{{ $card->published_at->format('d M Y') }}</dd>
                @endif
            </dl>
            @if($published && $grades->isNotEmpty())
            <table class="w-full text-sm border-t border-gray-100">
                <thead><tr class="text-xs text-gray-500"><th class="text-left py-2">Subject</th><th class="text-right">Score</th><th class="text-right">Grade</th></tr></thead>
                <tbody>
                @foreach($grades as $g)
                <tr class="border-t border-gray-50">
                    <td class="py-1.5">{{ $g->subject?->name }}</td>
                    <td class="text-right tabular-nums">{{ $g->subject_remark === 'Absent' ? 'ABS' : number_format((float) $g->total_score, 1) }}</td>
                    <td class="text-right font-semibold">{{ $g->subject_remark === 'Absent' ? '—' : $g->grade }}</td>
                </tr>
                @endforeach
                </tbody>
            </table>
            @endif
            <p class="text-xs text-gray-400">Code {{ $card->verify_code }}</p>
        </div>
        @endif
    </div>
</div>
</body>
</html>
