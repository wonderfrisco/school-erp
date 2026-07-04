@extends('student.layout')
@section('page_title', 'Exeat Requests')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;max-width:720px" x-data="{ showForm: false }">

    {{-- Header --}}
    <div style="display:flex;align-items:center;justify-content:space-between">
        <div>
            <h1 style="font-size:20px;font-weight:800;color:#111827">Exeat</h1>
            <p style="font-size:11px;color:#9ca3af">{{ $pending }} pending · {{ $approved }} active</p>
        </div>
        @if(strtolower($student->status) === 'boarding')
        <button @click="showForm = !showForm" style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;padding:9px 18px;border-radius:10px;border:none;cursor:pointer;color:#fff;background:var(--primary, #059669);box-shadow:0 4px 14px rgba(5,150,105,.25);transition:all .2s" onmouseover="this.style.transform='translateY(-1px)'" onmouseout="this.style.transform=''">
            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span x-text="showForm ? 'Cancel' : 'Request Exeat'"></span>
        </button>
        @endif
    </div>

    {{-- Request Form --}}
    <div x-show="showForm" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
        <div style="background:#fff;border-radius:16px;border:1px solid rgba(0,0,0,.07);overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.06)">
            {{-- Form Header --}}
            <div style="padding:16px 20px;background:linear-gradient(135deg, var(--primary, #059669), #047857);color:#fff;position:relative;overflow:hidden">
                <div style="position:absolute;right:-20px;top:-20px;width:80px;height:80px;border-radius:50%;background:rgba(255,255,255,.08)"></div>
                <h2 style="font-size:15px;font-weight:800;position:relative;z-index:1">New Exeat Request</h2>
                <p style="font-size:10px;opacity:.8;margin-top:2px;position:relative;z-index:1">Your parent/guardian will be notified via SMS & Email</p>
            </div>

            <form method="POST" action="{{ route('student.exeat.store') }}" style="padding:20px;display:flex;flex-direction:column;gap:16px">
                @csrf

                {{-- Step 1: What & Why --}}
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:-6px">
                    <span style="width:22px;height:22px;border-radius:50%;background:var(--primary, #059669);color:#fff;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;flex-shrink:0">1</span>
                    <span style="font-size:12px;font-weight:700;color:#374151">What & Why</span>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding-left:30px">
                    <div>
                        <label style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.3px">Category <span style="color:#ef4444">*</span></label>
                        <select name="category" required class="form-input" style="width:100%;margin-top:6px;font-size:13px;padding:10px 12px;border-radius:10px">
                            @foreach(\App\Models\ExeatRequest::CATEGORIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.3px">Urgency</label>
                        <select name="urgency" class="form-input" style="width:100%;margin-top:6px;font-size:13px;padding:10px 12px;border-radius:10px">
                            <option value="normal">Normal</option>
                            <option value="urgent">Urgent</option>
                            <option value="emergency">Emergency</option>
                        </select>
                    </div>
                </div>

                <div style="padding-left:30px">
                    <label style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.3px">Reason <span style="color:#ef4444">*</span></label>
                    <textarea name="reason" required rows="3" class="form-input" style="width:100%;margin-top:6px;font-size:13px;padding:10px 12px;border-radius:10px;resize:vertical" placeholder="Briefly explain why you need to leave campus..."></textarea>
                </div>

                {{-- Step 2: Where --}}
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:-6px;margin-top:4px">
                    <span style="width:22px;height:22px;border-radius:50%;background:var(--primary, #059669);color:#fff;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;flex-shrink:0">2</span>
                    <span style="font-size:12px;font-weight:700;color:#374151">Where & Who</span>
                </div>

                <div style="padding-left:30px">
                    <label style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.3px">Destination <span style="color:#ef4444">*</span></label>
                    <input type="text" name="destination" required class="form-input" style="width:100%;margin-top:6px;font-size:13px;padding:10px 12px;border-radius:10px" placeholder="e.g. Kumasi — Auntie Grace's house">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding-left:30px">
                    <div>
                        <label style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.3px">Guardian Name</label>
                        <input type="text" name="guardian_name" value="{{ $student->guardians->first()?->name }}" class="form-input" style="width:100%;margin-top:6px;font-size:13px;padding:10px 12px;border-radius:10px;background:#f9fafb">
                    </div>
                    <div>
                        <label style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.3px">Guardian Phone <span style="color:#ef4444">*</span></label>
                        <input type="text" name="guardian_contact" value="{{ $student->guardians->first()?->phone_number }}" required class="form-input" style="width:100%;margin-top:6px;font-size:13px;padding:10px 12px;border-radius:10px;background:#f9fafb">
                    </div>
                </div>

                {{-- Step 3: When --}}
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:-6px;margin-top:4px">
                    <span style="width:22px;height:22px;border-radius:50%;background:var(--primary, #059669);color:#fff;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;flex-shrink:0">3</span>
                    <span style="font-size:12px;font-weight:700;color:#374151">When</span>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding-left:30px">
                    <div>
                        <label style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.3px">Departure Date <span style="color:#ef4444">*</span></label>
                        <input type="date" name="depart_date" required min="{{ date('Y-m-d') }}" class="form-input" style="width:100%;margin-top:6px;font-size:13px;padding:10px 12px;border-radius:10px">
                    </div>
                    <div>
                        <label style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.3px">Departure Time</label>
                        <input type="time" name="depart_time" class="form-input" style="width:100%;margin-top:6px;font-size:13px;padding:10px 12px;border-radius:10px">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding-left:30px">
                    <div>
                        <label style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.3px">Return Date <span style="color:#ef4444">*</span></label>
                        <input type="date" name="return_date" required min="{{ date('Y-m-d') }}" class="form-input" style="width:100%;margin-top:6px;font-size:13px;padding:10px 12px;border-radius:10px">
                    </div>
                    <div>
                        <label style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.3px">Return Time</label>
                        <input type="time" name="return_time" class="form-input" style="width:100%;margin-top:6px;font-size:13px;padding:10px 12px;border-radius:10px">
                    </div>
                </div>

                {{-- Submit --}}
                <div style="padding-left:30px;padding-top:6px">
                    <button type="submit" style="width:100%;padding:12px;font-size:14px;font-weight:700;color:#fff;background:var(--primary, #059669);border:none;border-radius:12px;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;box-shadow:0 4px 14px rgba(5,150,105,.25);transition:all .2s" onmouseover="this.style.transform='translateY(-1px)'" onmouseout="this.style.transform=''">
                        <svg style="width:16px;height:16px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        Submit Request
                    </button>
                    <div style="display:flex;align-items:center;justify-content:center;gap:8px;margin-top:10px">
                        <div style="display:flex;align-items:center;gap:4px">
                            <svg style="width:12px;height:12px;color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span style="font-size:9px;color:#9ca3af">Email</span>
                        </div>
                        <div style="display:flex;align-items:center;gap:4px">
                            <svg style="width:12px;height:12px;color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <span style="font-size:9px;color:#9ca3af">SMS</span>
                        </div>
                        <span style="font-size:9px;color:#d1d5db">Guardian will be notified instantly</span>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Exeat List --}}
    @forelse($exeats as $e)
    @php
        $colors = ['pending'=>['#f59e0b','#fffbeb'],'approved'=>['#3b82f6','#eff6ff'],'denied'=>['#ef4444','#fef2f2'],'out'=>['#8b5cf6','#faf5ff'],'returned'=>['#059669','#ecfdf5'],'overdue'=>['#f97316','#fff7ed'],'missing'=>['#ef4444','#fef2f2']];
        [$tc, $bg] = $colors[$e->status] ?? ['#6b7280','#f3f4f6'];
        $icons = ['medical'=>'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z','family'=>'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6','religious'=>'M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z','personal'=>'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z','school_event'=>'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'];
        $icon = $icons[$e->category] ?? $icons['personal'];
    @endphp
    <a href="{{ route('student.exeat.show', $e) }}" style="display:flex;align-items:center;gap:14px;background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:14px;padding:16px 18px;text-decoration:none;transition:all .2s;border-left:4px solid {{ $tc }}" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 24px rgba(0,0,0,.07)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
        <div style="width:40px;height:40px;border-radius:12px;background:{{ $bg }};display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <svg style="width:18px;height:18px;color:{{ $tc }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
        </div>
        <div style="flex:1;min-width:0">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
                <span style="font-size:14px;font-weight:700;color:#111827">{{ ucfirst($e->category) }}</span>
                <span style="font-size:9px;font-weight:700;padding:2px 8px;border-radius:20px;color:{{ $tc }};background:{{ $bg }}">{{ ucfirst($e->status) }}</span>
                @if($e->isUrgent())<span style="font-size:8px;font-weight:800;padding:2px 6px;border-radius:4px;background:#fef2f2;color:#ef4444;text-transform:uppercase">{{ $e->urgency }}</span>@endif
            </div>
            <p style="font-size:11px;color:#6b7280">{{ $e->destination }} · {{ $e->depart_date->format('d M') }} → {{ $e->return_date->format('d M Y') }}</p>
            @if($e->qr_code && in_array($e->status, ['approved', 'out']))
            <div style="display:inline-flex;align-items:center;gap:4px;margin-top:6px;padding:3px 8px;background:#f0fdf4;border-radius:6px">
                <svg style="width:10px;height:10px;color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
                <span style="font-size:10px;font-weight:700;color:#059669;font-family:monospace;letter-spacing:1px">{{ $e->qr_code }}</span>
            </div>
            @endif
        </div>
        <svg style="width:16px;height:16px;color:#d1d5db;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
    </a>
    @empty
    <div style="background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:16px;padding:50px 20px;text-align:center">
        <div style="width:56px;height:56px;border-radius:16px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;margin:0 auto 14px">
            <svg style="width:24px;height:24px;color:#d1d5db" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
        </div>
        <p style="font-size:15px;font-weight:700;color:#374151">No exeat requests yet</p>
        <p style="font-size:12px;color:#9ca3af;margin-top:4px;max-width:280px;margin-left:auto;margin-right:auto">
            @if(strtolower($student->status) === 'boarding')
                Tap "Request Exeat" to submit a leave request. Your guardian will be notified instantly.
            @else
                Exeat is only available for boarding students.
            @endif
        </p>
    </div>
    @endforelse
</div>
@endsection
