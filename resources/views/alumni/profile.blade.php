@extends('alumni.layout')
@section('page_title', 'My Profile')

@section('content')
@php
    $anchor = ['confirm your phone' => 'phone', 'add an email' => 'about', 'add a photo' => 'photo', 'add your job' => 'about',
               'choose your industry' => 'about', 'say where you live' => 'about', 'add your education' => 'education'];
    $done   = collect($checklist)->filter()->count();
    $nav    = ['photo' => 'Photo & record', 'phone' => 'Mobile number', 'about' => 'About you now', 'education' => 'Education', 'privacy' => 'Privacy & SMS'];
    $err    = fn (string $f) => $errors->has($f) ? 'is-error' : '';
@endphp

<div class="ap-ph">
    <div>
        <div class="ap-eyebrow">Your account</div>
        <h1 class="ap-h1">My Profile</h1>
        <p class="ap-lede">Keep your details up to date so the school and your year group can reach you.</p>
    </div>
</div>

@if($alumni->removal_requested_at)
<div class="ap-flash ap-flash-warn flex-wrap justify-between">
    <span class="flex gap-2.5"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <span>You asked the school to remove your data on {{ $alumni->removal_requested_at->format('d M Y') }}. They will contact you.</span></span>
    <form method="POST" action="{{ route('alumni.profile.removal.cancel', $school->slug) }}">
        @csrf @method('DELETE')
        <button type="submit" class="font-bold underline">Cancel request</button>
    </form>
</div>
@endif

<div class="grid lg:grid-cols-[280px_minmax(0,1fr)] gap-5 items-start">
    {{-- ── Side summary ── --}}
    <aside class="lg:sticky lg:top-32 flex flex-col gap-4">
        <section class="ap-card" style="padding:18px">
            <div class="flex items-center gap-4">
                <div class="ap-ring" style="--p: {{ $completeness }}"><span>{{ $completeness }}%</span></div>
                <div>
                    <p class="ap-card-t">Profile {{ $completeness >= 100 ? 'complete' : 'strength' }}</p>
                    <p class="ap-card-s">{{ $done }} of {{ count($checklist) }} done</p>
                </div>
            </div>
            <ul class="mt-4 flex flex-col gap-1">
                @foreach($checklist as $item => $ok)
                <li>
                    <a href="#{{ $anchor[$item] ?? 'about' }}" class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 text-[13px] {{ $ok ? 'text-slate-400' : 'text-slate-700 hover:bg-slate-50 font-semibold' }}">
                        @if($ok)
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                        <span class="line-through decoration-slate-300">{{ ucfirst($item) }}</span>
                        @else
                        <span class="w-5 h-5 rounded-full border-2 border-dashed border-slate-300"></span>
                        <span>{{ ucfirst($item) }}</span>
                        @endif
                    </a>
                </li>
                @endforeach
            </ul>
        </section>
        <nav class="ap-card hidden lg:flex flex-col" style="padding:8px">
            @foreach($nav as $id => $label)
            <a href="#{{ $id }}" class="rounded-lg px-3 py-2 text-[13px] font-semibold text-slate-600 hover:bg-slate-50 hover:text-slate-900">{{ $label }}</a>
            @endforeach
        </nav>
    </aside>

    <div class="flex flex-col gap-5 min-w-0">
        {{-- ── Photo + school record ── --}}
        <section id="photo" class="ap-card scroll-mt-32 overflow-hidden">
            <div class="h-16 bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-600"></div>
            <div class="px-5 pb-5 -mt-9">
                <div class="flex items-end gap-4 flex-wrap">
                    @if($alumni->profile_photo)
                    <img src="{{ route('alumni.photo', [$school->slug, $alumni]) }}" alt="Your photo" class="ap-av xl ring-4 ring-white">
                    @else
                    <span class="ap-av xl ring-4 ring-white" style="--h: {{ crc32((string) $alumni->full_name) % 360 }}">{{ mb_strtoupper(mb_substr($alumni->full_name, 0, 1)) }}</span>
                    @endif
                    <div class="flex flex-wrap items-center gap-2 pb-1">
                        <form method="POST" action="{{ route('alumni.profile.photo', $school->slug) }}" enctype="multipart/form-data" x-data>
                            @csrf
                            <label class="ap-btn ap-btn-ghost ap-btn-sm cursor-pointer">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                {{ $alumni->profile_photo ? 'Change photo' : 'Add photo' }}
                                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="hidden" @change="$el.form.submit()">
                            </label>
                        </form>
                        @if($alumni->profile_photo)
                        <form method="POST" action="{{ route('alumni.profile.photo.remove', $school->slug) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="ap-btn-text danger">Remove</button>
                        </form>
                        @endif
                    </div>
                </div>
                @error('photo')<p class="ap-err">{{ $message }}</p>@enderror
                <p class="ap-help">JPG, PNG or WebP, up to {{ intdiv(config('school-erp.alumni.photo_max_kb', 2048), 1024) }} MB.</p>

                <p class="text-xl font-black tracking-tight mt-4">{{ $alumni->full_name }}</p>
                <div class="grid sm:grid-cols-4 gap-3 mt-3">
                    @foreach(['Class of' => $alumni->graduation_year, 'Programme' => $alumni->program ?: 'Alumni', 'House' => $alumni->house?->name, 'Index number' => $alumni->index_number] as $k => $v)
                    <div class="rounded-xl bg-slate-50 border border-slate-100 px-3 py-2.5 min-w-0">
                        <p class="text-[11px] font-semibold text-slate-500">{{ $k }}</p>
                        <p class="text-sm font-bold text-slate-900 truncate {{ $k === 'Index number' ? 'font-mono' : '' }}">{{ $v ?: '—' }}</p>
                    </div>
                    @endforeach
                </div>
                <p class="ap-help" style="margin-top:12px">Name, index number, year or programme wrong? Contact the school office.</p>
            </div>
        </section>

        {{-- ── Phone ── --}}
        <section id="phone" class="ap-card scroll-mt-32">
            <div class="ap-card-h">
                <div><div class="ap-card-t">Mobile number</div><div class="ap-card-s">You log in with this number</div></div>
                @if($alumni->isContactVerified())
                <span class="ap-pill ok">Confirmed</span>
                @else
                <span class="ap-pill warn">Not confirmed</span>
                @endif
            </div>
            <div class="ap-card-b">
                <p class="text-lg font-bold tabular mb-4">{{ $alumni->phone_number ?: 'No phone number on record' }}</p>

                @if($pendingPhone)
                <div class="rounded-2xl bg-blue-50/60 border border-blue-100 p-4">
                    <form method="POST" action="{{ route('alumni.profile.phone.confirm', $school->slug) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div class="flex-1 min-w-40">
                            <label class="ap-label" for="code">Code sent to {{ $pendingPhone }}</label>
                            <input id="code" type="text" name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code"
                                   class="ap-field font-mono tracking-[.4em] text-center {{ $err('code') }}" style="font-size:18px;font-weight:700">
                        </div>
                        <button type="submit" class="ap-btn ap-btn-primary">Confirm</button>
                    </form>
                    @error('code')<p class="ap-err">{{ $message }}</p>@enderror
                    <form method="POST" action="{{ route('alumni.profile.phone.cancel', $school->slug) }}" class="mt-2">
                        @csrf
                        <button type="submit" class="ap-btn-text">Cancel the change</button>
                    </form>
                </div>
                @else
                <form method="POST" action="{{ route('alumni.profile.phone', $school->slug) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="flex-1 min-w-40">
                        <label class="ap-label" for="phone_number">New mobile number</label>
                        <input id="phone_number" type="tel" name="phone_number" value="{{ old('phone_number') }}" placeholder="e.g. 0244123456"
                               class="ap-field {{ $err('phone_number') }}">
                    </div>
                    <button type="submit" class="ap-btn ap-btn-ghost">Change number</button>
                </form>
                @error('phone_number')<p class="ap-err">{{ $message }}</p>@enderror
                <p class="ap-help">We'll text a code to the new number to confirm it. You log in with this number.</p>
                @endif
            </div>
        </section>

        {{-- ── Work, location, about ── --}}
        <form id="about" method="POST" action="{{ route('alumni.profile.update', $school->slug) }}" class="ap-card scroll-mt-32"
              x-data="{ country: @js(old('country', $alumni->country ?: 'Ghana')), bio: @js(old('bio', $alumni->bio) ?? '') }">
            @csrf @method('PUT')
            <div class="ap-card-h"><div><div class="ap-card-t">About you now</div><div class="ap-card-s">Your work and where you live help classmates and students find you</div></div></div>
            <div class="ap-card-b">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="ap-label" for="job_title">Job title</label>
                        <input id="job_title" type="text" name="job_title" maxlength="255" value="{{ old('job_title', $alumni->job_title ?: $alumni->current_occupation) }}" placeholder="e.g. Nurse, Software Engineer" class="ap-field">
                    </div>
                    <div>
                        <label class="ap-label" for="employer">Employer</label>
                        <input id="employer" type="text" name="employer" maxlength="255" value="{{ old('employer', $alumni->employer) }}" placeholder="e.g. Korle Bu Teaching Hospital" class="ap-field">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ap-label" for="industry">Industry</label>
                        <select id="industry" name="industry" class="ap-field {{ $err('industry') }}">
                            <option value="">— Select —</option>
                            @foreach($industries as $industry)
                            <option value="{{ $industry }}" @selected(old('industry', $alumni->industry) === $industry)>{{ $industry }}</option>
                            @endforeach
                        </select>
                        @error('industry')<p class="ap-err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="ap-label" for="country">Country</label>
                        <input id="country" type="text" name="country" maxlength="80" x-model="country" class="ap-field">
                    </div>
                    <div x-show="country.trim().toLowerCase() === 'ghana'">
                        <label class="ap-label" for="region_id">Region</label>
                        <select id="region_id" name="region_id" class="ap-field">
                            <option value="">— Select —</option>
                            @foreach($regions as $region)
                            <option value="{{ $region->id }}" @selected((int) old('region_id', $alumni->region_id) === $region->id)>{{ $region->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ap-label" for="current_location">Town or city</label>
                        <input id="current_location" type="text" name="current_location" maxlength="255" value="{{ old('current_location', $alumni->current_location) }}" placeholder="e.g. Kumasi" class="ap-field">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ap-label" for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $alumni->email) }}" class="ap-field {{ $err('email') }}">
                        @error('email')<p class="ap-err">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ap-label" for="linkedin_url">LinkedIn profile <small>(optional)</small></label>
                        <input id="linkedin_url" type="url" name="linkedin_url" maxlength="255" value="{{ old('linkedin_url', $alumni->linkedin_url) }}"
                               placeholder="https://www.linkedin.com/in/your-name" class="ap-field {{ $err('linkedin_url') }}">
                        @error('linkedin_url')<p class="ap-err">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <div class="flex justify-between"><label class="ap-label" for="bio">A few words about you <small>(optional)</small></label><span class="text-[11px] text-slate-400 tabular" x-text="bio.length + '/500'"></span></div>
                        <textarea id="bio" name="bio" maxlength="500" rows="3" x-model="bio" class="ap-field resize-none">{{ old('bio', $alumni->bio) }}</textarea>
                    </div>
                </div>
                <div class="flex justify-end mt-5 pt-4 border-t border-slate-100">
                    <button type="submit" class="ap-btn ap-btn-primary">Save</button>
                </div>
            </div>
        </form>

        {{-- ── Education ── --}}
        <section id="education" class="ap-card scroll-mt-32" x-data="{ adding: {{ $errors->hasAny(['institution', 'level', 'course', 'start_year', 'end_year']) ? 'true' : 'false' }} }">
            <div class="ap-card-h">
                <div><div class="ap-card-t">Education after {{ $school->name }}</div><div class="ap-card-s">University, college or professional qualifications</div></div>
                <button type="button" class="ap-btn ap-btn-ghost ap-btn-sm" x-show="!adding" @click="adding = true">+ Add</button>
            </div>
            <div class="ap-card-b" style="padding-top:6px">
                @forelse($alumni->education as $edu)
                <div class="ap-row" style="align-items:flex-start">
                    <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg></span>
                    <div class="min-w-0 flex-1">
                        <p class="ap-name">{{ $edu->institution }}</p>
                        <p class="ap-meta">{{ $edu->levelLabel() }}@if($edu->course) · {{ $edu->course }}@endif @if($edu->yearsLabel()) · {{ $edu->yearsLabel() }}@endif</p>
                    </div>
                    <form method="POST" action="{{ route('alumni.profile.education.destroy', [$school->slug, $edu]) }}"
                          onsubmit="return confirm('Remove this qualification?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="ap-btn-text danger">Remove</button>
                    </form>
                </div>
                @empty
                <p class="text-sm text-slate-400 py-2" x-show="!adding">Add your university, college or professional qualifications.</p>
                @endforelse

                <form method="POST" action="{{ route('alumni.profile.education.store', $school->slug) }}" class="grid sm:grid-cols-2 gap-4 mt-3 rounded-2xl bg-slate-50 border border-slate-100 p-4" x-show="adding" x-cloak>
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="ap-label" for="institution">Institution</label>
                        <input id="institution" type="text" name="institution" required maxlength="255" value="{{ old('institution') }}" placeholder="e.g. University of Ghana" class="ap-field {{ $err('institution') }}">
                        @error('institution')<p class="ap-err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="ap-label" for="level">Level</label>
                        <select id="level" name="level" required class="ap-field">
                            @foreach($levels as $key => $label)
                            <option value="{{ $key }}" @selected(old('level') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ap-label" for="course">Course</label>
                        <input id="course" type="text" name="course" maxlength="255" value="{{ old('course') }}" placeholder="e.g. BSc Nursing" class="ap-field">
                    </div>
                    <div>
                        <label class="ap-label" for="start_year">Start year</label>
                        <input id="start_year" type="number" name="start_year" min="1950" max="{{ date('Y') + 8 }}" value="{{ old('start_year') }}" class="ap-field">
                    </div>
                    <div>
                        <label class="ap-label" for="end_year">End year <small>(or expected)</small></label>
                        <input id="end_year" type="number" name="end_year" min="1950" max="{{ date('Y') + 8 }}" value="{{ old('end_year') }}" class="ap-field {{ $err('end_year') }}">
                        @error('end_year')<p class="ap-err">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2">
                        <button type="button" class="ap-btn ap-btn-ghost" @click="adding = false">Cancel</button>
                        <button type="submit" class="ap-btn ap-btn-primary">Add</button>
                    </div>
                </form>
            </div>
        </section>

        {{-- ── Privacy ── --}}
        <form id="privacy" method="POST" action="{{ route('alumni.profile.privacy', $school->slug) }}" class="ap-card scroll-mt-32"
              x-data="{ listed: {{ $alumni->directory_visible ? 'true' : 'false' }} }">
            @csrf @method('PUT')
            <div class="ap-card-h"><div><div class="ap-card-t">Privacy</div><div class="ap-card-s">You choose what other alumni see</div></div></div>
            <div class="ap-card-b flex flex-col gap-4">
                <label class="ap-switch">
                    <input type="checkbox" name="directory_visible" value="1" x-model="listed">
                    <span class="ap-knob"></span>
                    <span>
                        <span class="block text-sm font-bold text-slate-800">List me in the alumni directory</span>
                        <span class="block text-xs text-slate-500">Other logged-in alumni of {{ $school->name }} can find you. Your name, year and programme are always shown when listed.</span>
                    </span>
                </label>

                <div class="rounded-2xl bg-slate-50 border border-slate-100 p-4 flex flex-col gap-3" x-show="listed" x-cloak>
                    <p class="text-xs font-bold text-slate-500">Also show other alumni my:</p>
                    @foreach([
                        'show_photo'    => 'Photo',
                        'show_work'     => 'Job, employer and industry',
                        'show_location' => 'Town and region / country',
                        'show_email'    => 'Email address',
                        'show_phone'    => 'Phone number',
                    ] as $key => $label)
                    <label class="ap-switch">
                        <input type="checkbox" name="{{ $key }}" value="1" @checked($alumni->shows($key))>
                        <span class="ap-knob"></span>
                        <span class="text-sm font-semibold text-slate-700 pt-0.5">{{ $label }}</span>
                    </label>
                    @endforeach
                </div>

                <div class="flex items-center justify-between gap-3 flex-wrap pt-4 border-t border-slate-100">
                    <p class="text-[11.5px] text-slate-400">School staff can always see your full record.</p>
                    <button type="submit" class="ap-btn ap-btn-primary">Save privacy settings</button>
                </div>
            </div>
        </form>

        <form method="POST" action="{{ route('alumni.profile.sms', $school->slug) }}" class="ap-card flex items-center justify-between gap-4 flex-wrap" style="padding:18px 20px">
            @csrf @method('PUT')
            <div class="flex gap-3.5 items-start">
                <span class="w-10 h-10 rounded-xl flex items-center justify-center {{ $smsOptedOut ? 'bg-slate-100 text-slate-500' : 'bg-emerald-50 text-emerald-700' }}"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg></span>
                <div>
                    <h2 class="ap-card-t">SMS updates <span class="ap-pill {{ $smsOptedOut ? 'mute' : 'ok' }}" style="font-size:10.5px;padding:1px 8px;margin-left:4px">{{ $smsOptedOut ? 'Off' : 'On' }}</span></h2>
                    <p class="ap-card-s">News, events and dues reminders from the association. Login codes are always sent.</p>
                    @error('sms')<p class="ap-err">{{ $message }}</p>@enderror
                </div>
            </div>
            @if($smsOptedOut)
            <button name="receive_sms" value="1" class="ap-btn ap-btn-primary">Turn SMS updates on</button>
            @else
            <button name="receive_sms" value="0" class="ap-btn ap-btn-ghost">Stop SMS updates</button>
            @endif
        </form>

        {{-- ── Remove my data ── --}}
        @unless($alumni->removal_requested_at)
        <section class="ap-card" style="padding:18px 20px">
            <h2 class="ap-card-t">Remove my data</h2>
            <p class="text-[13px] text-slate-500 mt-1">Ask {{ $school->name }} to delete your alumni record and close this account. You'll be hidden from the directory straight away.</p>
            <form method="POST" action="{{ route('alumni.profile.removal', $school->slug) }}" class="mt-3"
                  onsubmit="return confirm('Ask the school to delete your alumni record?')">
                @csrf
                <button type="submit" class="ap-btn ap-btn-ghost ap-btn-sm" style="color:var(--ap-red)">Request removal</button>
            </form>
        </section>
        @endunless
    </div>
</div>
@endsection
