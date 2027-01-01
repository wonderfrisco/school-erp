{{--
    The fields of the schedule / edit meeting form. The surrounding form's
    x-data must hold `type` and `f` (date, start, end, venue).

    @include('admin.pta._meeting-fields', [
        'meeting' => $meeting,            // null when scheduling a new one
        'audienceOptions' => $audienceOptions,
        'defaults' => $defaults,          // ['quorum', 'base', 'auto_reminders']
        'named' => $namedMembers,         // optional, named parents of the meeting's guest list
    ])
--}}
@php
    $m = $meeting ?? null;
    $idp = $m ? 'me-' : 'mt-';
    $types = \App\Models\PtaMeeting::TYPES;
    $audienceService = app(\App\Services\PtaAudienceService::class);
    $audValue = old('audience') ? $audienceService->normalize(old('audience')) : $m?->audience;
    $named = old('audience') ? $audienceService->namedMembers($audValue) : ($named ?? $audienceService->namedMembers($audValue));
    $agendaText = old('agenda', $m ? implode("\n", $m->agendaItems()) : '');
@endphp
@if($errors->any())<div class="pt-banner red" style="margin:0">{{ $errors->first() }}</div>@endif
<div>
    <label class="pt-f" for="{{ $idp }}title">Title</label>
    <input id="{{ $idp }}title" type="text" name="title" required maxlength="150" class="pt-fi" value="{{ old('title', $m?->title) }}" placeholder="e.g. Second term general meeting">
</div>
<div>
    <span class="pt-f">Type</span>
    <div class="pt-opts">
        @foreach($types as $k => $v)
        <label class="pt-opt"><input type="radio" name="type" value="{{ $k }}" x-model="type"><span>{{ $v }}<small>{{ ['general' => 'All members', 'emergency' => 'Urgent matter', 'executive' => 'Officers only', 'committee' => 'A committee'][$k] ?? '' }}</small></span></label>
        @endforeach
    </div>
</div>
<div>
    <span class="pt-f">Who’s invited</span>
    @include('admin.pta._audience-picker', [
        'value' => $audValue,
        'options' => $audienceOptions,
        'named' => $named,
        'meetingId' => $m?->id,
        // a new meeting follows the type; an existing one only suggests it
        'followType' => $m ? 'suggest' : true,
    ])
    @unless($m)
    <div class="pt-help" style="margin:6px 0 0">Quorum: {{ $defaults['quorum'] }}% of @if($defaults['base'] === 'general_all')<span x-text="type === 'general' ? 'all PTA members' : 'the parents invited'"></span>@else the parents invited @endif · <a href="{{ route('admin.pta.settings') }}" class="ax-link">change in PTA settings</a></div>
    @endunless
</div>
<div class="pt-g3">
    <div><label class="pt-f" for="{{ $idp }}date">Date</label><input id="{{ $idp }}date" type="date" name="meeting_date" required class="pt-fi" min="{{ today()->toDateString() }}" x-model="f.date"></div>
    <div><label class="pt-f" for="{{ $idp }}start">Starts</label><input id="{{ $idp }}start" type="time" name="start_time" required class="pt-fi" x-model="f.start"></div>
    <div><label class="pt-f" for="{{ $idp }}end">Ends <small>optional</small></label><input id="{{ $idp }}end" type="time" name="end_time" class="pt-fi" x-model="f.end"></div>
</div>
<div>
    <label class="pt-f" for="{{ $idp }}venue">Venue <small>optional</small></label>
    <input id="{{ $idp }}venue" type="text" name="venue" maxlength="150" class="pt-fi" x-model="f.venue" placeholder="e.g. Assembly hall">
    <div class="pt-quick">
        @foreach(['Assembly hall', 'School auditorium', 'Dining hall', 'Online'] as $v)
        <button type="button" @click="f.venue = @js($v)">{{ $v }}</button>
        @endforeach
    </div>
</div>
<div>
    <label class="pt-f" for="{{ $idp }}agenda">Agenda <small>optional · one item per line · parents see it on their invitation</small></label>
    <textarea id="{{ $idp }}agenda" name="agenda" rows="4" class="pt-fi" placeholder="Opening prayer&#10;Headmaster's report&#10;Any other business">{{ $agendaText }}</textarea>
</div>
@if($m)
<div style="max-width:220px">
    <label class="pt-f" for="{{ $idp }}quorum">Quorum for this meeting</label>
    <div style="display:flex;align-items:center;gap:6px"><input id="{{ $idp }}quorum" type="number" name="quorum_percentage" min="1" max="100" required class="pt-fi" value="{{ old('quorum_percentage', $m->quorum_percentage) }}"><b>%</b></div>
</div>
@endif
<label style="display:flex;gap:10px;align-items:flex-start;font-size:13px;cursor:pointer">
    <input type="hidden" name="auto_reminders" value="0">
    <input type="checkbox" name="auto_reminders" value="1" @checked(old('auto_reminders', ($m ? $m->auto_reminders : $defaults['auto_reminders']) ? '1' : '0') === '1') style="width:17px;height:17px;margin-top:2px;accent-color:var(--ax-green)">
    <span>Text reminders automatically<span class="pt-help" style="display:block;margin:2px 0 0">A week, two days and the morning before, each with the parent’s own RSVP link{{ current_school()?->ptaOption('show_pass') ? ' and QR entry pass' : '' }}.@if($m) Moving the date starts them again for the new date.@endif</span></span>
</label>
