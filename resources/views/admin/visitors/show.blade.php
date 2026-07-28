@extends('layouts.app')
@section('page_title', 'Visitor Details')
@section('breadcrumb')<a href="{{ route('admin.visitors.index') }}">Visitors</a><span>{{ $visitor->visitor_name }}</span>@endsection

@section('content')
<div class="space-y-5" style="max-width:640px">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">{{ $visitor->visitor_name }}</h1>
        <p style="font-size:12px;color:#9ca3af;font-family:monospace">{{ $visitor->badge_code }}</p>
    </div>
    <div style="display:flex;gap:8px">
        <a href="{{ route('admin.visitors.pass', $visitor) }}" class="btn-primary" style="font-size:12px;padding:8px 16px">Print Pass</a>
        @if($visitor->isOnSite())
        <form method="POST" action="{{ route('admin.visitors.check-out', $visitor) }}">
            @csrf
            <button type="submit" style="font-size:12px;padding:8px 16px;border-radius:8px;background:#fef2f2;color:#ef4444;border:none;cursor:pointer;font-weight:600">Check Out</button>
        </form>
        @endif
    </div>
</div>

<div class="card" style="padding:20px">
    <dl style="display:grid;grid-template-columns:140px 1fr;gap:12px;font-size:13px">
        <dt style="color:#9ca3af">Status</dt>
        <dd style="font-weight:600">{{ \App\Models\Visitor::STATUSES[$visitor->status] }}</dd>

        <dt style="color:#9ca3af">Phone</dt>
        <dd>{{ $visitor->phone }}</dd>

        <dt style="color:#9ca3af">ID Number</dt>
        <dd>{{ $visitor->id_number ?? '—' }}</dd>

        <dt style="color:#9ca3af">Purpose</dt>
        <dd>{{ $visitor->purpose }}</dd>

        <dt style="color:#9ca3af">Host</dt>
        <dd>{{ $visitor->host?->full_name ?? '—' }}</dd>

        <dt style="color:#9ca3af">Checked In</dt>
        <dd>{{ $visitor->checked_in_at->format('d M Y, H:i') }} @if($visitor->checkedInBy) by {{ $visitor->checkedInBy->name }} @else (self-service) @endif</dd>

        <dt style="color:#9ca3af">Checked Out</dt>
        <dd>
            @if($visitor->checked_out_at)
                {{ $visitor->checked_out_at->format('d M Y, H:i') }} @if($visitor->checkedOutBy) by {{ $visitor->checkedOutBy->name }} @else (self-service) @endif
            @else
                —
            @endif
        </dd>
    </dl>
</div>

</div>
@endsection
