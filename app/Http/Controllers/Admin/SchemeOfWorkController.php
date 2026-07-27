<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchemeOfWork;
use App\Models\SchemeOfWorkWeek;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchemeOfWorkController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('view_planning');

        $query = SchemeOfWork::with(['subject', 'class_', 'term.academicYear', 'createdBy'])
            ->withCount('weeks');

        if ($request->term_id) {
            $query->where('term_id', $request->term_id);
        }
        if ($request->subject_id) {
            $query->where('subject_id', $request->subject_id);
        }
        if ($request->class_id) {
            $query->where('class_id', $request->class_id);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }

        $schemes = $query->latest()->paginate(20)->withQueryString();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $classes = SchoolClass::orderBy('name')->get();

        return view('admin.academic.schemes.index', compact('schemes', 'terms', 'subjects', 'classes'));
    }

    public function create(): View
    {
        $this->authorize('manage_planning');

        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $classes = SchoolClass::orderBy('name')->get();
        $terms = Term::with('academicYear')->orderByDesc('id')->get();

        return view('admin.academic.schemes.create', compact('subjects', 'classes', 'terms'));
    }

    public function store(Request $request)
    {
        $this->authorize('manage_planning');

        $data = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'class_id' => 'required|exists:school_classes,id',
            'term_id' => 'required|exists:terms,id',
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
        ]);

        $term = Term::findOrFail($data['term_id']);

        $scheme = SchemeOfWork::create(array_merge($data, [
            'school_id' => current_school()->id,
            'academic_year_id' => $term->academic_year_id,
            'created_by' => auth()->id(),
            'status' => 'draft',
        ]));

        return redirect()->route('admin.academic.schemes.show', $scheme)
            ->with('success', 'Scheme of work created. Add your weekly topics below.');
    }

    public function show(SchemeOfWork $scheme): View
    {
        $this->authorize('view_planning');

        $scheme->load(['subject', 'class_', 'term.academicYear', 'createdBy', 'weeks']);

        return view('admin.academic.schemes.show', compact('scheme'));
    }

    public function update(Request $request, SchemeOfWork $scheme)
    {
        $this->authorize('manage_planning');

        $scheme->update($request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
        ]));

        return back()->with('success', 'Scheme updated.');
    }

    public function destroy(SchemeOfWork $scheme)
    {
        $this->authorize('manage_planning');

        $scheme->delete();

        return redirect()->route('admin.academic.schemes.index')->with('success', 'Scheme deleted.');
    }

    public function publish(SchemeOfWork $scheme)
    {
        $this->authorize('manage_planning');

        $scheme->update(['status' => $scheme->isPublished() ? 'draft' : 'published']);
        $label = $scheme->fresh()->isPublished() ? 'published' : 'set back to draft';

        return back()->with('success', "Scheme {$label}.");
    }

    public function storeWeek(Request $request, SchemeOfWork $scheme)
    {
        $this->authorize('manage_planning');

        $data = $request->validate([
            'week_number' => 'required|integer|min:1|max:20',
            'topic' => 'required|string|max:300',
            'subtopics' => 'nullable|string|max:2000',
            'learning_objectives' => 'nullable|string|max:2000',
            'resources' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        $week = $scheme->weeks()->updateOrCreate(
            ['week_number' => $data['week_number']],
            $data
        );

        if ($request->wantsJson()) {
            return response()->json(['week' => $week]);
        }

        return back()->with('success', "Week {$data['week_number']} saved.");
    }

    public function updateWeek(Request $request, SchemeOfWorkWeek $week)
    {
        $this->authorize('manage_planning');

        $week->update($request->validate([
            'topic' => 'required|string|max:300',
            'subtopics' => 'nullable|string|max:2000',
            'learning_objectives' => 'nullable|string|max:2000',
            'resources' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]));

        if ($request->wantsJson()) {
            return response()->json(['week' => $week]);
        }

        return back()->with('success', 'Week updated.');
    }

    public function destroyWeek(SchemeOfWorkWeek $week)
    {
        $this->authorize('manage_planning');

        $week->delete();

        if (request()->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Week removed.');
    }
}
