@extends('layouts.app')
@section('page_title', 'Phone numbers to fix')
@section('breadcrumb', 'Communication / Bulk SMS / Phone numbers to fix')

@section('content')
<div class="space-y-5">
    <div>
        <a href="{{ route('admin.communication.index') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">← Communication</a>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white mt-1">Phone numbers to fix</h1>
        <p class="text-sm text-gray-500">Numbers on record that SMS can’t use. Open the record, correct the number, and it is picked up by the next SMS — nothing else to do.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @foreach(\App\Services\PhoneFixService::TYPES as $key => $label)
        <a href="{{ route('admin.communication.sms.numbers-to-fix', ['type' => $key]) }}"
           class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold border {{ $type === $key ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-300 hover:border-gray-300' }}">
            {{ $label }}
            <span class="px-1.5 rounded-full {{ $type === $key ? 'bg-white/25' : 'bg-gray-100 dark:bg-white/10' }}">{{ number_format($counts[$key]) }}</span>
        </a>
        @endforeach
        <form method="GET" class="ml-auto">
            <input type="hidden" name="type" value="{{ $type }}">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or number" class="form-input text-sm" style="width:14rem">
        </form>
    </div>

    <p class="text-xs text-gray-500">
        @switch($type)
            @case('fix') Something is typed in the phone field, but no Ghana number can be read from it. These people get no SMS. @break
            @case('missing') The student’s first guardian has no phone number: no SMS, and no parent sign-in code. @break
            @case('tidy') SMS already reaches these — they are read automatically — but tidying them to one number per field avoids surprises. Second numbers are only texted when “Text every number on record” is ticked in Bulk SMS. @break
        @endswitch
    </p>

    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/60 dark:bg-white/3 text-left text-[11px] uppercase tracking-wide text-gray-500">
                    <tr><th class="px-5 py-2">Name</th><th class="px-5 py-2">Whose number</th><th class="px-5 py-2">As typed</th><th class="px-5 py-2">{{ $type === 'tidy' ? 'How it’s read' : 'Problem' }}</th><th class="px-5 py-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse($issues as $r)
                    <tr>
                        <td class="px-5 py-2 text-gray-800 dark:text-gray-100">{{ $r['who'] ?: '—' }}</td>
                        <td class="px-5 py-2 text-gray-500">{{ $r['role'] }}</td>
                        <td class="px-5 py-2 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $r['phone'] ?: '—' }}</td>
                        <td class="px-5 py-2 text-xs {{ $type === 'tidy' ? 'text-gray-500' : 'text-amber-700 dark:text-amber-400' }}">{{ $r['problem'] }}</td>
                        <td class="px-5 py-2 text-right whitespace-nowrap"><a href="{{ $r['url'] }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">Edit record →</a></td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-gray-400">{{ request('q') ? 'Nothing matches your search.' : 'Nothing here — well done.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
