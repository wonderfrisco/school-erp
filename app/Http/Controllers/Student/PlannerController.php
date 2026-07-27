<?php

namespace App\Http\Controllers\Student;

use App\Models\StudentGoal;
use App\Models\StudentPlannerTask;
use App\Models\Subject;
use Illuminate\Http\Request;

class PlannerController extends BaseStudentPortalController
{
    public function index()
    {
        $student = $this->getStudent();

        $goals = StudentGoal::where('student_id', $student->id)
            ->withCount(['tasks', 'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done')])
            ->orderByRaw("FIELD(status,'active','completed','abandoned')")
            ->get();

        $base = fn () => StudentPlannerTask::where('student_id', $student->id)
            ->where('status', '!=', 'done')
            ->whereNotNull('due_date');

        $upcoming = $base()->orderBy('due_date')->with('subject', 'goal')->limit(10)->get();
        $overdue = $base()->where('due_date', '<', today())->count();

        return view('student.planner.index', compact('student', 'goals', 'upcoming', 'overdue'));
    }

    // ── Goals ──────────────────────────────────────────────────────────────────

    public function createGoal()
    {
        $student = $this->getStudent();

        return view('student.planner.goal-form', compact('student'));
    }

    public function storeGoal(Request $request)
    {
        $student = $this->getStudent();
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
            'category' => 'required|in:academic,personal,extracurricular',
            'target_date' => 'nullable|date|after:today',
        ]);
        $data['student_id'] = $student->id;
        $data['school_id'] = $student->school_id;

        StudentGoal::create($data);

        return redirect()->route('student.planner')->with('success', 'Goal added.');
    }

    public function updateGoal(Request $request, StudentGoal $goal)
    {
        $student = $this->getStudent();
        $this->authorizeStudentOwner($goal, $student);

        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
            'category' => 'required|in:academic,personal,extracurricular',
            'target_date' => 'nullable|date',
            'status' => 'required|in:active,completed,abandoned',
            'progress' => 'required|integer|min:0|max:100',
        ]);

        $goal->update($data);

        return redirect()->route('student.planner')->with('success', 'Goal updated.');
    }

    public function destroyGoal(StudentGoal $goal)
    {
        $student = $this->getStudent();
        $this->authorizeStudentOwner($goal, $student);
        $goal->delete();

        return redirect()->route('student.planner')->with('success', 'Goal deleted.');
    }

    // ── Tasks ─────────────────────────────────────────────────────────────────

    public function createTask()
    {
        $student = $this->getStudent();
        $goals = StudentGoal::where('student_id', $student->id)->where('status', 'active')->get();
        $subjects = Subject::orderBy('name')->get();

        return view('student.planner.task-form', compact('student', 'goals', 'subjects'));
    }

    public function storeTask(Request $request)
    {
        $student = $this->getStudent();
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
            'goal_id' => 'nullable|exists:student_goals,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'due_date' => 'nullable|date',
            'due_time' => 'nullable|date_format:H:i',
            'priority' => 'required|in:low,medium,high',
        ]);
        $data['student_id'] = $student->id;
        $data['school_id'] = $student->school_id;

        StudentPlannerTask::create($data);

        return redirect()->route('student.planner')->with('success', 'Task added.');
    }

    public function toggleTask(StudentPlannerTask $task)
    {
        $student = $this->getStudent();
        $this->authorizeStudentOwner($task, $student);

        $isDone = $task->status === 'done';
        $task->update([
            'status' => $isDone ? 'pending' : 'done',
            'completed_at' => $isDone ? null : now(),
        ]);

        return back();
    }

    public function destroyTask(StudentPlannerTask $task)
    {
        $student = $this->getStudent();
        $this->authorizeStudentOwner($task, $student);
        $task->delete();

        return redirect()->route('student.planner')->with('success', 'Task removed.');
    }
}
