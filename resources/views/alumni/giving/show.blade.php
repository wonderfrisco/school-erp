@extends('alumni.layout')
@section('page_title', $project->title)

@section('content')
@php $cur = school_currency(); @endphp
<a href="{{ route('alumni.giving', $school->slug) }}" class="text-xs font-semibold text-emerald-600 hover:underline">← All projects</a>

@error('payment')
<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
@enderror

<div class="grid md:grid-cols-5 gap-5">
    <div class="md:col-span-3 space-y-5">
        <div class="card">
            <h1 class="text-xl font-black text-slate-900">{{ $project->title }}</h1>
            @if($project->summary)<p class="text-sm text-slate-500 mt-1">{{ $project->summary }}</p>@endif
            <div class="h-3 rounded-full bg-slate-100 overflow-hidden mt-4"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $project->progress() }}%"></div></div>
            <div class="flex justify-between text-sm mt-2">
                <span><strong class="text-slate-900 tabular-nums">{{ $cur }} {{ number_format($project->raised(), 2) }}</strong> <span class="text-slate-400">of {{ $cur }} {{ number_format($project->target_amount, 2) }}</span></span>
                <span class="text-slate-500">{{ number_format($donorCount) }} {{ Str::plural('donor', $donorCount) }}</span>
            </div>
            @if($project->ends_on && $project->acceptsDonations())
            <p class="text-xs text-slate-400 mt-1">Closes {{ $project->ends_on->format('d M Y') }}</p>
            @endif
            @if($project->description)<div class="text-sm text-slate-700 mt-4 whitespace-pre-line leading-relaxed">{{ $project->description }}</div>@endif
        </div>

        @if($project->show_donor_wall)
        <div class="card">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Donor wall</h2>
            @forelse($wall as $d)
            <div class="py-2 {{ !$loop->last ? 'border-b border-slate-50' : '' }}">
                <div class="flex justify-between gap-3">
                    <p class="text-sm font-semibold text-slate-900">{{ $d->wallName() }}
                        @if(!$d->is_anonymous && $d->alumni)<span class="text-xs font-normal text-slate-400">· Class of {{ $d->alumni->graduation_year }}</span>@endif</p>
                    @if($project->show_amounts)<p class="text-sm font-semibold text-slate-700 tabular-nums">{{ $cur }} {{ number_format($d->amount, 2) }}</p>@endif
                </div>
                @if($d->message)<p class="text-xs text-slate-500 italic mt-0.5">“{{ $d->message }}”</p>@endif
            </div>
            @empty
            <p class="text-sm text-slate-400">Be the first to give.</p>
            @endforelse
        </div>
        @endif
    </div>

    <div class="md:col-span-2">
        <div class="card md:sticky md:top-20">
            @if(!$project->acceptsDonations())
            <p class="text-sm font-semibold text-slate-700">This project is not taking donations right now.</p>
            @elseif(!$onlineEnabled)
            <p class="text-sm font-semibold text-slate-700">Online giving is not available yet.</p>
            <p class="text-xs text-slate-500 mt-1">To give, please contact your year group leader or the association executives.</p>
            @else
            <form method="POST" action="{{ route('alumni.giving.donate', [$school->slug, $project]) }}" class="space-y-3" x-data="{ amount: @js(old('amount', '')) }">
                @csrf
                <h2 class="text-sm font-bold text-slate-900">Make a gift</h2>
                <div class="grid grid-cols-4 gap-2">
                    @foreach([50, 100, 200, 500] as $preset)
                    <button type="button" @click="amount = {{ $preset }}" :class="amount == {{ $preset }} ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-200'"
                            class="h-10 rounded-xl border text-sm font-semibold">{{ $preset }}</button>
                    @endforeach
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Amount ({{ $cur }})</label>
                    <input type="number" name="amount" x-model="amount" step="0.01" min="{{ $min }}" required
                           class="mt-1 w-full h-11 rounded-xl border border-slate-200 px-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    @error('amount')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Message <span class="font-normal text-slate-400">(optional, shown on the wall)</span></label>
                    <input type="text" name="message" value="{{ old('message') }}" maxlength="255"
                           class="mt-1 w-full h-11 rounded-xl border border-slate-200 px-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous')) class="rounded border-slate-300">
                    Give anonymously
                </label>
                <button class="btn-primary w-full">Give<span x-show="amount" x-text="' {{ $cur }} ' + Number(amount).toFixed(2)"></span></button>
                <p class="text-[11px] text-slate-400">Paid securely through Paystack (Mobile Money or card), straight to the association's account.</p>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
