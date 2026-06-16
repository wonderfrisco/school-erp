{{--
    Shared teacher status card.
    Props: $entry (array with staff|subject|class|entered|enrolled|pending|last_entry|status)
           $color   'emerald' | 'red'
           $label   e.g. 'entries' | 'pending'
    Inherited scope: $termId, $yearId (from main view via @include chain)
--}}
<div class="flex items-center gap-2.5 px-3 py-2 rounded-xl border transition-colors
            {{ $color === 'emerald'
                ? 'bg-emerald-50/60 dark:bg-emerald-500/5 border-emerald-100 dark:border-emerald-500/10'
                : 'bg-red-50/60 dark:bg-red-500/5 border-red-100 dark:border-red-500/10' }}">

    {{-- Avatar --}}
    <div class="w-6 h-6 rounded-full flex items-center justify-center text-[9px] font-bold flex-shrink-0
                {{ $color === 'emerald'
                    ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400'
                    : 'bg-red-100 dark:bg-red-500/20 text-red-600 dark:text-red-400' }}">
        {{ $entry['staff'] ? ($entry['staff']->initials ?? substr($entry['staff']->full_name, 0, 1)) : '?' }}
    </div>

    {{-- Name + class --}}
    <div class="flex-1 min-w-0">
        <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 truncate">
            {{ $entry['staff']?->full_name ?? ($color === 'red' ? 'No teacher assigned' : 'Unknown') }}
        </p>
        <p class="text-[10px] text-gray-400">{{ $entry['class']->name }}</p>
    </div>

    {{-- Right side --}}
    @if($color === 'emerald' && $entry['last_entry'])
    <span class="text-[9px] text-emerald-500 dark:text-emerald-400 flex-shrink-0">
        {{ \Carbon\Carbon::parse($entry['last_entry'])->diffForHumans() }}
    </span>
    @elseif($color === 'red')
    <div class="flex items-center gap-2 flex-shrink-0">
        <span class="text-[9px] font-bold text-red-500">
            {{ $entry['enrolled'] }} {{ $label }}
        </span>
        @if(!empty($entry['staff']?->phone_number))
        @can('send_sms')
        <form method="POST" action="{{ route('admin.grades.subject-entry-status.remind') }}">
            @csrf
            <input type="hidden" name="staff_ids[]" value="{{ $entry['staff']->id }}">
            <input type="hidden" name="term_id"     value="{{ $termId ?? '' }}">
            <input type="hidden" name="year_id"     value="{{ $yearId ?? '' }}">
            <input type="hidden"
                   name="pending_combos[{{ $entry['staff']->id }}][]"
                   value="{{ $entry['subject']->name . ' · ' . $entry['class']->name }}">
            <button type="submit"
                    class="text-[9px] font-bold text-primary-600 dark:text-primary-400
                           hover:underline leading-none"
                    title="Send SMS reminder to {{ $entry['staff']->full_name }}">
                Remind
            </button>
        </form>
        @endcan
        @endif
    </div>
    @endif
</div>
