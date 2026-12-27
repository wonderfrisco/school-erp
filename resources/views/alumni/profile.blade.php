@extends('alumni.layout')
@section('page_title', 'My Profile')

@section('content')
<div class="max-w-2xl space-y-5">
    <div>
        <h1 class="text-xl font-black text-slate-900">My Profile</h1>
        <p class="text-sm text-slate-500">Keep your details up to date so the school and your year group can reach you.</p>
    </div>

    @if($alumni->removal_requested_at)
    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 flex items-center justify-between gap-3 flex-wrap">
        <span>You asked the school to remove your data on {{ $alumni->removal_requested_at->format('d M Y') }}. They will contact you.</span>
        <form method="POST" action="{{ route('alumni.profile.removal.cancel', $school->slug) }}">
            @csrf @method('DELETE')
            <button type="submit" class="font-semibold underline">Cancel request</button>
        </form>
    </div>
    @endif

    {{-- ── Photo + school record ── --}}
    <div class="card">
        <div class="flex items-start gap-4 flex-wrap">
            <div class="flex-shrink-0">
                @if($alumni->profile_photo)
                <img src="{{ route('alumni.photo', [$school->slug, $alumni]) }}" alt="Your photo" class="w-20 h-20 rounded-2xl object-cover">
                @else
                <div class="w-20 h-20 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-2xl font-black">
                    {{ strtoupper(substr($alumni->full_name, 0, 1)) }}
                </div>
                @endif
            </div>
            <div class="flex-1 min-w-48">
                <p class="text-lg font-bold text-slate-900">{{ $alumni->full_name }}</p>
                <p class="text-sm text-slate-500">
                    Class of {{ $alumni->graduation_year }} · {{ $alumni->program ?: 'Alumni' }}@if($alumni->house) · {{ $alumni->house->name }} House @endif
                </p>
                <p class="text-xs text-slate-400 font-mono mt-0.5">{{ $alumni->index_number }}</p>

                <div class="flex flex-wrap items-center gap-2 mt-3">
                    <form method="POST" action="{{ route('alumni.profile.photo', $school->slug) }}" enctype="multipart/form-data" x-data>
                        @csrf
                        <label class="btn-secondary cursor-pointer text-xs h-8">
                            {{ $alumni->profile_photo ? 'Change photo' : 'Add photo' }}
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="hidden" @change="$el.form.submit()">
                        </label>
                    </form>
                    @if($alumni->profile_photo)
                    <form method="POST" action="{{ route('alumni.profile.photo.remove', $school->slug) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs text-slate-500 hover:underline">Remove</button>
                    </form>
                    @endif
                </div>
                @error('photo')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                <p class="text-[11px] text-slate-400 mt-1">JPG, PNG or WebP, up to {{ intdiv(config('school-erp.alumni.photo_max_kb', 2048), 1024) }} MB.</p>
            </div>
        </div>
        <p class="text-xs text-slate-400 mt-4">Name, index number, year or programme wrong? Contact the school office.</p>
    </div>

    {{-- ── Phone ── --}}
    <div class="card">
        <div class="flex items-center justify-between gap-3 mb-3">
            <h2 class="text-sm font-bold text-slate-900">Mobile number</h2>
            @if($alumni->isContactVerified())
            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">Confirmed</span>
            @endif
        </div>
        <p class="text-sm text-slate-700 mb-4">{{ $alumni->phone_number ?: 'No phone number on record' }}</p>

        @if($pendingPhone)
        <form method="POST" action="{{ route('alumni.profile.phone.confirm', $school->slug) }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1 min-w-40">
                <label class="label" for="code">Code sent to {{ $pendingPhone }}</label>
                <input id="code" type="text" name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code"
                       class="field font-mono tracking-widest {{ $errors->has('code') ? 'is-error' : '' }}">
            </div>
            <button type="submit" class="btn-primary">Confirm</button>
        </form>
        <form method="POST" action="{{ route('alumni.profile.phone.cancel', $school->slug) }}" class="mt-2">
            @csrf
            <button type="submit" class="text-xs text-slate-500 hover:underline">Cancel the change</button>
        </form>
        @error('code')<p class="mt-2 text-xs text-red-500">{{ $message }}</p>@enderror
        @else
        <form method="POST" action="{{ route('alumni.profile.phone', $school->slug) }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1 min-w-40">
                <label class="label" for="phone_number">New mobile number</label>
                <input id="phone_number" type="tel" name="phone_number" value="{{ old('phone_number') }}" placeholder="e.g. 0244123456"
                       class="field {{ $errors->has('phone_number') ? 'is-error' : '' }}">
            </div>
            <button type="submit" class="btn-secondary">Change number</button>
        </form>
        @error('phone_number')<p class="mt-2 text-xs text-red-500">{{ $message }}</p>@enderror
        <p class="text-xs text-slate-400 mt-2">We'll text a code to the new number to confirm it. You log in with this number.</p>
        @endif
    </div>

    {{-- ── Work, location, about ── --}}
    <form method="POST" action="{{ route('alumni.profile.update', $school->slug) }}" class="card space-y-4"
          x-data="{ country: @js(old('country', $alumni->country ?: 'Ghana')) }">
        @csrf @method('PUT')
        <h2 class="text-sm font-bold text-slate-900">About you now</h2>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label" for="job_title">Job title</label>
                <input id="job_title" type="text" name="job_title" maxlength="255" value="{{ old('job_title', $alumni->job_title ?: $alumni->current_occupation) }}" placeholder="e.g. Nurse, Software Engineer" class="field">
            </div>
            <div>
                <label class="label" for="employer">Employer</label>
                <input id="employer" type="text" name="employer" maxlength="255" value="{{ old('employer', $alumni->employer) }}" placeholder="e.g. Korle Bu Teaching Hospital" class="field">
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="industry">Industry</label>
                <select id="industry" name="industry" class="field {{ $errors->has('industry') ? 'is-error' : '' }}">
                    <option value="">— Select —</option>
                    @foreach($industries as $industry)
                    <option value="{{ $industry }}" @selected(old('industry', $alumni->industry) === $industry)>{{ $industry }}</option>
                    @endforeach
                </select>
                @error('industry')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="country">Country</label>
                <input id="country" type="text" name="country" maxlength="80" x-model="country" class="field">
            </div>
            <div x-show="country.trim().toLowerCase() === 'ghana'">
                <label class="label" for="region_id">Region</label>
                <select id="region_id" name="region_id" class="field">
                    <option value="">— Select —</option>
                    @foreach($regions as $region)
                    <option value="{{ $region->id }}" @selected((int) old('region_id', $alumni->region_id) === $region->id)>{{ $region->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="current_location">Town or city</label>
                <input id="current_location" type="text" name="current_location" maxlength="255" value="{{ old('current_location', $alumni->current_location) }}" placeholder="e.g. Kumasi" class="field">
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $alumni->email) }}" class="field {{ $errors->has('email') ? 'is-error' : '' }}">
                @error('email')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="linkedin_url">LinkedIn profile <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="linkedin_url" type="url" name="linkedin_url" maxlength="255" value="{{ old('linkedin_url', $alumni->linkedin_url) }}"
                       placeholder="https://www.linkedin.com/in/your-name" class="field {{ $errors->has('linkedin_url') ? 'is-error' : '' }}">
                @error('linkedin_url')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="bio">A few words about you <span class="font-normal text-slate-400">(optional)</span></label>
                <textarea id="bio" name="bio" maxlength="500" rows="3" class="field h-auto py-2 resize-none">{{ old('bio', $alumni->bio) }}</textarea>
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="btn-primary">Save</button>
        </div>
    </form>

    {{-- ── Education ── --}}
    <div class="card space-y-4" x-data="{ adding: {{ $errors->hasAny(['institution', 'level', 'course', 'start_year', 'end_year']) ? 'true' : 'false' }} }">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Education after {{ $school->name }}</h2>
            <button type="button" class="text-xs font-semibold text-emerald-600 hover:underline" x-show="!adding" @click="adding = true">+ Add</button>
        </div>

        @forelse($alumni->education as $edu)
        <div class="flex items-start justify-between gap-3 py-2 {{ !$loop->last ? 'border-b border-slate-50' : '' }}">
            <div>
                <p class="text-sm font-semibold text-slate-900">{{ $edu->institution }}</p>
                <p class="text-xs text-slate-500">{{ $edu->levelLabel() }}@if($edu->course) · {{ $edu->course }}@endif</p>
                @if($edu->yearsLabel())<p class="text-[11px] text-slate-400">{{ $edu->yearsLabel() }}</p>@endif
            </div>
            <form method="POST" action="{{ route('alumni.profile.education.destroy', [$school->slug, $edu]) }}"
                  onsubmit="return confirm('Remove this qualification?')">
                @csrf @method('DELETE')
                <button type="submit" class="text-xs text-slate-400 hover:text-red-500">Remove</button>
            </form>
        </div>
        @empty
        <p class="text-sm text-slate-400" x-show="!adding">Add your university, college or professional qualifications.</p>
        @endforelse

        <form method="POST" action="{{ route('alumni.profile.education.store', $school->slug) }}" class="grid sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100" x-show="adding" x-cloak>
            @csrf
            <div class="sm:col-span-2">
                <label class="label" for="institution">Institution</label>
                <input id="institution" type="text" name="institution" required maxlength="255" value="{{ old('institution') }}" placeholder="e.g. University of Ghana" class="field {{ $errors->has('institution') ? 'is-error' : '' }}">
                @error('institution')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="level">Level</label>
                <select id="level" name="level" required class="field">
                    @foreach($levels as $key => $label)
                    <option value="{{ $key }}" @selected(old('level') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="course">Course</label>
                <input id="course" type="text" name="course" maxlength="255" value="{{ old('course') }}" placeholder="e.g. BSc Nursing" class="field">
            </div>
            <div>
                <label class="label" for="start_year">Start year</label>
                <input id="start_year" type="number" name="start_year" min="1950" max="{{ date('Y') + 8 }}" value="{{ old('start_year') }}" class="field">
            </div>
            <div>
                <label class="label" for="end_year">End year <span class="font-normal text-slate-400">(or expected)</span></label>
                <input id="end_year" type="number" name="end_year" min="1950" max="{{ date('Y') + 8 }}" value="{{ old('end_year') }}" class="field {{ $errors->has('end_year') ? 'is-error' : '' }}">
                @error('end_year')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2 flex justify-end gap-2">
                <button type="button" class="btn-secondary" @click="adding = false">Cancel</button>
                <button type="submit" class="btn-primary">Add</button>
            </div>
        </form>
    </div>

    {{-- ── Privacy ── --}}
    <form method="POST" action="{{ route('alumni.profile.sms', $school->slug) }}" class="card flex items-center justify-between gap-4 flex-wrap">
        @csrf @method('PUT')
        <div>
            <h2 class="text-sm font-bold text-slate-900">SMS updates</h2>
            <p class="text-xs text-slate-500">News, events and dues reminders from the association. Login codes are always sent.</p>
            @error('sms')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>
        @if($smsOptedOut)
        <button name="receive_sms" value="1" class="btn-primary">Turn SMS updates on</button>
        @else
        <button name="receive_sms" value="0" class="btn-secondary">Stop SMS updates</button>
        @endif
    </form>

    <form method="POST" action="{{ route('alumni.profile.privacy', $school->slug) }}" class="card space-y-3"
          x-data="{ listed: {{ $alumni->directory_visible ? 'true' : 'false' }} }">
        @csrf @method('PUT')
        <h2 class="text-sm font-bold text-slate-900">Privacy</h2>

        <label class="flex items-start gap-3">
            <input type="checkbox" name="directory_visible" value="1" x-model="listed" class="mt-0.5 rounded border-slate-300 text-emerald-600">
            <span>
                <span class="block text-sm font-semibold text-slate-800">List me in the alumni directory</span>
                <span class="block text-xs text-slate-500">Other logged-in alumni of {{ $school->name }} can find you. Your name, year and programme are always shown when listed.</span>
            </span>
        </label>

        <div class="pl-7 space-y-2" x-show="listed" x-cloak>
            <p class="text-xs font-semibold text-slate-500">Also show other alumni my:</p>
            @foreach([
                'show_photo'    => 'Photo',
                'show_work'     => 'Job, employer and industry',
                'show_location' => 'Town and region / country',
                'show_email'    => 'Email address',
                'show_phone'    => 'Phone number',
            ] as $key => $label)
            <label class="flex items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" name="{{ $key }}" value="1" @checked($alumni->shows($key)) class="rounded border-slate-300 text-emerald-600">
                {{ $label }}
            </label>
            @endforeach
        </div>

        <p class="text-[11px] text-slate-400">School staff can always see your full record.</p>
        <div class="flex justify-end">
            <button type="submit" class="btn-primary">Save privacy settings</button>
        </div>
    </form>

    {{-- ── Remove my data ── --}}
    @unless($alumni->removal_requested_at)
    <div class="card">
        <h2 class="text-sm font-bold text-slate-900">Remove my data</h2>
        <p class="text-sm text-slate-500 mt-1">Ask {{ $school->name }} to delete your alumni record and close this account. You'll be hidden from the directory straight away.</p>
        <form method="POST" action="{{ route('alumni.profile.removal', $school->slug) }}" class="mt-3"
              onsubmit="return confirm('Ask the school to delete your alumni record?')">
            @csrf
            <button type="submit" class="text-sm font-semibold text-red-600 hover:underline">Request removal</button>
        </form>
    </div>
    @endunless
</div>
@endsection
