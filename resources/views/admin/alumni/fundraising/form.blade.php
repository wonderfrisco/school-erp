@extends('layouts.app')
@section('page_title', $project->exists ? 'Edit Project' : 'New Project')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.fundraising.index') }}" class="hover:text-primary-600">Fundraising</a>
    <span class="mx-2">/</span><span>{{ $project->exists ? 'Edit' : 'New' }}</span>
@endsection

@include('admin.alumni._styles')

@php
    $cur = school_currency();
    $init = [
        'title'   => old('title', $project->title ?? ''),
        'summary' => old('summary', $project->summary ?? ''),
        'desc'    => old('description', $project->description ?? ''),
        'target'  => (string) old('target_amount', $project->target_amount !== null ? (float) $project->target_amount : ''),
        'starts'  => old('starts_on', $project->starts_on?->format('Y-m-d') ?? ''),
        'ends'    => old('ends_on', $project->ends_on?->format('Y-m-d') ?? ''),
        'status'  => old('status', $project->status ?? 'draft'),
        'wall'    => (bool) old('show_donor_wall', $project->show_donor_wall),
        'amounts' => (bool) old('show_amounts', $project->show_amounts),
        'raised'  => (float) $raised,
    ];
    $statusHelp = [
        'draft'     => 'Hidden from alumni while you prepare it.',
        'active'    => 'Alumni see it and can give online.',
        'closed'    => 'Visible, but no new gifts.',
        'completed' => 'Done. Shown as a success story.',
    ];
@endphp

@push('styles')
<style>
.ax-form-wrap{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:16px;align-items:start}
@media (max-width:1100px){.ax-form-wrap{grid-template-columns:minmax(0,1fr)}}
.ax-f{display:block;font-size:12px;font-weight:600;color:var(--ax-sub);margin-bottom:5px}
.ax-f small{font-weight:500;color:var(--ax-faint)}
.ax-fi{width:100%;height:40px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 12px;font-size:13.5px;outline:none;font-family:inherit}
textarea.ax-fi{height:auto;padding:10px 12px;resize:vertical;line-height:1.5}
.ax-fi:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-err{font-size:11.5px;color:var(--ax-red);margin-top:4px}
.ax-cnt{font-size:11px;color:var(--ax-faint);text-align:right;margin-top:3px;font-variant-numeric:tabular-nums}
.ax-g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
@media (max-width:640px){.ax-g3{grid-template-columns:minmax(0,1fr)}}
.ax-amt{position:relative}
.ax-amt span{position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:12px;font-weight:700;color:var(--ax-faint)}
.ax-amt input{padding-left:48px;font-weight:700}
.ax-sec{padding:18px;border-top:1px solid var(--ax-border-soft)}
.ax-sec:first-child{border-top:0}
.ax-sec-t{font-size:13px;font-weight:700;margin-bottom:12px}
.ax-stat-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
@media (min-width:900px){.ax-stat-g{grid-template-columns:repeat(4,minmax(0,1fr))}}
.ax-stat-g label{display:block;padding:11px 12px;border-radius:12px;border:1px solid var(--ax-border);cursor:pointer;transition:all .12s}
.ax-stat-g label b{display:block;font-size:13px}
.ax-stat-g label span{display:block;font-size:11.5px;color:var(--ax-muted);margin-top:3px;line-height:1.35}
.ax-stat-g label.on{border-color:var(--ax-accent);background:var(--ax-accent-soft);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-stat-g input{position:absolute;opacity:0;pointer-events:none}
.ax-switch{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:12px;background:var(--ax-surface-2);cursor:pointer}
.ax-switch+.ax-switch{margin-top:8px}
.ax-switch input{position:absolute;opacity:0;pointer-events:none}
.ax-switch .k{width:38px;height:22px;border-radius:99px;background:var(--ax-surface-3);position:relative;transition:background .15s;flex-shrink:0;border:1px solid var(--ax-border)}
.ax-switch .k::after{content:"";position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.2);transition:transform .15s}
.ax-switch.on .k{background:var(--ax-accent);border-color:transparent}
.ax-switch.on .k::after{transform:translateX(16px)}
.ax-switch.off{opacity:.5;pointer-events:none}
.ax-switch b{font-size:13px;display:block}
.ax-switch span{font-size:12px;color:var(--ax-muted)}
.ax-prev{position:sticky;top:76px}
.ax-portal{border-radius:16px;border:1px solid var(--ax-border);overflow:hidden;background:var(--ax-surface)}
.ax-portal-hero{height:84px;background:linear-gradient(135deg,var(--ax-accent),color-mix(in srgb,var(--ax-accent) 55%,#0f172a));position:relative}
.ax-portal-hero span{position:absolute;left:14px;bottom:10px;font-size:10.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.85)}
.ax-portal-b{padding:14px 16px}
.ax-pbar{height:9px;border-radius:99px;background:var(--ax-surface-3);overflow:hidden;margin-top:10px}
.ax-pbar span{display:block;height:100%;border-radius:99px;background:var(--ax-accent)}
.ax-wall{display:flex;gap:6px;margin-top:12px;flex-wrap:wrap}
.ax-wall span{font-size:11px;padding:4px 9px;border-radius:99px;background:var(--ax-surface-3);color:var(--ax-sub);font-weight:600}
.ax-actions{display:flex;justify-content:space-between;gap:10px;padding:14px 18px;border-top:1px solid var(--ax-border);background:var(--ax-surface-2);border-radius:0 0 16px 16px}
.ax-pace-tip{font-size:12px;padding:10px 12px;border-radius:10px;margin-top:12px;background:var(--ax-blue-soft);color:var(--ax-blue)}
</style>
@endpush

@section('content')
<div class="ax" x-data="axProjectForm(@js($init))">

<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.fundraising.index') }}">Fundraising</a></div>
        <h1 class="ax-title">{{ $project->exists ? 'Edit project' : 'New fundraising project' }}</h1>
        <div class="ax-head-sub">{{ $project->exists ? 'Changes show on the alumni portal straight away.' : 'Tell alumni what you are raising money for and how much you need.' }}</div>
    </div>
</div>

<div class="ax-form-wrap">
    <form method="POST" action="{{ $project->exists ? route('admin.alumni.fundraising.update', $project) : route('admin.alumni.fundraising.store') }}" class="ax-card">
        @csrf
        @if($project->exists) @method('PUT') @endif

        <div class="ax-sec">
            <div class="ax-sec-t">The project</div>
            <div style="display:flex;flex-direction:column;gap:12px">
                <div>
                    <label class="ax-f" for="p-title">Title</label>
                    <input id="p-title" type="text" name="title" x-model="f.title" required maxlength="150" class="ax-fi" placeholder="e.g. New ICT lab">
                    @error('title')<p class="ax-err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="ax-f" for="p-sum">Short summary <small>(one line on the project card)</small></label>
                    <input id="p-sum" type="text" name="summary" x-model="f.summary" maxlength="300" class="ax-fi" placeholder="e.g. 40 new computers for the Form 1 ICT lab">
                    <div class="ax-cnt" x-text="f.summary.length + ' / 300'"></div>
                </div>
                <div>
                    <label class="ax-f" for="p-desc">Full description <small>(what the money is for, and how it will be spent)</small></label>
                    <textarea id="p-desc" name="description" x-model="f.desc" rows="6" maxlength="10000" class="ax-fi"></textarea>
                </div>
            </div>
        </div>

        <div class="ax-sec">
            <div class="ax-sec-t">Target and dates</div>
            <div class="ax-g3">
                <div>
                    <label class="ax-f" for="p-target">Target</label>
                    <div class="ax-amt"><span>{{ $cur }}</span><input id="p-target" type="number" step="0.01" min="1" name="target_amount" x-model="f.target" required class="ax-fi"></div>
                    @error('target_amount')<p class="ax-err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="ax-f" for="p-start">Starts <small>(optional)</small></label>
                    <input id="p-start" type="date" name="starts_on" x-model="f.starts" class="ax-fi">
                </div>
                <div>
                    <label class="ax-f" for="p-end">Ends <small>(optional)</small></label>
                    <input id="p-end" type="date" name="ends_on" x-model="f.ends" class="ax-fi">
                    @error('ends_on')<p class="ax-err">{{ $message }}</p>@enderror
                    <p class="ax-err" x-show="f.starts && f.ends && f.ends < f.starts" x-cloak>The end date is before the start date.</p>
                </div>
            </div>
            <div class="ax-pace-tip" x-show="perDay()" x-cloak>
                To reach the target by the end date, you'll need about <b x-text="money(perDay())"></b> a day<span x-show="f.raised > 0"> on top of what's already raised</span>.
            </div>
        </div>

        <div class="ax-sec">
            <div class="ax-sec-t">Status</div>
            <div class="ax-stat-g">
                @foreach(\App\Models\AlumniProject::STATUSES as $key => $label)
                <label :class="f.status === '{{ $key }}' && 'on'">
                    <input type="radio" name="status" value="{{ $key }}" x-model="f.status">
                    <b>{{ $label }}</b><span>{{ $statusHelp[$key] ?? '' }}</span>
                </label>
                @endforeach
            </div>
            @error('status')<p class="ax-err">{{ $message }}</p>@enderror
        </div>

        <div class="ax-sec">
            <div class="ax-sec-t">Donor wall</div>
            <label class="ax-switch" :class="f.wall && 'on'">
                <input type="hidden" name="show_donor_wall" value="0">
                <input type="checkbox" name="show_donor_wall" value="1" x-model="f.wall">
                <span class="k"></span>
                <div><b>Show a donor wall on the portal</b><span>Anonymous donors appear as "Anonymous"</span></div>
            </label>
            <label class="ax-switch" :class="[f.amounts && 'on', !f.wall && 'off']">
                <input type="hidden" name="show_amounts" value="0">
                <input type="checkbox" name="show_amounts" value="1" x-model="f.amounts">
                <span class="k"></span>
                <div><b>Show each gift's amount</b><span>Leave off if givers would rather keep amounts private</span></div>
            </label>
        </div>

        <div class="ax-actions">
            <a href="{{ $project->exists ? route('admin.alumni.fundraising.show', $project) : route('admin.alumni.fundraising.index') }}" class="ax-tb">Cancel</a>
            <button class="ax-tb ax-tb-primary">{{ $project->exists ? 'Save changes' : 'Create project' }}</button>
        </div>
    </form>

    {{-- ── Live preview ── --}}
    <div class="ax-card ax-prev">
        <div class="ax-card-h"><div><div class="ax-card-t">Preview</div><div class="ax-card-s">How alumni will see it on the portal</div></div></div>
        <div class="ax-card-b">
            <div class="ax-portal" :style="f.status === 'draft' && 'opacity:.6'">
                <div class="ax-portal-hero"><span x-text="statusLabel()"></span></div>
                <div class="ax-portal-b">
                    <div style="font-weight:800;font-size:16px;letter-spacing:-.01em" x-text="f.title || 'Untitled project'"></div>
                    <div style="font-size:12.5px;color:var(--ax-muted);margin-top:3px" x-show="f.summary" x-text="f.summary"></div>
                    <div class="ax-pbar"><span :style="'width:' + pct() + '%'"></span></div>
                    <div style="display:flex;justify-content:space-between;font-size:12px;margin-top:6px;font-variant-numeric:tabular-nums">
                        <span><b x-text="money(f.raised)"></b> raised</span>
                        <span style="color:var(--ax-muted)" x-text="pct() + '% of ' + money(target())"></span>
                    </div>
                    <div style="font-size:11.5px;color:var(--ax-muted);margin-top:8px" x-text="dates()"></div>
                    <template x-if="f.wall">
                        <div class="ax-wall">
                            <span x-text="'Ama O.' + (f.amounts ? ' · ' + money(200) : '')"></span>
                            <span x-text="'Anonymous' + (f.amounts ? ' · ' + money(500) : '')"></span>
                            <span x-text="'Kofi B.' + (f.amounts ? ' · ' + money(100) : '')"></span>
                        </div>
                    </template>
                </div>
            </div>
            <p style="font-size:11.5px;color:var(--ax-faint);margin-top:10px" x-show="f.wall">Donor names on the wall are examples.</p>
            <p style="font-size:12px;color:var(--ax-amber);margin-top:10px" x-show="f.status === 'draft'" x-cloak>Drafts are hidden from alumni. Choose "Open for donations" when you're ready.</p>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function axProjectForm(init) {
    const labels = @js(\App\Models\AlumniProject::STATUSES);
    return {
        f: { ...init, target: String(init.target ?? '') },
        target() { return Math.max(0, parseFloat(this.f.target) || 0); },
        pct() { return this.target() > 0 ? Math.min(100, Math.floor(this.f.raised / this.target() * 100)) : 0; },
        perDay() {
            if (!this.f.ends || this.target() <= this.f.raised) return 0;
            const from = this.f.starts && new Date(this.f.starts) > new Date() ? new Date(this.f.starts + 'T00:00') : new Date(new Date().toDateString());
            const days = Math.round((new Date(this.f.ends + 'T00:00') - from) / 86400000) + 1;
            return days > 0 ? (this.target() - this.f.raised) / days : 0;
        },
        statusLabel() { return labels[this.f.status] || ''; },
        dates() {
            const fmt = d => new Date(d + 'T00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
            if (this.f.starts && this.f.ends) return fmt(this.f.starts) + ' – ' + fmt(this.f.ends);
            if (this.f.ends) return 'Until ' + fmt(this.f.ends);
            if (this.f.starts) return 'From ' + fmt(this.f.starts);
            return 'No end date';
        },
        money(v) { return @js($cur) + ' ' + Number(v || 0).toLocaleString(undefined, { maximumFractionDigits: 2 }); },
    };
}
</script>
@endpush
