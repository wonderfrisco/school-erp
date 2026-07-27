@extends('student.layout')
@section('page_title', 'My Planner')

@section('content')
<div class="space-y-6" x-data="planner()">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">My Academic Planner</h1>
            <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Track your goals and study tasks</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('student.planner.tasks.create') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add Task
            </a>
            <a href="{{ route('student.planner.goals.create') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 border border-gray-200 dark:border-slate-600 text-gray-700 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                New Goal
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-500/30 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300">
        {{ session('success') }}
    </div>
    @endif

    @if($overdue > 0)
    <div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-500/30 px-4 py-3 text-sm text-red-800 dark:text-red-300 flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        You have <strong>{{ $overdue }} overdue {{ Str::plural('task', $overdue) }}</strong>. Get them done!
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ── Left: Goals ── --}}
        <div class="lg:col-span-1 space-y-4">
            <h2 class="text-sm font-bold text-gray-700 dark:text-slate-300 uppercase tracking-wider">My Goals</h2>

            @forelse($goals as $goal)
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white leading-tight">{{ $goal->title }}</p>
                        @if($goal->target_date)
                        <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">Target: {{ $goal->target_date->format('d M Y') }}</p>
                        @endif
                    </div>
                    <div class="flex gap-1 flex-shrink-0">
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $goal->categoryBadge() }}">
                            {{ ucfirst($goal->category) }}
                        </span>
                    </div>
                </div>

                {{-- Progress bar --}}
                <div>
                    <div class="flex justify-between text-xs text-gray-500 dark:text-slate-400 mb-1">
                        <span>Progress</span>
                        <span>{{ $goal->progress }}%</span>
                    </div>
                    <div class="h-2 bg-gray-100 dark:bg-slate-700 rounded-full overflow-hidden">
                        <div class="h-full rounded-full transition-all
                            {{ $goal->progress >= 100 ? 'bg-emerald-500' : ($goal->progress >= 50 ? 'bg-blue-500' : 'bg-amber-400') }}"
                             style="width:{{ $goal->progress }}%"></div>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <span class="px-2 py-0.5 rounded-full font-medium {{ $goal->statusBadge() }}">
                        {{ ucfirst($goal->status) }}
                    </span>
                    <span class="text-gray-400 dark:text-slate-500">
                        {{ $goal->done_tasks_count ?? 0 }}/{{ $goal->tasks_count ?? 0 }} tasks done
                    </span>
                </div>

                {{-- Edit & delete --}}
                <div class="pt-1 border-t border-gray-50 dark:border-slate-700/50 flex gap-3"
                     x-data="{ editing: false }">
                    <button @click="editing = !editing"
                            class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-medium">
                        Edit
                    </button>
                    <form method="POST" action="{{ route('student.planner.goals.destroy', $goal) }}"
                          onsubmit="return confirm('Delete this goal?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs text-red-500 hover:underline font-medium">Delete</button>
                    </form>

                    {{-- Inline edit form --}}
                    <div x-show="editing" x-cloak class="w-full mt-2 pt-2 border-t border-gray-100 dark:border-slate-700">
                        <form method="POST" action="{{ route('student.planner.goals.update', $goal) }}" class="space-y-2">
                            @csrf @method('PATCH')
                            <input name="title" value="{{ $goal->title }}" required
                                   class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-lg px-3 py-1.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <div class="grid grid-cols-2 gap-2">
                                <select name="status" class="text-sm border border-gray-200 dark:border-slate-600 rounded-lg px-2 py-1.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    @foreach(['active','completed','abandoned'] as $s)
                                    <option value="{{ $s }}" {{ $goal->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                                    @endforeach
                                </select>
                                <input type="number" name="progress" min="0" max="100" value="{{ $goal->progress }}"
                                       class="text-sm border border-gray-200 dark:border-slate-600 rounded-lg px-2 py-1.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                       placeholder="% done">
                            </div>
                            <input type="hidden" name="category" value="{{ $goal->category }}">
                            <input type="hidden" name="description" value="{{ $goal->description }}">
                            <input type="hidden" name="target_date" value="{{ $goal->target_date?->format('Y-m-d') }}">
                            <button type="submit" class="w-full text-xs font-semibold bg-emerald-600 text-white rounded-lg py-1.5 hover:bg-emerald-700 transition-colors">
                                Save
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @empty
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-8 text-center">
                <div class="w-12 h-12 bg-gray-50 dark:bg-slate-800 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-gray-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                </div>
                <p class="text-sm text-gray-500 dark:text-slate-400">No goals yet</p>
                <a href="{{ route('student.planner.goals.create') }}" class="mt-2 inline-block text-xs text-emerald-600 dark:text-emerald-400 font-medium hover:underline">
                    Set your first goal →
                </a>
            </div>
            @endforelse
        </div>

        {{-- ── Right: Upcoming Tasks ── --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-gray-700 dark:text-slate-300 uppercase tracking-wider">Upcoming Tasks</h2>
                <a href="{{ route('student.planner.tasks.create') }}"
                   class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-medium">
                    + Add task
                </a>
            </div>

            @forelse($upcoming as $task)
            <div class="bg-white dark:bg-slate-900 rounded-2xl border {{ $task->isOverdue() ? 'border-red-200 dark:border-red-500/30' : 'border-gray-200 dark:border-slate-700/60' }} p-4">
                <div class="flex items-start gap-3">
                    {{-- Toggle button --}}
                    <form method="POST" action="{{ route('student.planner.tasks.toggle', $task) }}" class="flex-shrink-0 mt-0.5">
                        @csrf @method('PATCH')
                        <button type="submit"
                                class="w-5 h-5 rounded-full border-2 {{ $task->isDone() ? 'bg-emerald-500 border-emerald-500' : 'border-gray-300 dark:border-slate-600 hover:border-emerald-400' }} flex items-center justify-center transition-colors">
                            @if($task->isDone())
                            <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            @endif
                        </button>
                    </form>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white {{ $task->isDone() ? 'line-through text-gray-400 dark:text-slate-500' : '' }} leading-tight">
                                {{ $task->title }}
                            </p>
                            <div class="flex gap-1.5 flex-shrink-0">
                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $task->priorityBadge() }}">
                                    {{ ucfirst($task->priority) }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-400 dark:text-slate-500">
                            @if($task->due_date)
                            <span class="{{ $task->isOverdue() ? 'text-red-500 dark:text-red-400 font-medium' : '' }}">
                                {{ $task->isOverdue() ? 'Overdue: ' : 'Due: ' }}{{ $task->due_date->format('d M') }}{{ $task->due_time ? ' at '.substr($task->due_time,0,5) : '' }}
                            </span>
                            @endif
                            @if($task->subject)
                            <span>{{ $task->subject->name }}</span>
                            @endif
                            @if($task->goal)
                            <span class="text-emerald-500 dark:text-emerald-400">Goal: {{ Str::limit($task->goal->title, 30) }}</span>
                            @endif
                        </div>

                        @if($task->description)
                        <p class="mt-1 text-xs text-gray-500 dark:text-slate-400 line-clamp-2">{{ $task->description }}</p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('student.planner.tasks.destroy', $task) }}"
                          onsubmit="return confirm('Remove task?')" class="flex-shrink-0">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-gray-300 dark:text-slate-600 hover:text-red-400 transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-12 text-center">
                <p class="text-gray-400 dark:text-slate-500 text-sm">No pending tasks. You're all caught up!</p>
                <a href="{{ route('student.planner.tasks.create') }}"
                   class="mt-2 inline-block text-xs text-emerald-600 dark:text-emerald-400 font-medium hover:underline">
                    + Add a task
                </a>
            </div>
            @endforelse
        </div>
    </div>

</div>

<script>
function planner() {
    return {};
}
</script>
@endsection
