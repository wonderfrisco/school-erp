{{-- Directory results: re-rendered on its own by instant search (?_partial=1). --}}
@php
    $canManage = auth()->user()->can('manage_alumni');
    $hasFilters = $filters['search'] !== '' || $filters['year'] || $filters['program'] || $filters['industry'] || $filters['removal'] || $filters['view'] !== '';

    $complete = function ($a) {
        $checks = [
            $a->contact_verified_at !== null, filled($a->email), filled($a->profile_photo),
            filled($a->job_title ?: $a->current_occupation), filled($a->industry),
            filled($a->current_location) || filled($a->region_id) || filled($a->country),
            ($a->education_count ?? 0) > 0,
        ];
        return (int) round(count(array_filter($checks)) / count($checks) * 100);
    };
    $status = function ($a) {
        if ($a->removal_requested_at) return ['p-red', 'Asked for removal'];
        if ($a->last_login_at && $a->last_login_at->gte(now()->subDays(90))) return ['p-active', 'Active '.$a->last_login_at->diffForHumans(null, true).' ago'];
        if ($a->last_login_at) return ['p-idle', 'Last seen '.$a->last_login_at->format('M Y')];
        if ($a->user_id) return ['p-never', 'Never signed in'];
        return ['p-none', 'No portal account'];
    };
    $initials = fn ($name) => collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue = fn ($name) => 'hsl('.(crc32($name) % 360).' 62% 42%)';
    $wa = function ($a) {
        $p = $a->smsPhone();
        return $p ? 'https://wa.me/'.ltrim($p, '+') : null;
    };
@endphp

<div class="ax-res-h">
    <span>
        @if($alumni->total())
            Showing <b>{{ number_format($alumni->firstItem()) }}–{{ number_format($alumni->lastItem()) }}</b> of <b>{{ number_format($alumni->total()) }}</b>
            {{ $hasFilters ? 'matching alumni' : 'alumni' }}
        @else
            No results
        @endif
    </span>
    @if($alumni->count())
    <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer">
        <input type="checkbox" class="ax-check" @change="selectPage($event.target.checked)" :checked="pageAllSelected()">
        Select this page
    </label>
    @endif
</div>

@if($alumni->isEmpty())
<div class="ax-zero" style="padding:48px 20px">
    @if($hasFilters)
        <h3>No alumni match</h3>
        <p>Nothing fits these filters{{ $filters['search'] !== '' ? ' and "'.$filters['search'].'"' : '' }}. Try a shorter search, or clear a filter.</p>
        <a href="{{ route('admin.alumni.directory.index') }}" class="ax-tb">Clear all filters</a>
    @else
        <h3>No alumni records yet</h3>
        <p>Records are created automatically when a final-year class graduates. You can also import older year groups from a spreadsheet.</p>
        @if($canManage)
        <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
            <a href="{{ route('admin.alumni.import.index') }}" class="ax-tb ax-tb-primary">Import a spreadsheet</a>
            <a href="{{ route('admin.alumni.directory.create') }}" class="ax-tb">Add one person</a>
        </div>
        @endif
    @endif
</div>
@else

{{-- Table --}}
<div x-show="layout==='table'" style="overflow-x:auto">
<table class="ax-table">
    <thead>
        <tr>
            <th class="c-check"></th>
            <th>Alumnus</th>
            <th>Class</th>
            <th class="h-md">Contact</th>
            <th class="h-lg">Portal</th>
            <th class="h-lg" title="How much of the profile is filled in">Profile</th>
            <th class="c-act"></th>
        </tr>
    </thead>
    <tbody>
    @foreach($alumni as $a)
    @php [$pc, $pl] = $status($a); $pct = $complete($a); $url = route('admin.alumni.directory.show', $a); @endphp
    <tr :class="picked[{{ $a->id }}] !== undefined && 'sel'" onclick="if(!event.target.closest('a,button,input,label')) window.location='{{ $url }}'">
        <td class="c-check">
            <input type="checkbox" class="ax-check" aria-label="Select {{ $a->full_name }}" data-id="{{ $a->id }}" data-phone="{{ $a->phone_number }}"
                   :checked="picked[{{ $a->id }}] !== undefined" @change="toggle({{ $a->id }}, @js((string) $a->phone_number), $event.target.checked)">
        </td>
        <td>
            <div class="ax-person">
                <div class="ax-av" style="--h: {{ $hue($a->full_name) }}">
                    @if($a->profile_photo)<img src="{{ route('admin.alumni.directory.photo', $a) }}" alt="" loading="lazy">@else{{ $initials($a->full_name) }}@endif
                </div>
                <div style="min-width:0">
                    <a href="{{ $url }}" class="ax-name">{{ $a->full_name }}</a>
                    <div class="ax-meta">
                        <span class="ax-mono">{{ $a->index_number ?: 'No index no.' }}</span>
                        @if($w = $a->workLabel()) · {{ $w }}@elseif($l = $a->locationLabel()) · {{ $l }}@endif
                    </div>
                </div>
            </div>
        </td>
        <td>
            <a href="{{ route('admin.alumni.directory.index', array_merge(request()->except('page', '_partial'), ['year' => $a->graduation_year])) }}" class="ax-year" title="Show the class of {{ $a->graduation_year }}">{{ $a->graduation_year }}</a>
            @if($a->program)<div class="ax-sub" title="{{ $a->program }}">{{ \Illuminate\Support\Str::limit($a->program, 22) }}</div>@endif
        </td>
        <td class="h-md">
            <div class="ax-contact">
                @if($a->phone_number)
                <span style="display:flex;align-items:center;gap:7px">
                    <a href="tel:{{ $a->phone_number }}" class="ax-mono" style="color:var(--ax-sub)">{{ $a->phone_number }}</a>
                    @if($a->contact_verified_at)
                    <span class="ax-v ok" title="Confirmed by SMS code {{ $a->contact_verified_at->format('d M Y') }}"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>confirmed</span>
                    @else
                    <span class="ax-v no" title="Not yet confirmed by the alumnus">unconfirmed</span>
                    @endif
                </span>
                @else
                <span class="ax-v no">No phone</span>
                @endif
                @if($a->email)<a href="mailto:{{ $a->email }}" style="font-size:11.8px;color:var(--ax-muted);max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block">{{ $a->email }}</a>@endif
            </div>
        </td>
        <td class="h-lg"><span class="ax-pill {{ $pc }}"><i></i>{{ $pl }}</span></td>
        <td class="h-lg"><span class="ax-ring" style="--p: {{ $pct }}" title="Profile {{ $pct }}% complete"><span>{{ $pct }}</span></span></td>
        <td class="c-act">
            <span class="ax-acts">
                @if($link = $wa($a))
                <a href="{{ $link }}" target="_blank" rel="noopener" class="ax-ib" title="WhatsApp {{ $a->full_name }}"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg></a>
                @endif
                @if($canManage)
                <a href="{{ route('admin.alumni.directory.edit', $a) }}" class="ax-ib" title="Edit"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg></a>
                @endif
                <a href="{{ $url }}" class="ax-ib" title="Open record"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></a>
            </span>
        </td>
    </tr>
    @endforeach
    </tbody>
</table>
</div>

{{-- Cards --}}
<div x-show="layout==='cards'" x-cloak class="ax-cards">
    @foreach($alumni as $a)
    @php [$pc, $pl] = $status($a); $pct = $complete($a); $url = route('admin.alumni.directory.show', $a); @endphp
    <div class="ax-card2" :class="picked[{{ $a->id }}] !== undefined && 'sel'">
        <input type="checkbox" class="ax-check" aria-label="Select {{ $a->full_name }}"
               :checked="picked[{{ $a->id }}] !== undefined" @change="toggle({{ $a->id }}, @js((string) $a->phone_number), $event.target.checked)">
        <a href="{{ $url }}" class="ax-person">
            <div class="ax-av" style="--h: {{ $hue($a->full_name) }}">
                @if($a->profile_photo)<img src="{{ route('admin.alumni.directory.photo', $a) }}" alt="" loading="lazy">@else{{ $initials($a->full_name) }}@endif
            </div>
            <div style="min-width:0;padding-right:20px">
                <div class="ax-name">{{ $a->full_name }}</div>
                <div class="ax-meta" style="max-width:170px">Class of {{ $a->graduation_year }}@if($a->program) · {{ $a->program }}@endif</div>
            </div>
        </a>
        <div style="font-size:12.3px;color:var(--ax-sub);min-height:18px">{{ $a->workLabel() ?? $a->locationLabel() ?? '' }}</div>
        <div class="ax-tags">
            <span class="ax-pill {{ $pc }}"><i></i>{{ $pl }}</span>
            @if($a->phone_number)<span class="ax-tag">{{ $a->contact_verified_at ? 'Phone confirmed' : 'Phone unconfirmed' }}</span>@else<span class="ax-tag">No phone</span>@endif
        </div>
        <div class="ax-card2-f">
            <span style="display:flex;align-items:center;gap:8px;font-size:11.5px;color:var(--ax-muted)"><span class="ax-ring" style="--p: {{ $pct }};width:28px;height:28px;font-size:9px"><span>{{ $pct }}</span></span> profile</span>
            <span class="ax-acts">
                @if($a->phone_number)<a href="tel:{{ $a->phone_number }}" class="ax-ib" title="Call"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg></a>@endif
                @if($link = $wa($a))<a href="{{ $link }}" target="_blank" rel="noopener" class="ax-ib" title="WhatsApp"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg></a>@endif
                @if($canManage)<a href="{{ route('admin.alumni.directory.edit', $a) }}" class="ax-ib" title="Edit"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg></a>@endif
            </span>
        </div>
    </div>
    @endforeach
</div>

<div class="ax-pager">
    <span>
        Show
        @foreach([25, 50, 100] as $n)
            <a href="#" @click.prevent="setPer({{ $n }})" style="font-weight:{{ $perPage === $n ? '700' : '500' }};color:{{ $perPage === $n ? 'var(--ax-text)' : 'var(--ax-muted)' }};margin:0 3px">{{ $n }}</a>
        @endforeach
        per page
    </span>
    @if($alumni->hasPages()){{ $alumni->links() }}@endif
</div>
@endif

{{-- ids on this page, for "select this page" --}}
<script type="application/json" data-page-items>@json($alumni->map(fn ($a) => ['id' => $a->id, 'phone' => (string) $a->phone_number])->values())</script>
