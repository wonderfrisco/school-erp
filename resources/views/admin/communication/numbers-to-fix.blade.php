@extends('layouts.app')
@section('page_title', 'Phone numbers to fix')
@section('breadcrumb', 'Communication / Bulk SMS / Phone numbers to fix')

@section('content')
<div class="space-y-5">
    <div>
        <a href="{{ route('admin.communication.index') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">← Communication</a>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white mt-1">Phone numbers to fix</h1>
        <p class="text-sm text-gray-500">Numbers on record that SMS can’t use. Type the correct number on its row and save; the next SMS uses it. New entries are now checked as they are typed, so this list should only shrink.</p>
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
            @case('tidy') SMS already reaches these: they are read automatically. Tidying them leaves one number per field, and a second number moves to the student’s other guardian when that guardian has no usable number. Check the “Will become” column, then tidy them all at once. @break
            @case('abroad') Numbers outside Ghana. They are kept for calls and WhatsApp, but SMS through a Ghana provider can’t reach them, so Bulk SMS skips them. Nothing to fix unless the person now has a Ghana number. @break
        @endswitch
    </p>

    @if(session('success'))
    <div class="px-4 py-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 text-sm text-emerald-800 dark:text-emerald-300">{{ session('success') }}</div>
    @endif
    @if($errors->any())
    <div class="px-4 py-2.5 rounded-xl bg-red-50 dark:bg-red-500/10 text-sm text-red-700 dark:text-red-300">{{ $errors->first() }}</div>
    @endif

    @if($type === 'tidy' && $issues->whereNotNull('plan')->isNotEmpty() && ! request('q'))
    <form method="POST" action="{{ route('admin.communication.sms.numbers-to-fix.tidy') }}"
          onsubmit="return confirm('Tidy {{ $issues->whereNotNull('plan')->count() }} numbers as shown in the “Will become” column?')"
          class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 rounded-xl border border-emerald-200 dark:border-emerald-500/20 bg-emerald-50/60 dark:bg-emerald-500/5">
        @csrf
        <p class="text-sm text-emerald-900 dark:text-emerald-200"><b>{{ number_format($issues->whereNotNull('plan')->count()) }}</b> of these can be tidied automatically. The rest stay as they are; SMS still reads them.</p>
        <button class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">Tidy them all</button>
    </form>
    @endif

    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/60 dark:bg-white/3 text-left text-[11px] uppercase tracking-wide text-gray-500">
                    <tr><th class="px-5 py-2">Name</th><th class="px-5 py-2">Whose number</th><th class="px-5 py-2">As typed</th><th class="px-5 py-2">{{ $type === 'tidy' ? 'How it’s read' : ($type === 'abroad' ? 'Note' : 'Problem') }}</th>@if($type === 'tidy')<th class="px-5 py-2">Will become</th>@endif<th class="px-5 py-2">Correct number</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse($issues as $r)
                    <tr>
                        <td class="px-5 py-2 text-gray-800 dark:text-gray-100">{{ $r['who'] ?: '—' }}</td>
                        <td class="px-5 py-2 text-gray-500">{{ $r['role'] }}</td>
                        <td class="px-5 py-2 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $r['phone'] ?: '—' }}</td>
                        <td class="px-5 py-2 text-xs {{ $type === 'tidy' ? 'text-gray-500' : 'text-amber-700 dark:text-amber-400' }}">{{ $r['problem'] }}</td>
                        @if($type === 'tidy')
                        <td class="px-5 py-2 text-xs {{ $r['plan'] ? 'text-emerald-700 dark:text-emerald-400' : 'text-gray-400' }}">{{ $r['plan_text'] }}</td>
                        @endif
                        <td class="px-5 py-2 whitespace-nowrap">
                            @if($canFix[$r['kind']] ?? false)
                            <form method="POST" action="{{ route('admin.communication.sms.numbers-to-fix.update', [$r['kind'], $r['id']]) }}" class="flex flex-wrap items-center gap-1.5" style="max-width:17rem">
                                @csrf @method('PATCH')
                                <input type="tel" name="phone" data-phone required placeholder="024 123 4567" class="form-input text-sm py-1" style="width:9.5rem">
                                <button class="px-2.5 py-1 rounded-lg bg-gray-900 dark:bg-white/10 text-white text-xs font-semibold hover:bg-gray-700">Save</button>
                                <a href="{{ $r['url'] }}" class="text-xs text-gray-400 hover:text-emerald-700 ml-1" title="Open the record">Open</a>
                            </form>
                            @else
                            <a href="{{ $r['url'] }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">Open record →</a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="{{ $type === 'tidy' ? 6 : 5 }}" class="px-5 py-8 text-center text-sm text-gray-400">{{ request('q') ? 'Nothing matches your search.' : 'Nothing here — well done.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@include('partials.phone-check')
@endsection
