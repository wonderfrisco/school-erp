{{--
    Meeting fines card for the meeting page: what the fines are, who would be
    fined, a review list to excuse parents, and charge / cancel buttons.
    Needs: $meeting, $fines (PtaFineService::plan), $money, showConfirm() from the page.
--}}
@php
    $toFine   = count($fines['absent']) + count($fines['late']);
    $canCharge = $fines['applies'] && $toFine > 0;
@endphp
<section class="ax-card" id="fines" x-data="{
        open: false, rows: [], q: '', loading: false, err: '', busy: {},
        get shown() { const q = this.q.trim().toLowerCase(); return q ? this.rows.filter(r => (r.name + ' ' + r.children + ' ' + (r.phone || '')).toLowerCase().includes(q)) : this.rows; },
        async load() { this.open = true; this.loading = true; this.err = '';
            try { this.rows = (await ptaHttp(@js(route('admin.pta.meetings.fines.roster', $meeting)))).rows; } catch (e) { this.err = 'Could not load the list. Try again.'; }
            this.loading = false; },
        async excuse(r) {
            const reason = prompt('Why is ' + r.name + ' excused? (e.g. permission, ill, travelling)', 'Permission');
            if (reason === null) return;
            this.busy[r.id] = true;
            try { await ptaHttp(@js(route('admin.pta.meetings.fines.excuse', [$meeting, '__ID__'])).replace('__ID__', r.id), 'POST', { reason }); r.excused = reason || 'Excused'; if (r.fine && !r.fine.paid) r.fine.waived = true; this.changed = true; }
            catch (e) { alert(e.message); }
            this.busy[r.id] = false; },
        async unexcuse(r) {
            this.busy[r.id] = true;
            try { await ptaHttp(@js(route('admin.pta.meetings.fines.unexcuse', [$meeting, '__ID__'])).replace('__ID__', r.id), 'DELETE'); r.excused = null; this.changed = true; }
            catch (e) { alert(e.message); }
            this.busy[r.id] = false; },
        changed: false,
        close() { this.open = false; if (this.changed) location.reload(); },
     }">
    <div class="ax-card-h"><div><div class="ax-card-t">Meeting fines</div><div class="ax-card-s">Absent {{ $fines['amounts']['absent'] > 0 ? $money($fines['amounts']['absent']) : 'not fined' }} · late after {{ $meeting->lateAt()->format('H:i') }} {{ $fines['amounts']['late'] > 0 ? $money($fines['amounts']['late']) : 'not fined' }}</div></div></div>
    <div class="ax-card-b pt-stack" style="padding-top:2px;gap:10px">
        @if($fines['charged']['count'])
        <div class="pt-row" style="padding:0;border:0"><div class="min-w-0 flex-1"><div class="pt-row-t">{{ number_format($fines['charged']['count']) }} {{ Str::plural('parent', $fines['charged']['count']) }} fined · {{ $money($fines['charged']['total']) }}</div><div class="pt-row-s">{{ $money($fines['charged']['paid']) }} paid so far</div></div>
            <a href="{{ route('admin.pta.finance', ['bill' => 'fines', 'meeting' => $meeting->id]) }}" class="ax-link" style="font-size:12.5px">See fines</a></div>
        @endif
        @if($canCharge)
        <div style="font-size:13px;line-height:1.55">
            @if(count($fines['absent']))<div><b>{{ number_format(count($fines['absent'])) }}</b> absent × {{ $money($fines['amounts']['absent']) }}</div>@endif
            @if(count($fines['late']))<div><b>{{ number_format(count($fines['late'])) }}</b> late × {{ $money($fines['amounts']['late']) }}</div>@endif
            @if($fines['excused'])<div class="pt-row-s">{{ number_format($fines['excused']) }} excused (apologies or permission)</div>@endif
        </div>
        @elseif($fines['reason'])
        <div class="pt-help" style="margin:0">{{ $fines['reason'] }}</div>
        @elseif(! $fines['charged']['count'])
        <div class="pt-help" style="margin:0">Everyone came on time. Nobody to fine.</div>
        @endif
        @if($meeting->status === 'completed' && ($canCharge || $fines['charged']['count']))
        <button type="button" class="ax-tb" style="justify-content:center" @click="load()">Review list &amp; excuse parents</button>
        @endif
        @can('manage_pta')
        @if($canCharge)
        <button type="button" class="ax-tb ax-tb-primary" style="justify-content:center"
            @click="showConfirm(@js(route('admin.pta.meetings.fines', $meeting)), 'Charge meeting fines', @js('Add a fine to the PTA dues of <b>'.number_format($toFine).'</b> parents, <b>'.$money($fines['total']).'</b> in all. They will see it in the parent portal and can pay online. No SMS is sent.<br><br>Check the attendance is complete first, and excuse anyone with permission: a parent who came but was not checked in will be fined as absent.'), 'Charge fines', '', 'action', 'POST')">
            Charge fines · {{ $money($fines['total']) }}
        </button>
        @endif
        @if($fines['charged']['count'] > 0)
        <button type="button" class="ax-link" style="background:none;border:0;cursor:pointer;font-size:12.5px;color:var(--ax-red);text-align:left;padding:0"
            @click="showConfirm(@js(route('admin.pta.meetings.fines.cancel', $meeting)), 'Cancel unpaid fines', @js('Remove every fine for this meeting that nobody has paid or had waived, e.g. to fix the attendance and charge again. Paid fines stay.'), 'Cancel fines', 'danger', 'warning', 'DELETE')">Cancel unpaid fines</button>
        @endif
        @endcan
    </div>

    <div x-show="open" x-cloak class="pt-dlg" x-transition.opacity @keydown.escape.window="close()">
        <div class="pt-dlg-bg" @click="close()"></div>
        <div class="pt-dlg-box lg" @click.stop role="dialog" aria-modal="true" aria-label="Parents to fine">
            <div class="pt-dlg-h">
                <div><div class="pt-dlg-t">Who is fined</div><div class="pt-dlg-s">Absent or late at {{ $meeting->title }}. Excuse parents who had permission: they are not fined, and an unpaid fine already charged is waived.</div></div>
                <button type="button" class="pt-dlg-x" @click="close()" aria-label="Close">✕</button>
            </div>
            <div style="padding:14px 20px 0"><input type="search" x-model="q" placeholder="Search name, child or phone" class="pt-fi" aria-label="Search the list"></div>
            <div style="padding:8px 20px 18px;max-height:60vh;overflow-y:auto">
                <p class="pt-help" x-show="loading">Loading…</p>
                <p class="pt-help" x-show="err" x-text="err" style="color:var(--ax-red)"></p>
                <template x-for="r in shown.slice(0, 200)" :key="r.id">
                    <div class="pt-row" style="gap:10px">
                        <div class="min-w-0 flex-1">
                            <div class="pt-row-t" x-text="r.name"></div>
                            <div class="pt-row-s" x-text="[r.children, r.phone].filter(Boolean).join(' · ')"></div>
                            <div class="pt-row-s">
                                <span x-text="r.kind === 'late' ? 'Late, in at ' + r.time : 'Absent'" :style="!r.excused && 'color:var(--ax-red);font-weight:600'"></span>
                                <span x-show="r.apology"> · sent apologies</span>
                                <span x-show="r.fine" x-text="r.fine ? ' · fined ' + (r.fine.waived ? '(waived)' : (r.fine.paid ? '(paid)' : '')) : ''"></span>
                                <span x-show="r.excused" x-text="' · excused: ' + r.excused" style="color:var(--ax-green);font-weight:600"></span>
                            </div>
                        </div>
                        @can('manage_pta')
                        <button type="button" class="ax-tb ax-tb-sm" x-show="!r.excused" @click="excuse(r)" :disabled="!!busy[r.id]">Excuse</button>
                        <button type="button" class="ax-tb ax-tb-sm" x-show="r.excused" @click="unexcuse(r)" :disabled="!!busy[r.id]">Undo</button>
                        @endcan
                    </div>
                </template>
                <p class="pt-help" x-show="!loading && shown.length > 200" x-text="'Showing 200 of ' + shown.length + '. Search to find someone.'"></p>
                <p class="pt-help" x-show="!loading && !err && !shown.length">Nobody here.</p>
            </div>
        </div>
    </div>
</section>
