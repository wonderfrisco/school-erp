{{-- Instalment plan on a member's profile: the schedule, or a form to make one. --}}
@if($plan)
<div class="pt-pf-st">Instalment plan <b>{{ $progress['pct'] }}%</b>
    @canany(['manage_pta', 'collect_pta_dues'])
    <form method="POST" action="{{ route('admin.pta.instalments.cancel', $plan) }}" style="margin-left:auto" onsubmit="return confirm('Cancel this instalment plan? The bills stay as they are.')">
        @csrf @method('DELETE')
        <button type="submit" class="ax-link" style="background:none;border:0;padding:0;cursor:pointer;font-size:12px;text-transform:none;letter-spacing:0">Cancel plan</button>
    </form>
    @endcanany
</div>
@if($plan->note)<div class="pt-help" style="margin:-4px 0 8px">{{ $plan->note }}</div>@endif
@include('pta._plan-schedule', ['progress' => $progress, 'money' => $money])
<div class="pt-help" style="margin-top:6px">{{ $plan->remind ? 'A text goes to the parent '.\App\Services\PtaInstalmentService::REMIND_DAYS_BEFORE.' days before each part.' : 'No reminder texts for this plan.' }} Any payment counts towards the next part.</div>
@else
<details>
    <summary class="pt-pf-st" style="cursor:pointer;list-style:none">Instalment plan <span class="ax-link" style="margin-left:auto;font-size:12px;text-transform:none;letter-spacing:0">Split {{ $money($owed) }} into parts →</span></summary>
    <form method="POST" action="{{ route('admin.pta.instalments.store', $member) }}" class="pt-stack" style="gap:10px;margin-top:6px">
        @csrf
        <div class="pt-g2">
            <div><label class="pt-f" for="ip-parts">Parts</label>
                <select id="ip-parts" name="parts" class="pt-fi">@foreach(range(2, 12) as $n)<option value="{{ $n }}" @selected($n === 3)>{{ $n }} parts · about {{ $money(floor($owed / $n * 100) / 100) }}</option>@endforeach</select></div>
            <div><label class="pt-f" for="ip-every">How often</label>
                <select id="ip-every" name="interval" class="pt-fi">@foreach(\App\Services\PtaInstalmentService::INTERVALS as $k => $v)<option value="{{ $k }}" @selected($k === 'month')>{{ $v }}</option>@endforeach</select></div>
        </div>
        <div class="pt-g2">
            <div><label class="pt-f" for="ip-start">First part due</label><input id="ip-start" type="date" name="start" required class="pt-fi" value="{{ today()->addWeek()->toDateString() }}" min="{{ today()->toDateString() }}"></div>
            <div><label class="pt-f" for="ip-note">Note <small>optional</small></label><input id="ip-note" type="text" name="note" maxlength="150" class="pt-fi" placeholder="e.g. Agreed with the father"></div>
        </div>
        <label style="display:flex;gap:8px;align-items:center;font-size:12.8px"><input type="checkbox" name="remind" value="1" checked> Text the parent {{ \App\Services\PtaInstalmentService::REMIND_DAYS_BEFORE }} days before each part</label>
        <div><button type="submit" class="ax-tb ax-tb-primary">Make plan</button></div>
    </form>
</details>
@endif
