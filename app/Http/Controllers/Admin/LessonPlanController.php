<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LessonPlan;
use App\Models\SchemeOfWork;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LessonPlanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('view_planning');

        $query = LessonPlan::with(['subject', 'class_', 'term', 'teacher'])
            ->orderByDesc('week_start_date');

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->term_id) {
            $query->where('term_id', $request->term_id);
        }
        if ($request->subject_id) {
            $query->where('subject_id', $request->subject_id);
        }
        if ($request->class_id) {
            $query->where('class_id', $request->class_id);
        }
        if ($request->teacher_id) {
            $query->where('teacher_id', $request->teacher_id);
        }

        $plans = $query->paginate(25)->withQueryString();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $classes = SchoolClass::orderBy('name')->get();
        $teachers = Staff::orderBy('full_name')->get(['id', 'full_name', 'user_id']);

        $base = LessonPlan::query();
        $counts = [
            'all' => (clone $base)->count(),
            'draft' => (clone $base)->where('status', 'draft')->count(),
            'submitted' => (clone $base)->where('status', 'submitted')->count(),
            'approved' => (clone $base)->where('status', 'approved')->count(),
            'returned' => (clone $base)->where('status', 'returned')->count(),
        ];

        return view('admin.academic.lesson-plans.index', compact(
            'plans', 'terms', 'subjects', 'classes', 'teachers', 'counts'
        ));
    }

    public function create(): View
    {
        $this->authorize('manage_planning');

        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $classes = SchoolClass::orderBy('name')->get();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $activeTerm = Term::where('is_active', true)->first();

        return view('admin.academic.lesson-plans.create', compact('subjects', 'classes', 'terms', 'activeTerm'));
    }

    public function store(Request $request)
    {
        $this->authorize('manage_planning');

        $data = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'class_id' => 'required|exists:school_classes,id',
            'term_id' => 'required|exists:terms,id',
            'week_number' => 'required|integer|min:1|max:20',
            'week_start_date' => 'required|date',
            'title' => 'required|string|max:300',
            'topic' => 'required|string|max:300',
            'objectives' => 'nullable|string|max:3000',
            'introduction' => 'nullable|string|max:3000',
            'development' => 'nullable|string|max:5000',
            'conclusion' => 'nullable|string|max:3000',
            'assessment_methods' => 'nullable|string|max:2000',
            'resources_materials' => 'nullable|string|max:2000',
            'remarks' => 'nullable|string|max:1000',
            'scheme_week_id' => 'nullable|exists:scheme_of_work_weeks,id',
            'action' => 'required|in:draft,submit',
        ]);

        $action = $data['action'];
        unset($data['action']);

        $term = Term::findOrFail($data['term_id']);

        $plan = LessonPlan::create(array_merge($data, [
            'school_id' => current_school()->id,
            'academic_year_id' => $term->academic_year_id,
            'teacher_id' => auth()->id(),
            'status' => $action === 'submit' ? 'submitted' : 'draft',
            'submitted_at' => $action === 'submit' ? now() : null,
        ]));

        $msg = $action === 'submit' ? 'Lesson plan submitted for review.' : 'Lesson plan saved as draft.';

        return redirect()->route('admin.academic.lesson-plans.show', $plan)->with('success', $msg);
    }

    public function show(LessonPlan $plan): View
    {
        $this->authorize('view_planning');

        $plan->load(['subject', 'class_', 'term.academicYear', 'teacher', 'reviewer', 'schemeWeek.scheme']);

        return view('admin.academic.lesson-plans.show', compact('plan'));
    }

    public function edit(LessonPlan $plan): View
    {
        $this->authorize('manage_planning');
        abort_if(! $plan->isEditable(), 403, 'This plan cannot be edited.');
        $plan->load(['subject', 'class_', 'term']);
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $classes = SchoolClass::orderBy('name')->get();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $activeTerm = Term::where('is_active', true)->first();

        return view('admin.academic.lesson-plans.create', compact('plan', 'subjects', 'classes', 'terms', 'activeTerm'));
    }

    public function update(Request $request, LessonPlan $plan)
    {
        $this->authorize('manage_planning');
        abort_if(! $plan->isEditable(), 403);

        $data = $request->validate([
            'week_number' => 'required|integer|min:1|max:20',
            'week_start_date' => 'required|date',
            'title' => 'required|string|max:300',
            'topic' => 'required|string|max:300',
            'objectives' => 'nullable|string|max:3000',
            'introduction' => 'nullable|string|max:3000',
            'development' => 'nullable|string|max:5000',
            'conclusion' => 'nullable|string|max:3000',
            'assessment_methods' => 'nullable|string|max:2000',
            'resources_materials' => 'nullable|string|max:2000',
            'remarks' => 'nullable|string|max:1000',
            'scheme_week_id' => 'nullable|exists:scheme_of_work_weeks,id',
            'action' => 'required|in:draft,submit',
        ]);

        $action = $data['action'];
        unset($data['action']);

        if ($action === 'submit') {
            $data['status'] = 'submitted';
            $data['submitted_at'] = now();
            $data['review_comment'] = null;
        } else {
            $data['status'] = 'draft';
        }

        $plan->update($data);

        $msg = $action === 'submit' ? 'Plan resubmitted for review.' : 'Plan saved.';

        return redirect()->route('admin.academic.lesson-plans.show', $plan)->with('success', $msg);
    }

    public function destroy(LessonPlan $plan)
    {
        $this->authorize('manage_planning');
        abort_if(! $plan->isDraft(), 403, 'Only draft plans can be deleted.');
        $plan->delete();

        return redirect()->route('admin.academic.lesson-plans.index')->with('success', 'Plan deleted.');
    }

    public function submit(LessonPlan $plan)
    {
        $this->authorize('manage_planning');
        abort_if(! $plan->isEditable(), 403);
        $plan->update(['status' => 'submitted', 'submitted_at' => now(), 'review_comment' => null]);

        return back()->with('success', 'Plan submitted for review.');
    }

    public function approve(LessonPlan $plan)
    {
        $this->authorize('approve_lesson_plans');
        abort_if(! $plan->isSubmitted(), 403);
        $plan->update(['status' => 'approved', 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);

        return back()->with('success', 'Lesson plan approved.');
    }

    public function returnPlan(Request $request, LessonPlan $plan)
    {
        $this->authorize('approve_lesson_plans');
        abort_if(! $plan->isSubmitted(), 403);
        $plan->update([
            'status' => 'returned',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_comment' => $request->validate(['review_comment' => 'required|string|max:2000'])['review_comment'],
        ]);

        return back()->with('success', 'Plan returned to teacher with comments.');
    }

    public function schemeWeeks(Request $request)
    {
        $this->authorize('view_planning');

        $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'class_id' => 'required|exists:school_classes,id',
            'term_id' => 'required|exists:terms,id',
        ]);

        $scheme = SchemeOfWork::where([
            'subject_id' => $request->subject_id,
            'class_id' => $request->class_id,
            'term_id' => $request->term_id,
            'status' => 'published',
        ])->with('weeks')->first();

        return response()->json([
            'weeks' => $scheme
                ? $scheme->weeks->map(fn ($w) => ['id' => $w->id, 'week' => $w->week_number, 'topic' => $w->topic])
                : [],
        ]);
    }
}
