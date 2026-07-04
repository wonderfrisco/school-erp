@extends('layouts.app')
@section('page_title', $quiz->title)
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.course', $quiz->course) }}" style="color:var(--primary)">{{ Str::limit($quiz->course?->title, 18) }}</a><span class="mx-2">/</span><span>{{ Str::limit($quiz->title, 20) }}</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showQ: false, showImport: false, qType: 'mcq_single' }">

{{-- Header --}}
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:18px;font-weight:800;color:#111827">{{ $quiz->title }}</h1>
        <p style="font-size:11px;color:#9ca3af">{{ $quiz->questions->count() }} questions · {{ $quiz->time_limit_minutes ? $quiz->time_limit_minutes . ' min' : 'No time limit' }} · {{ $quiz->attempts_allowed }} attempt(s)</p>
    </div>
    <div style="display:flex;align-items:center;gap:6px">
        @if(!$quiz->is_published)
        <span style="font-size:9px;font-weight:700;padding:4px 10px;border-radius:20px;background:#fffbeb;color:#d97706">DRAFT</span>
        <form method="POST" action="{{ route('admin.lms.quizzes.publish', $quiz) }}" style="display:inline">@csrf
            <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 14px">Publish</button>
        </form>
        @else
        <span style="font-size:9px;font-weight:700;padding:4px 10px;border-radius:20px;background:#ecfdf5;color:#059669">PUBLISHED</span>
        @endif
        <a href="{{ route('admin.lms.quizzes.results', $quiz) }}" style="font-size:11px;padding:6px 14px;background:#eff6ff;color:#3b82f6;border-radius:8px;text-decoration:none">Results</a>
        <form method="POST" action="{{ route('admin.lms.quizzes.sync-grades', $quiz) }}" style="display:inline">@csrf
            <button type="submit" style="font-size:11px;padding:6px 14px;background:#f3f4f6;color:#6b7280;border-radius:8px;border:none;cursor:pointer">Sync Grades</button>
        </form>
    </div>
</div>

{{-- Questions --}}
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px">
    <h2 style="font-size:14px;font-weight:700;color:#111827">Questions ({{ $quiz->questions->count() }})</h2>
    <div style="display:flex;align-items:center;gap:6px">
        <button @click="showImport = true" style="font-size:11px;padding:6px 14px;gap:4px;display:inline-flex;align-items:center;background:#f3f4f6;color:#374151;border:none;border-radius:8px;cursor:pointer;font-weight:600" onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">
            <svg style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Import CSV
        </button>
        <button @click="showQ = true" class="btn-primary" style="font-size:11px;padding:6px 14px;gap:4px">
            <svg style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Question
        </button>
    </div>
</div>

@forelse($quiz->questions as $i => $q)
<div class="card" style="padding:16px">
    <div style="display:flex;align-items:start;justify-content:space-between;gap:12px">
        <div style="display:flex;gap:10px;flex:1">
            <span style="width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:900;background:var(--primary-soft);color:var(--primary);flex-shrink:0">{{ $i + 1 }}</span>
            <div style="flex:1">
                <div style="display:flex;align-items:center;gap:6px;margin-bottom:6px">
                    <span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:#eff6ff;color:#3b82f6;text-transform:uppercase">{{ str_replace('_', ' ', $q->type) }}</span>
                    <span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:{{ $q->difficulty === 'easy' ? '#ecfdf5;color:#059669' : ($q->difficulty === 'hard' ? '#fef2f2;color:#ef4444' : '#fffbeb;color:#d97706') }}">{{ $q->difficulty }}</span>
                    <span style="font-size:9px;color:#9ca3af">{{ $q->points }} pt{{ $q->points > 1 ? 's' : '' }}</span>
                </div>
                <p style="font-size:13px;color:#111827;line-height:1.5">{!! nl2br(e($q->question_text)) !!}</p>
                @if($q->options && is_array($q->options))
                <div style="margin-top:8px;display:flex;flex-direction:column;gap:4px">
                    @foreach($q->options as $opt)
                    @php $isCorrect = is_array($q->correct_answer) && in_array($opt, $q->correct_answer); @endphp
                    <div style="display:flex;align-items:center;gap:6px;padding:4px 8px;border-radius:6px;font-size:11px;{{ $isCorrect ? 'background:#ecfdf5;color:#059669;font-weight:600' : 'color:#6b7280' }}">
                        @if($isCorrect)<svg style="width:12px;height:12px;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>@else<span style="width:12px;height:12px;border:1.5px solid #d1d5db;border-radius:50%;flex-shrink:0"></span>@endif
                        {{ $opt }}
                    </div>
                    @endforeach
                </div>
                @endif
                @if($q->explanation)<p style="font-size:10px;color:#9ca3af;margin-top:6px;font-style:italic">{{ $q->explanation }}</p>@endif
            </div>
        </div>
        <form method="POST" action="{{ route('admin.lms.questions.destroy', $q) }}" style="display:inline">@csrf @method('DELETE')
            <button type="submit" style="width:24px;height:24px;border-radius:6px;display:flex;align-items:center;justify-content:center;background:none;border:none;color:#d1d5db;cursor:pointer" onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='#d1d5db'" onclick="return confirm('Remove this question?')">
                <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
        </form>
    </div>
</div>
@empty
<div class="card" style="padding:40px;text-align:center">
    <p style="font-size:12px;color:#9ca3af">No questions yet. Add questions to build the quiz.</p>
</div>
@endforelse

{{-- Add Question Modal --}}
<div x-show="showQ" x-cloak style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px)" @click="showQ = false"></div>
    <div style="position:relative;background:#fff;border-radius:16px;box-shadow:0 25px 50px -12px rgba(0,0,0,.25);max-width:550px;width:100%;z-index:10;overflow:hidden;max-height:90vh;overflow-y:auto" @click.stop>
        <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)"><h3 style="font-size:14px;font-weight:700;color:#fff">Add Question</h3></div>
        <form method="POST" action="{{ route('admin.lms.questions.store', $quiz) }}" style="padding:24px;display:flex;flex-direction:column;gap:14px">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px">
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Type</label>
                    <select name="type" x-model="qType" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                        @foreach(\App\Models\LmsQuestion::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Points</label>
                    <input type="number" name="points" value="1" min="0.5" step="0.5" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                </div>
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Difficulty</label>
                    <select name="difficulty" class="form-input" style="width:100%;margin-top:4px;font-size:12px">
                        <option value="easy">Easy</option><option value="medium" selected>Medium</option><option value="hard">Hard</option>
                    </select>
                </div>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Question <span style="color:#ef4444">*</span></label>
                <textarea name="question_text" required rows="3" class="form-input" style="width:100%;margin-top:4px" placeholder="Type your question..."></textarea>
            </div>

            <template x-if="qType === 'mcq_single' || qType === 'mcq_multi'">
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Options (one per line)</label>
                    <textarea name="options_raw" rows="4" class="form-input" style="width:100%;margin-top:4px;font-family:monospace" placeholder="Option A&#10;Option B&#10;Option C&#10;Option D"></textarea>
                    <p style="font-size:9px;color:#9ca3af;margin-top:4px">Enter each option on a new line</p>
                </div>
            </template>

            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Correct Answer</label>
                <template x-if="qType === 'true_false'">
                    <select name="correct_answer" class="form-input" style="width:100%;margin-top:4px"><option value="True">True</option><option value="False">False</option></select>
                </template>
                <template x-if="qType !== 'true_false'">
                    <input type="text" name="correct_answer" class="form-input" style="width:100%;margin-top:4px;font-size:12px" placeholder="Exact text of correct option (or answer for short answer)">
                </template>
            </div>

            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Explanation (optional)</label>
                <input type="text" name="explanation" class="form-input" style="width:100%;margin-top:4px;font-size:12px" placeholder="Why this is the correct answer...">
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Topic Tag</label>
                <input type="text" name="topic_tag" class="form-input" style="width:100%;margin-top:4px;font-size:12px" placeholder="e.g. Algebra, Photosynthesis">
            </div>
            <div style="display:flex;gap:8px;padding-top:4px">
                <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Add Question</button>
                <button type="button" @click="showQ = false" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;border:none;cursor:pointer">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Import CSV Modal --}}
<div x-show="showImport" x-cloak style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px)" @click="showImport = false"></div>
    <div style="position:relative;background:#fff;border-radius:16px;box-shadow:0 25px 50px -12px rgba(0,0,0,.25);max-width:500px;width:100%;z-index:10;overflow:hidden" @click.stop>
        <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)"><h3 style="font-size:14px;font-weight:700;color:#fff">Import Questions from CSV</h3></div>
        <div style="padding:24px;display:flex;flex-direction:column;gap:16px">
            <div style="padding:14px;background:#f0fdf4;border-radius:10px;border:1px solid #bbf7d0">
                <p style="font-size:11px;font-weight:600;color:#166534;margin-bottom:8px">CSV Format</p>
                <p style="font-size:10px;color:#15803d;line-height:1.6">
                    Required columns: <code style="background:#dcfce7;padding:1px 4px;border-radius:3px">type</code>,
                    <code style="background:#dcfce7;padding:1px 4px;border-radius:3px">question_text</code>,
                    <code style="background:#dcfce7;padding:1px 4px;border-radius:3px">points</code><br>
                    Optional: <code style="background:#dcfce7;padding:1px 4px;border-radius:3px">difficulty</code>,
                    <code style="background:#dcfce7;padding:1px 4px;border-radius:3px">options</code> (pipe-separated),
                    <code style="background:#dcfce7;padding:1px 4px;border-radius:3px">correct_answer</code>,
                    <code style="background:#dcfce7;padding:1px 4px;border-radius:3px">explanation</code>,
                    <code style="background:#dcfce7;padding:1px 4px;border-radius:3px">topic_tag</code>
                </p>
                <p style="font-size:10px;color:#15803d;margin-top:6px">Types: mcq_single, mcq_multi, true_false, short_answer, essay, fill_blank</p>
            </div>
            <a href="{{ route('admin.lms.questions.template') }}" style="display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:600;color:var(--primary);text-decoration:none">
                <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Download Template CSV
            </a>
            <form method="POST" action="{{ route('admin.lms.questions.import', $quiz) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:12px">
                @csrf
                <div style="border:2px dashed #e5e7eb;border-radius:12px;padding:24px;text-align:center" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='#e5e7eb'">
                    <svg style="width:28px;height:28px;color:#d1d5db;margin:0 auto 6px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <p style="font-size:11px;color:#6b7280;margin-bottom:6px">Choose a CSV file</p>
                    <input type="file" name="csv_file" accept=".csv,.txt" required style="font-size:12px">
                </div>
                <div style="display:flex;gap:8px">
                    <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Import Questions</button>
                    <button type="button" @click="showImport = false" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;border:none;cursor:pointer">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

</div>
@endsection
