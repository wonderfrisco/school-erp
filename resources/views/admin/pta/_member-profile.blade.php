{{-- Member profile panel, loaded into the drawer on the Members page. --}}
@php
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $initials = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($n) => 'hsl('.(crc32((string) $n) % 360).' 62% 42%)';
    $name     = $member->user?->name ?? 'Unknown member';
    $roles    = \App\Models\PtaMember::ROLES;
    $owed     = (float) $dues->sum(fn ($d) => max(0, $d->amount - $d->paid_amount));
    $paid     = (float) $dues->sum('paid_amount');
    $came     = $attendance->where('attended', true)->count();
    $rate     = $attendance->count() ? (int) round($came / $attendance->count() * 100) : null;
    $email    = $member->user?->email;
    $realEmail = $email && ! str_ends_with($email, '.invalid');
    $rel      = fn ($r) => ucfirst(str_replace('_', ' ', (string) $r));
    $duePill  = ['paid' => 'p-active', 'partial' => 'p-never', 'unpaid' => 'p-red'];
    $editData = ['url' => route('admin.pta.members.update', $member), 'name' => $name, 'role' => $member->role, 'status' => $member->status, 'occupation' => $member->occupation ?? '', 'workplace' => $member->workplace ?? ''];
@endphp

<div class="pt-pf-h">
    <span class="ax-av" style="--h: {{ $hue($name) }};width:52px;height:52px;border-radius:15px;font-size:17px">{{ $initials($name) }}</span>
    <div class="min-w-0 flex-1">
        <div class="pt-dlg-t" style="font-size:17px">{{ $name }}</div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:5px">
            <span class="ax-pill {{ $member->isExecutive() ? 'p-idle' : 'p-none' }}" style="height:22px;font-size:11px">{{ $roles[$member->role] ?? ucfirst($member->role) }}</span>
            <span class="ax-pill {{ $member->status === 'active' ? 'p-active' : ($member->status === 'suspended' ? 'p-red' : 'p-none') }}" style="height:22px;font-size:11px"><i></i>{{ ucfirst($member->status) }}</span>
        </div>
    </div>
    <button type="button" class="pt-dlg-x" @click="closeProfile()" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
</div>

<div class="pt-pf-b">
    <div class="pt-pf-facts">
        <div><span>Phone</span>@if($member->user?->phone)<a href="tel:{{ $member->user->phone }}">{{ $member->user->phone }}</a>@else<b style="color:var(--ax-faint)">None</b>@endif</div>
        <div><span>Email</span><b class="truncate" style="{{ $realEmail ? '' : 'color:var(--ax-faint)' }}">{{ $realEmail ? $email : 'None' }}</b></div>
        <div><span>Occupation</span><b class="truncate">{{ $member->occupation ?: ($guardian ?: '—') }}</b></div>
        <div><span>Member since</span><b>{{ $member->joined_at ? \Illuminate\Support\Carbon::parse($member->joined_at)->format('j M Y') : '—' }}</b></div>
    </div>

    <div class="pt-pf-stats">
        <div><b style="{{ $owed > 0 ? 'color:var(--ax-red)' : '' }}">{{ $owed > 0 ? $money($owed) : 'Clear' }}</b><span>owed</span></div>
        <div><b>{{ $money($paid) }}</b><span>paid</span></div>
        <div><b>{{ $rate === null ? '—' : $rate.'%' }}</b><span>attendance</span></div>
    </div>

    {{-- Children --}}
    <section class="pt-pf-s">
        @php $current = $kids->where('is_active', true)->count(); @endphp
        <div class="pt-pf-st">{{ $kids->count() === 1 ? 'Child' : 'Children' }} <b>{{ $kids->count() }}</b></div>
        <div class="pt-help" style="margin:-4px 0 10px">First guardian of {{ $current === 1 ? 'this child' : 'these children' }}. PTA dues are billed per child: {{ $current }} current {{ Str::plural('child', $current) }}.</div>
        @forelse($kids as $k)
        <div class="pt-kid">
            <div style="display:flex;align-items:flex-start;gap:10px">
                <span class="ax-av" style="--h: {{ $hue($k->full_name) }};width:34px;height:34px;border-radius:10px;font-size:12px">{{ $initials($k->full_name) }}</span>
                <div class="min-w-0 flex-1">
                    <a href="{{ route('admin.admission.show', $k->id) }}" class="pt-row-t" style="display:block">{{ $k->full_name }}</a>
                    <div class="pt-row-s">
                        {{ $k->class_name ?: 'No class' }} · linked as {{ strtolower($rel($k->relationship)) }}
                        @if(! $k->is_active) · <b style="color:var(--ax-amber)">has left the school</b>@endif
                    </div>
                </div>
            </div>
            @php $co = $others[$k->id] ?? collect(); @endphp
            @if($co->isNotEmpty())
            <div class="pt-co">
                @foreach($co as $o)
                <div class="pt-co-r">
                    <span class="pt-co-l">{{ $rel($o->relationship) }}</span>
                    <span class="pt-co-n">{{ $o->name }}</span>
                    @if($o->phone_number)<a href="tel:{{ $o->phone_number }}" class="pt-co-p">{{ $o->phone_number }}</a>@endif
                    <span class="ax-pill p-never" style="height:19px;font-size:10px;margin-left:auto">{{ $o->priority === 'primary' ? 'First guardian' : 'Second guardian' }}</span>
                </div>
                @endforeach
            </div>
            @else
            <div class="pt-help" style="margin:6px 0 0 44px">No other parent or guardian on record.</div>
            @endif
        </div>
        @empty
        <div class="ax-empty">No children are linked to this member's account.</div>
        @endforelse
    </section>

    {{-- Dues --}}
    <section class="pt-pf-s">
        <div class="pt-pf-st">Dues <b>{{ $dues->count() }}</b>
            <span style="margin-left:auto;display:flex;gap:12px;font-size:12px;text-transform:none;letter-spacing:0">
                @if($dues->isNotEmpty())<a href="{{ route('admin.pta.members.statement', $member) }}" target="_blank" class="ax-link">Statement</a>@endif
                @if($owed > 0)<a href="{{ route('admin.pta.finance', ['q' => $member->user?->phone ?: $name]) }}" class="ax-link">Record a payment →</a>@endif
            </span>
        </div>
        @forelse($dues as $d)
        <div class="pt-row" style="padding:8px 0">
            <div class="min-w-0 flex-1">
                <div class="pt-row-t">{{ $d->name() }}</div>
                <div class="pt-row-s">{{ $money($d->paid_amount) }} paid of {{ $money($d->amount) }}@if($d->payment_date) · last paid {{ \Illuminate\Support\Carbon::parse($d->payment_date)->format('j M Y') }}@endif</div>
            </div>
            @if($d->isWaived())<span class="ax-pill p-none" style="height:21px;font-size:10.5px" title="{{ $d->waive_reason }}">Waived</span>@else<span class="ax-pill {{ $duePill[$d->status] ?? 'p-none' }}" style="height:21px;font-size:10.5px">{{ $d->status === 'partial' ? 'Part paid' : ucfirst($d->status) }}</span>@endif
        </div>
        @empty
        <div class="ax-empty">Not billed yet.</div>
        @endforelse
    </section>

    {{-- Payments --}}
    @if($payments->isNotEmpty())
    <section class="pt-pf-s">
        <div class="pt-pf-st">Payments <b>{{ $payments->count() }}</b></div>
        @foreach($payments as $p)
        <div class="pt-row" style="padding:7px 0;{{ $p->isReversed() ? 'opacity:.6' : '' }}">
            <div class="min-w-0 flex-1">
                <div class="pt-row-t" style="font-size:12.8px">@canany(['manage_pta', 'collect_pta_dues'])<a href="{{ route('admin.pta.payments.receipt', $p) }}" target="_blank" class="ax-link">{{ $p->receipt_number }}</a>@else{{ $p->receipt_number }}@endcanany</div>
                <div class="pt-row-s">{{ $p->paid_at?->format('j M Y') }} · {{ $p->methodLabel() }}@if($p->recorder) · by {{ $p->recorder->name }}@endif @if($p->isReversed())· <b style="color:var(--ax-red)">Reversed</b>@endif</div>
            </div>
            <span class="pt-amt" style="{{ $p->isReversed() ? 'text-decoration:line-through' : '' }}">{{ $money($p->amount) }}</span>
        </div>
        @endforeach
    </section>
    @endif

    {{-- Instalment plan --}}
    @if($plan || ($owed > 0 && auth()->user()->canAny(['manage_pta', 'collect_pta_dues'])))
    <section class="pt-pf-s" id="instalments">
        @include('admin.pta._instalment-plan', ['plan' => $plan, 'progress' => $planProgress, 'member' => $member, 'owed' => $owed, 'money' => $money])
    </section>
    @endif

    {{-- Attendance --}}
    <section class="pt-pf-s">
        <div class="pt-pf-st">Meetings <b>{{ $came }} of {{ $attendance->count() }}</b></div>
        @forelse($attendance->take(6) as $a)
        <div class="pt-row" style="padding:7px 0">
            <span class="pt-dot {{ $a->attended ? 'y' : 'n' }}">
                @if($a->attended)<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>@else<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>@endif
            </span>
            <div class="min-w-0 flex-1"><div class="pt-row-t truncate" style="font-size:12.8px">{{ $a->meeting?->title }}</div>
                <div class="pt-row-s" style="margin:0">@if($a->attended){{ $a->checked_in_at ? 'In at '.$a->checked_in_at->format('H:i').($a->isLate() ? ' · late' : '') : 'Present' }}{{ $a->check_in_method ? ' · '.strtolower(\App\Models\PtaMeetingAttendance::METHODS[$a->check_in_method] ?? '') : '' }}@else{{ ['yes' => 'Said yes, didn’t come', 'no' => 'Said they couldn’t come', 'maybe' => 'Said maybe'][$a->rsvp_status] ?? 'No reply' }}@endif</div></div>
            <span class="pt-row-s" style="margin:0;white-space:nowrap">{{ $a->meeting?->meeting_date?->format('j M Y') }}</span>
        </div>
        @empty
        <div class="ax-empty">No completed meetings yet.</div>
        @endforelse
    </section>

    @if($gifts->isNotEmpty())
    <section class="pt-pf-s">
        <div class="pt-pf-st">Donations <b>{{ $money($gifts->sum('amount')) }}</b></div>
        @foreach($gifts->take(5) as $g)
        <div class="pt-row" style="padding:7px 0">
            <div class="min-w-0 flex-1"><div class="pt-row-t" style="font-size:12.8px">{{ $g->purpose ?: 'General fund' }}</div><div class="pt-row-s">{{ $g->donation_date?->format('j M Y') }}</div></div>
            <span class="pt-amt">{{ $money($g->amount) }}</span>
        </div>
        @endforeach
    </section>
    @endif
</div>

<div class="pt-dlg-f" style="border-radius:0;justify-content:space-between">
    <button type="button" class="ax-tb" style="color:var(--ax-red)" @click="showConfirm(@js(route('admin.pta.members.destroy', $member)), 'Remove member', @js('Remove <b>'.e($name).'</b> from the PTA? Their dues and attendance history are removed too.'), 'Remove', '', 'warning', 'DELETE')">Remove</button>
    <button type="button" class="ax-tb ax-tb-primary" @click="edit = @js($editData)">Edit member</button>
</div>
