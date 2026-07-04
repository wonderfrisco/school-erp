<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\{SyncLmsGradebookJob, SendLmsNotificationsJob};
use App\Events\Lms\SubmissionGraded;
use App\Models\{LmsCourse, LmsModule, LmsLesson, LmsLessonAttachment, LmsLessonProgress, LmsEnrollment, LmsAssignment, LmsSubmission, LmsQuiz, LmsQuestion, LmsQuizAttempt, LmsQuizAnswer, LmsDiscussion, LmsDiscussionReply, LmsAnnouncement, LmsBookmark, LmsNote, LmsStreak, LmsResource, LmsTemplate, LmsNotification, LmsLiveClass, LmsLiveAttendance, SchoolClass, Subject, Student, Term, User};
use Illuminate\Http\{Request, JsonResponse};
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\View\View;

class LmsController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!auth()->user()->canAny(['manage_lms', 'view_lms'])) abort(403);
            return $next($request);
        });
    }

    // ── Ownership guard ───────────────────────────────────────────────
    private function guardCourse(LmsCourse $course): void
    {
        if (auth()->user()->can('manage_all_lms')) return;
        abort_unless(
            $course->teacher_id === auth()->id(),
            403,
            'You can only edit courses assigned to you.'
        );
    }

    // ── Dashboard ────────────────────────────────────────────────────
    public function index(): View
    {
        $schoolId = auth()->user()->school_id;
        $courses = LmsCourse::where('school_id', $schoolId)
            ->with(['teacher', 'class_', 'subject'])
            ->withCount(['modules', 'enrollments'])
            ->addSelect(['lessons_count' => LmsLesson::selectRaw('COUNT(*)')
                ->whereColumn('lms_lessons.module_id', DB::raw('(SELECT id FROM lms_modules WHERE lms_modules.course_id = lms_courses.id LIMIT 1)'))
            ])
            ->orderByDesc('updated_at')->get();

        // Pre-compute lessons count per course via single query
        $lessonCounts = DB::table('lms_lessons')
            ->join('lms_modules', 'lms_modules.id', '=', 'lms_lessons.module_id')
            ->join('lms_courses', 'lms_courses.id', '=', 'lms_modules.course_id')
            ->where('lms_courses.school_id', $schoolId)
            ->selectRaw('lms_courses.id as course_id, COUNT(lms_lessons.id) as cnt')
            ->groupBy('lms_courses.id')->pluck('cnt', 'course_id');

        $totalCourses = $courses->count();
        $published = $courses->where('status', 'published')->count();
        $totalEnrollments = $courses->sum('enrollments_count');
        $totalLessons = $lessonCounts->sum();

        return view('admin.lms.index', compact('courses', 'totalCourses', 'published', 'totalEnrollments', 'totalLessons', 'lessonCounts'));
    }

    // ── Courses ──────────────────────────────────────────────────────
    public function createCourse(): View
    {
        $this->authorize('create_courses');
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $teachers = User::where('is_active', true)->where('role', 'staff')->orderBy('name')->get(['id', 'name']);
        return view('admin.lms.create-course', compact('classes', 'subjects', 'teachers'));
    }

    public function storeCourse(Request $request)
    {
        $this->authorize('create_courses');
        $data = $request->validate([
            'title'        => 'required|string|max:200',
            'description'  => 'nullable|string',
            'class_id'     => 'nullable|exists:classes,id',
            'subject_id'   => 'nullable|exists:subjects,id',
            'teacher_id'   => 'required|exists:users,id',
            'cover_image'  => 'nullable|image|max:2048',
        ]);
        $data['school_id']       = auth()->user()->school_id;
        $data['term_id']         = Term::where('is_active', true)->value('id');
        $data['academic_year_id'] = \App\Models\AcademicYear::current()?->id;

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('lms/covers', 'public');
        }

        $course = LmsCourse::create($data);

        // Auto-enroll students from the class
        $enrolledCount = 0;
        if ($data['class_id']) {
            $students = Student::where('class_id', $data['class_id'])->where('is_active', true)->pluck('id');
            foreach ($students as $sid) {
                LmsEnrollment::firstOrCreate(['course_id' => $course->id, 'student_id' => $sid], ['enrolled_at' => now()]);
            }
            $enrolledCount = $students->count();
        }

        return redirect()->route('admin.lms.course', $course)->with('success', "Course created. {$enrolledCount} students enrolled.");
    }

    public function showCourse(LmsCourse $course): View
    {
        $course->load(['teacher', 'class_', 'subject', 'modules.lessons', 'assignments', 'quizzes']);
        $enrolledCount = $course->enrolledCount();
        $avgProgress = $course->avgProgress();
        return view('admin.lms.course', compact('course', 'enrolledCount', 'avgProgress'));
    }

    public function updateCourse(Request $request, LmsCourse $course)
    {
        $this->guardCourse($course);
        $data = $request->validate([
            'title'       => 'required|string|max:200',
            'description' => 'nullable|string',
            'status'      => 'required|in:draft,published,archived',
            'cover_image' => 'nullable|image|max:2048',
        ]);
        if ($data['status'] === 'published' && !$course->published_at) $data['published_at'] = now();
        if ($request->hasFile('cover_image')) {
            if ($course->cover_image) Storage::disk('public')->delete($course->cover_image);
            $data['cover_image'] = $request->file('cover_image')->store('lms/covers', 'public');
        }
        $course->update($data);
        return back()->with('success', 'Course updated.');
    }

    public function destroyCourse(LmsCourse $course)
    {
        $this->guardCourse($course);
        if ($course->cover_image) Storage::disk('public')->delete($course->cover_image);
        $course->delete();
        return redirect()->route('admin.lms.index')->with('success', 'Course deleted.');
    }

    // ── Modules ─────────────────────────────────────────────────────
    public function storeModule(Request $request, LmsCourse $course)
    {
        $data = $request->validate(['title' => 'required|string|max:200', 'description' => 'nullable|string']);
        $data['course_id'] = $course->id;
        $data['sort_order'] = $course->modules()->max('sort_order') + 1;
        $data['is_published'] = true;
        LmsModule::create($data);
        return back()->with('success', 'Module added.');
    }

    public function updateModule(Request $request, LmsModule $module)
    {
        $module->update($request->validate(['title' => 'required|string|max:200', 'description' => 'nullable|string', 'is_published' => 'nullable|boolean']));
        return back()->with('success', 'Module updated.');
    }

    public function destroyModule(LmsModule $module)
    {
        $module->delete();
        return back()->with('success', 'Module deleted.');
    }

    public function reorderLessons(Request $request, LmsModule $module)
    {
        foreach ($request->input('order', []) as $i => $id) {
            LmsLesson::where('id', $id)->where('module_id', $module->id)->update(['sort_order' => $i]);
        }
        return response()->json(['success' => true]);
    }

    public function reorderModules(Request $request, LmsCourse $course)
    {
        foreach ($request->input('order', []) as $i => $id) {
            LmsModule::where('id', $id)->where('course_id', $course->id)->update(['sort_order' => $i]);
        }
        return response()->json(['success' => true]);
    }

    // ── Lessons ──────────────────────────────────────────────────────
    public function createLesson(LmsModule $module): View
    {
        return view('admin.lms.create-lesson', compact('module'));
    }

    public function storeLesson(Request $request, LmsModule $module)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200', 'type' => 'required|in:text,video,pdf,audio,link,slides',
            'content' => 'nullable|string', 'video_url' => 'nullable|url', 'external_url' => 'nullable|url',
            'duration_minutes' => 'nullable|integer|min:1',
            'file' => 'nullable|file|max:51200',
        ]);
        $data['module_id'] = $module->id;
        $data['sort_order'] = $module->lessons()->max('sort_order') + 1;
        $data['is_published'] = true;

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('lms/lessons', 'public');
        }

        $lesson = LmsLesson::create($data);

        // Handle attachments
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                LmsLessonAttachment::create([
                    'lesson_id' => $lesson->id,
                    'file_path' => $file->store('lms/attachments', 'public'),
                    'file_name' => $file->getClientOriginalName(),
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                ]);
            }
        }

        return redirect()->route('admin.lms.course', $module->course_id)->with('success', 'Lesson created.');
    }

    public function showLesson(LmsLesson $lesson): View
    {
        $lesson->load(['module.course', 'attachments']);
        return view('admin.lms.lesson', compact('lesson'));
    }

    public function updateLesson(Request $request, LmsLesson $lesson)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200', 'content' => 'nullable|string',
            'video_url' => 'nullable|url', 'external_url' => 'nullable|url',
            'duration_minutes' => 'nullable|integer|min:1', 'is_published' => 'nullable|boolean',
        ]);
        $data['is_published'] = (bool) ($data['is_published'] ?? false);
        $lesson->update($data);
        return back()->with('success', 'Lesson updated.');
    }

    public function destroyLesson(LmsLesson $lesson)
    {
        $courseId = $lesson->module->course_id;
        $lesson->delete();
        return redirect()->route('admin.lms.course', $courseId)->with('success', 'Lesson deleted.');
    }

    // ── Enrollment ──────────────────────────────────────────────────
    public function enrollments(LmsCourse $course): View
    {
        $enrollments = $course->enrollments()->with('student')->orderBy('progress_percent', 'desc')->get();
        $unenrolled = Student::where('class_id', $course->class_id)->where('is_active', true)
            ->whereNotIn('id', $enrollments->pluck('student_id'))->get();
        return view('admin.lms.enrollments', compact('course', 'enrollments', 'unenrolled'));
    }

    public function enrollStudents(Request $request, LmsCourse $course)
    {
        $ids = $request->input('student_ids', []);
        $enrolled = 0;
        foreach ($ids as $sid) {
            LmsEnrollment::firstOrCreate(['course_id' => $course->id, 'student_id' => $sid], ['enrolled_at' => now()]);
            $enrolled++;
        }
        return back()->with('success', "{$enrolled} students enrolled.");
    }

    public function enrollAll(LmsCourse $course)
    {
        if (!$course->class_id) return back()->with('error', 'No class assigned to this course.');
        $students = Student::where('class_id', $course->class_id)->where('is_active', true)->pluck('id');
        $enrolled = 0;
        foreach ($students as $sid) {
            $created = LmsEnrollment::firstOrCreate(['course_id' => $course->id, 'student_id' => $sid], ['enrolled_at' => now()]);
            if ($created->wasRecentlyCreated) $enrolled++;
        }

        if ($enrolled > 0 && $course->teacher) {
            \App\Services\NotificationService::send($course->teacher, 'lms_enrollment', 'Students Enrolled',
                "{$enrolled} students enrolled in '{$course->title}'.",
                ['priority' => 'info', 'module' => 'lms', 'icon' => 'academic', 'action_url' => route('admin.lms.course', $course)]);
        }

        return back()->with('success', "{$enrolled} new students enrolled.");
    }

    // ── Course Cloning ──────────────────────────────────────────────
    public function cloneCourse(LmsCourse $course)
    {
        $new = $course->replicate(['published_at']);
        $new->title = $course->title . ' (Copy)';
        $new->status = 'draft';
        $new->save();

        foreach ($course->modules as $mod) {
            $newMod = $mod->replicate();
            $newMod->course_id = $new->id;
            $newMod->save();

            foreach ($mod->lessons as $lesson) {
                $newLesson = $lesson->replicate();
                $newLesson->module_id = $newMod->id;
                $newLesson->save();
            }
        }

        return redirect()->route('admin.lms.course', $new)->with('success', 'Course cloned as draft.');
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 2: Assignments
    // ══════════════════════════════════════════════════════════════════

    public function createAssignment(LmsCourse $course): View
    {
        $modules = $course->modules;
        return view('admin.lms.create-assignment', compact('course', 'modules'));
    }

    public function storeAssignment(Request $request, LmsCourse $course)
    {
        $data = $request->validate([
            'title'                => 'required|string|max:200',
            'instructions'         => 'nullable|string',
            'submission_type'      => 'required|in:text,file,url',
            'max_score'            => 'required|numeric|min:1',
            'due_date'             => 'nullable|date',
            'module_id'            => 'nullable|exists:lms_modules,id',
            'allow_late'           => 'nullable|boolean',
            'late_penalty_per_day' => 'nullable|numeric|min:0',
            'max_late_days'        => 'nullable|integer|min:1',
            'allow_resubmission'   => 'nullable|boolean',
        ]);
        $data['course_id'] = $course->id;
        $data['allow_late'] = (bool) ($data['allow_late'] ?? false);
        $data['allow_resubmission'] = (bool) ($data['allow_resubmission'] ?? false);
        $data['is_published'] = true;
        LmsAssignment::create($data);
        return redirect()->route('admin.lms.course', $course)->with('success', 'Assignment created.');
    }

    public function showAssignment(LmsAssignment $assignment): View
    {
        $assignment->load(['course', 'submissions.student']);
        $enrolledCount = $assignment->course->enrolledCount();
        return view('admin.lms.assignment', compact('assignment', 'enrolledCount'));
    }

    public function gradeSubmission(Request $request, LmsSubmission $submission)
    {
        $request->validate(['score' => 'required|numeric|min:0', 'feedback' => 'nullable|string']);
        $submission->update([
            'score' => $request->score, 'feedback' => $request->feedback,
            'status' => 'graded', 'graded_at' => now(), 'graded_by' => auth()->id(),
        ]);

        event(new SubmissionGraded($submission));

        return back()->with('success', 'Submission graded.');
    }

    public function returnSubmission(LmsSubmission $submission)
    {
        $submission->update(['status' => 'resubmit_requested']);
        return back()->with('success', 'Resubmission requested.');
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 2: Quizzes
    // ══════════════════════════════════════════════════════════════════

    public function createQuiz(LmsCourse $course): View
    {
        $modules = $course->modules;
        return view('admin.lms.create-quiz', compact('course', 'modules'));
    }

    public function storeQuiz(Request $request, LmsCourse $course)
    {
        $data = $request->validate([
            'title'              => 'required|string|max:200',
            'instructions'       => 'nullable|string',
            'time_limit_minutes' => 'nullable|integer|min:1',
            'attempts_allowed'   => 'nullable|integer|min:1',
            'module_id'          => 'nullable|exists:lms_modules,id',
            'shuffle_questions'  => 'nullable|boolean',
            'shuffle_answers'    => 'nullable|boolean',
            'show_answers_after' => 'nullable|boolean',
        ]);
        // Fall back to school setting when teacher leaves the field blank (G-17)
        $data['attempts_allowed'] = $request->filled('attempts_allowed')
            ? (int) $request->input('attempts_allowed')
            : (int) (current_school()?->getSetting('lms_default_quiz_attempts', 3) ?? 3);
        $data['course_id'] = $course->id;
        $data['shuffle_questions'] = (bool) ($data['shuffle_questions'] ?? false);
        $data['shuffle_answers'] = (bool) ($data['shuffle_answers'] ?? false);
        $data['show_answers_after'] = (bool) ($data['show_answers_after'] ?? true);
        $quiz = LmsQuiz::create($data);
        return redirect()->route('admin.lms.quiz', $quiz)->with('success', 'Quiz created. Now add questions.');
    }

    public function showQuiz(LmsQuiz $quiz): View
    {
        $quiz->load(['course', 'questions', 'attempts.student']);
        return view('admin.lms.quiz', compact('quiz'));
    }

    public function storeQuestion(Request $request, LmsQuiz $quiz)
    {
        $data = $request->validate([
            'type' => 'required|in:mcq_single,mcq_multi,true_false,short_answer,essay,fill_blank',
            'question_text' => 'required|string', 'points' => 'required|numeric|min:0.5',
            'difficulty' => 'required|in:easy,medium,hard', 'topic_tag' => 'nullable|string|max:100',
            'explanation' => 'nullable|string',
            'options' => 'nullable|array', 'correct_answer' => 'nullable',
        ]);
        $data['quiz_id'] = $quiz->id;
        $data['school_id'] = auth()->user()->school_id;
        $data['subject_id'] = $quiz->course?->subject_id;
        $data['sort_order'] = $quiz->questions()->max('sort_order') + 1;

        if (is_string($data['correct_answer'] ?? '')) {
            $data['correct_answer'] = $data['correct_answer'] ? [$data['correct_answer']] : null;
        }

        // Convert options_raw textarea to JSON array
        if ($request->filled('options_raw')) {
            $data['options'] = array_values(array_filter(array_map('trim', explode("\n", $request->input('options_raw')))));
        }

        LmsQuestion::create($data);
        return back()->with('success', 'Question added.');
    }

    public function destroyQuestion(LmsQuestion $question)
    {
        $question->delete();
        return back()->with('success', 'Question removed.');
    }

    public function importQuestions(Request $request, LmsQuiz $quiz)
    {
        $request->validate(['csv_file' => 'required|file|mimes:csv,txt|max:2048']);

        $path = $request->file('csv_file')->getRealPath();
        $handle = fopen($path, 'r');
        if (!$handle) return back()->with('error', 'Could not read file.');

        $header = fgetcsv($handle);
        if (!$header) { fclose($handle); return back()->with('error', 'Empty CSV file.'); }

        $header = array_map(fn($h) => strtolower(trim($h)), $header);
        $required = ['type', 'question_text', 'points'];
        foreach ($required as $col) {
            if (!in_array($col, $header)) {
                fclose($handle);
                return back()->with('error', "Missing required column: {$col}");
            }
        }

        $imported = 0;
        $errors = [];
        $sortOrder = $quiz->questions()->max('sort_order') ?? 0;
        $validTypes = array_keys(LmsQuestion::TYPES);

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < count($header)) continue;
            $data = array_combine($header, $row);
            $type = trim($data['type'] ?? '');
            $questionText = trim($data['question_text'] ?? '');
            $points = (float) ($data['points'] ?? 1);

            if (!$questionText) continue;
            if (!in_array($type, $validTypes)) {
                $errors[] = "Row " . ($imported + count($errors) + 2) . ": Invalid type '{$type}'";
                continue;
            }

            $options = null;
            if (!empty($data['options'])) {
                $options = array_values(array_filter(array_map('trim', explode('|', $data['options']))));
            }

            $correctAnswer = null;
            if (!empty($data['correct_answer'])) {
                $ca = trim($data['correct_answer']);
                $correctAnswer = str_contains($ca, '|') ? array_map('trim', explode('|', $ca)) : [$ca];
            }

            $sortOrder++;
            LmsQuestion::create([
                'quiz_id' => $quiz->id,
                'school_id' => auth()->user()->school_id,
                'subject_id' => $quiz->course?->subject_id,
                'type' => $type,
                'question_text' => $questionText,
                'points' => $points,
                'difficulty' => in_array($data['difficulty'] ?? '', ['easy', 'medium', 'hard']) ? $data['difficulty'] : 'medium',
                'topic_tag' => trim($data['topic_tag'] ?? '') ?: null,
                'explanation' => trim($data['explanation'] ?? '') ?: null,
                'options' => $options,
                'correct_answer' => $correctAnswer,
                'sort_order' => $sortOrder,
            ]);
            $imported++;
        }
        fclose($handle);

        $msg = "{$imported} question(s) imported successfully.";
        if ($errors) $msg .= ' ' . count($errors) . ' row(s) skipped.';
        return back()->with('success', $msg);
    }

    public function downloadQuestionTemplate()
    {
        $csv = "type,question_text,points,difficulty,options,correct_answer,explanation,topic_tag\n";
        $csv .= "mcq_single,\"What is 2+2?\",1,easy,\"3|4|5|6\",4,\"Basic addition\",Arithmetic\n";
        $csv .= "true_false,\"The earth is flat.\",1,easy,,False,\"The earth is an oblate spheroid\",Geography\n";
        $csv .= "mcq_multi,\"Select prime numbers\",2,medium,\"2|4|5|6|7\",\"2|5|7\",\"Primes are only divisible by 1 and themselves\",Number Theory\n";
        $csv .= "short_answer,\"Capital of Ghana?\",1,easy,,Accra,,Geography\n";
        $csv .= "fill_blank,\"Water boils at ___ degrees Celsius.\",1,easy,,100,,Science\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="quiz-questions-template.csv"',
        ]);
    }

    public function gradeQuizAnswer(Request $request, LmsQuizAnswer $answer)
    {
        $request->validate(['points_earned' => 'required|numeric|min:0', 'is_correct' => 'required|boolean']);
        $answer->update(['points_earned' => $request->points_earned, 'is_correct' => (bool) $request->is_correct]);

        // Recalculate attempt score
        $attempt = $answer->attempt;
        $totalScore = $attempt->answers()->sum('points_earned');
        $maxScore = $attempt->max_score;
        $attempt->update([
            'score' => $totalScore,
            'percentage' => $maxScore > 0 ? round($totalScore / $maxScore * 100, 1) : 0,
        ]);

        return back()->with('success', 'Answer graded.');
    }

    public function publishQuiz(LmsQuiz $quiz)
    {
        if ($quiz->questions()->count() === 0) return back()->with('error', 'Add at least one question before publishing.');
        $quiz->update(['is_published' => true, 'available_from' => now()]);
        return back()->with('success', 'Quiz published.');
    }

    public function quizResults(LmsQuiz $quiz): View
    {
        $quiz->load(['questions']);
        $attempts = LmsQuizAttempt::where('quiz_id', $quiz->id)
            ->with(['student'])
            ->whereNotNull('finished_at')
            ->orderByDesc('percentage')
            ->get();

        // Single query for all question stats instead of N queries
        $questionIds = $quiz->questions->pluck('id');
        $statsRaw = DB::table('lms_quiz_answers')
            ->whereIn('question_id', $questionIds)
            ->selectRaw('question_id, COUNT(*) as total, SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct')
            ->groupBy('question_id')->get()->keyBy('question_id');

        $questionStats = [];
        foreach ($quiz->questions as $q) {
            $s = $statsRaw[$q->id] ?? null;
            $total = $s?->total ?? 0;
            $correct = $s?->correct ?? 0;
            $questionStats[$q->id] = ['total' => $total, 'correct' => $correct, 'pct' => $total > 0 ? round($correct / $total * 100) : 0];
        }

        return view('admin.lms.quiz-results', compact('quiz', 'attempts', 'questionStats'));
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 2: Gradebook Sync
    // ══════════════════════════════════════════════════════════════════

    public function syncQuizToGradebook(LmsQuiz $quiz)
    {
        $course = $quiz->course;
        if (!$course->subject_id || !$course->class_id) {
            return back()->with('error', 'Course has no subject/class — cannot sync.');
        }

        $term = Term::where('is_active', true)->first();
        $year = \App\Models\AcademicYear::current();
        if (!$term || !$year) return back()->with('error', 'No active term or academic year.');

        $school = current_school();
        $caWeight = $school?->caWeight() ?? 0.3;

        $studentIds = LmsEnrollment::where('course_id', $course->id)
            ->pluck('student_id');

        $synced = 0;
        foreach ($studentIds as $studentId) {
            $pct = $quiz->scoreForGradebook($studentId);
            if ($pct <= 0) continue;

            DB::table('grades')->updateOrInsert(
                [
                    'student_id'       => $studentId,
                    'subject_id'       => $course->subject_id,
                    'term_id'          => $term->id,
                    'academic_year_id' => $year->id,
                ],
                [
                    'school_id'  => $course->school_id,
                    'class_id'   => $course->class_id,
                    'class_score' => round($pct * $caWeight),
                    'updated_at' => now(),
                ]
            );
            $synced++;
        }

        return back()->with('success', "{$synced} quiz grades synced to gradebook.");
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 3: Discussions
    // ══════════════════════════════════════════════════════════════════

    public function discussions(LmsCourse $course): View
    {
        $discussions = LmsDiscussion::where('course_id', $course->id)
            ->with(['author', 'replies'])
            ->orderByDesc('is_pinned')->orderByDesc('last_reply_at')->orderByDesc('created_at')
            ->paginate(20);
        return view('admin.lms.discussions', compact('course', 'discussions'));
    }

    public function storeDiscussion(Request $request, LmsCourse $course)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200', 'body' => 'required|string',
            'is_pinned' => 'nullable|boolean', 'is_announcement' => 'nullable|boolean',
        ]);
        $data['course_id'] = $course->id;
        $data['author_id'] = auth()->id();
        $data['is_pinned'] = (bool) ($data['is_pinned'] ?? false);
        $data['is_announcement'] = (bool) ($data['is_announcement'] ?? false);
        LmsDiscussion::create($data);
        return back()->with('success', 'Discussion posted.');
    }

    public function showDiscussion(LmsDiscussion $discussion): View
    {
        $discussion->load(['author', 'course']);
        $replies = LmsDiscussionReply::where('discussion_id', $discussion->id)
            ->whereNull('parent_id')
            ->with(['author', 'children.author'])
            ->orderByDesc('is_best_answer')->orderBy('created_at')
            ->get();
        return view('admin.lms.discussion', compact('discussion', 'replies'));
    }

    public function storeReply(Request $request, LmsDiscussion $discussion)
    {
        $data = $request->validate(['body' => 'required|string', 'parent_id' => 'nullable|exists:lms_discussion_replies,id']);
        $data['discussion_id'] = $discussion->id;
        $data['author_id'] = auth()->id();
        LmsDiscussionReply::create($data);
        $discussion->increment('replies_count');
        $discussion->update(['last_reply_at' => now()]);
        return back()->with('success', 'Reply posted.');
    }

    public function markBestAnswer(LmsDiscussionReply $reply)
    {
        LmsDiscussionReply::where('discussion_id', $reply->discussion_id)->update(['is_best_answer' => false]);
        $reply->update(['is_best_answer' => true]);
        return back()->with('success', 'Best answer marked.');
    }

    public function pinDiscussion(LmsDiscussion $discussion)
    {
        $discussion->update(['is_pinned' => !$discussion->is_pinned]);
        return back()->with('success', $discussion->is_pinned ? 'Pinned.' : 'Unpinned.');
    }

    public function lockDiscussion(LmsDiscussion $discussion)
    {
        $discussion->update(['is_locked' => !$discussion->is_locked]);
        return back()->with('success', $discussion->is_locked ? 'Locked.' : 'Unlocked.');
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 3: Announcements
    // ══════════════════════════════════════════════════════════════════

    public function storeAnnouncement(Request $request, LmsCourse $course)
    {
        $data = $request->validate(['title' => 'required|string|max:200', 'body' => 'required|string']);
        $data['course_id'] = $course->id;
        $data['author_id'] = auth()->id();
        LmsAnnouncement::create($data);
        return back()->with('success', 'Announcement posted.');
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 3: Progress Tracking
    // ══════════════════════════════════════════════════════════════════

    public function courseProgress(LmsCourse $course): View
    {
        $enrollments = LmsEnrollment::where('course_id', $course->id)->where('status', 'active')->with('student')->get();
        $studentIds = $enrollments->pluck('student_id');

        $lessonIds = LmsLesson::whereHas('module', fn($q) => $q->where('course_id', $course->id))->where('is_published', true)->pluck('id');
        $totalLessons = $lessonIds->count();

        // Bulk queries instead of per-student loops
        $completedCounts = DB::table('lms_lesson_progress')
            ->whereIn('student_id', $studentIds)->whereIn('lesson_id', $lessonIds)->where('status', 'completed')
            ->selectRaw('student_id, COUNT(*) as cnt')->groupBy('student_id')->pluck('cnt', 'student_id');

        $timeSpents = DB::table('lms_lesson_progress')
            ->whereIn('student_id', $studentIds)->whereIn('lesson_id', $lessonIds)
            ->selectRaw('student_id, SUM(time_spent_seconds) as total_time, MAX(updated_at) as last_active')
            ->groupBy('student_id')->get()->keyBy('student_id');

        $streaks = DB::table('lms_streaks')
            ->whereIn('student_id', $studentIds)
            ->selectRaw('student_id, MAX(current_streak) as streak, MAX(longest_streak) as longest')
            ->groupBy('student_id')->get()->keyBy('student_id');

        $studentProgress = [];
        foreach ($enrollments as $e) {
            $completed = $completedCounts[$e->student_id] ?? 0;
            $pct = $totalLessons > 0 ? round($completed / $totalLessons * 100) : 0;
            $ts = $timeSpents[$e->student_id] ?? null;
            $sk = $streaks[$e->student_id] ?? null;
            $lastActive = $ts?->last_active ? \Carbon\Carbon::parse($ts->last_active) : null;

            $studentProgress[] = [
                'student' => $e->student, 'completed' => $completed, 'total' => $totalLessons,
                'pct' => $pct, 'time_seconds' => (int) ($ts?->total_time ?? 0),
                'streak' => (int) ($sk?->streak ?? 0), 'longest_streak' => (int) ($sk?->longest ?? 0),
                'last_active' => $lastActive,
                'at_risk' => $lastActive && $lastActive->lt(now()->subDays(7)),
            ];
        }

        usort($studentProgress, fn($a, $b) => $b['pct'] <=> $a['pct']);
        $avgProgress = count($studentProgress) > 0 ? round(collect($studentProgress)->avg('pct')) : 0;
        $atRiskCount = collect($studentProgress)->where('at_risk', true)->count();

        return view('admin.lms.progress', compact('course', 'studentProgress', 'totalLessons', 'avgProgress', 'atRiskCount'));
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 4: Content Calendar
    // ══════════════════════════════════════════════════════════════════

    public function calendar(): View
    {
        $schoolId = auth()->user()->school_id;
        $assignments = LmsAssignment::whereHas('course', fn($q) => $q->where('school_id', $schoolId))
            ->whereNotNull('due_date')->with(['course'])->orderBy('due_date')->get()
            ->map(fn($a) => ['title' => $a->title, 'date' => $a->due_date->format('Y-m-d'), 'type' => 'assignment', 'course' => $a->course?->title, 'url' => route('admin.lms.assignments.show', $a)]);

        $quizzes = LmsQuiz::whereHas('course', fn($q) => $q->where('school_id', $schoolId))
            ->where('is_published', true)->whereNotNull('available_until')->with(['course'])->get()
            ->map(fn($q) => ['title' => $q->title, 'date' => $q->available_until->format('Y-m-d'), 'type' => 'quiz', 'course' => $q->course?->title, 'url' => route('admin.lms.quiz', $q)]);

        $events = $assignments->merge($quizzes)->sortBy('date')->values();

        return view('admin.lms.calendar', compact('events'));
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 4: Resource Library
    // ══════════════════════════════════════════════════════════════════

    public function resources(Request $request): View
    {
        $resources = LmsResource::with(['subject', 'uploader'])
            ->when($request->category, fn($q, $c) => $q->where('category', $c))
            ->when($request->subject_id, fn($q, $s) => $q->where('subject_id', $s))
            ->when($request->search, fn($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->orderByDesc('created_at')->paginate(20);
        $categories = LmsResource::distinct()->pluck('category')->filter()->sort();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $totalSize = LmsResource::sum('file_size');

        return view('admin.lms.resources', compact('resources', 'categories', 'subjects', 'totalSize'));
    }

    public function storeResource(Request $request)
    {
        $request->validate(['title' => 'required|string|max:200', 'category' => 'nullable|string|max:80', 'subject_id' => 'nullable|exists:subjects,id', 'file' => 'required|file|max:51200']);
        $file = $request->file('file');
        LmsResource::create([
            'school_id' => auth()->user()->school_id, 'title' => $request->title,
            'description' => $request->description, 'category' => $request->category,
            'subject_id' => $request->subject_id,
            'file_path' => $file->store('lms/resources', 'public'),
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(), 'mime_type' => $file->getMimeType(),
            'uploaded_by' => auth()->id(),
        ]);
        return back()->with('success', 'Resource uploaded.');
    }

    public function downloadResource(LmsResource $resource)
    {
        abort_unless(Storage::disk('public')->exists($resource->file_path), 404);
        $resource->increment('download_count');
        return Storage::disk('public')->download($resource->file_path, $resource->file_name);
    }

    public function destroyResource(LmsResource $resource)
    {
        \Illuminate\Support\Facades\Storage::disk('public')->delete($resource->file_path);
        $resource->delete();
        return back()->with('success', 'Resource deleted.');
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 4: Teacher Analytics
    // ══════════════════════════════════════════════════════════════════

    public function analytics(): View
    {
        $schoolId = auth()->user()->school_id;
        $cacheKey = "lms_analytics_{$schoolId}";

        $data = cache()->remember($cacheKey, 300, function () use ($schoolId) {
            $courses = LmsCourse::where('school_id', $schoolId)->with(['teacher'])->withCount(['enrollments', 'modules'])->get();
            $courseIds = $courses->pluck('id');

            $totalStudents = DB::table('lms_enrollments')->whereIn('course_id', $courseIds)->distinct()->count('student_id');
            $totalLessons = DB::table('lms_lessons')->join('lms_modules', 'lms_modules.id', '=', 'lms_lessons.module_id')->whereIn('lms_modules.course_id', $courseIds)->count();
            $avgCompletion = DB::table('lms_enrollments')->whereIn('course_id', $courseIds)->avg('progress_percent') ?? 0;

            $submissionStats = DB::table('lms_submissions')->join('lms_assignments', 'lms_assignments.id', '=', 'lms_submissions.assignment_id')
                ->whereIn('lms_assignments.course_id', $courseIds)->selectRaw("lms_submissions.status, COUNT(*) as cnt")
                ->groupBy('lms_submissions.status')->pluck('cnt', 'lms_submissions.status');

            $quizAvg = DB::table('lms_quiz_attempts')->join('lms_quizzes', 'lms_quizzes.id', '=', 'lms_quiz_attempts.quiz_id')
                ->whereIn('lms_quizzes.course_id', $courseIds)->whereNotNull('finished_at')->avg('percentage') ?? 0;

            $topCourses = $courses->sortByDesc('enrollments_count')->take(5);

            return compact('courses', 'totalStudents', 'totalLessons', 'avgCompletion', 'submissionStats', 'quizAvg', 'topCourses');
        });

        return view('admin.lms.analytics', $data);
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 4: Templates
    // ══════════════════════════════════════════════════════════════════

    public function templates(): View
    {
        $templates = LmsTemplate::with('creator')->orderByDesc('created_at')->get();
        return view('admin.lms.templates', compact('templates'));
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'type' => 'required|in:text,assignment,quiz', 'content' => 'nullable|string']);
        $data['school_id'] = auth()->user()->school_id;
        $data['created_by'] = auth()->id();
        LmsTemplate::create($data);
        return back()->with('success', 'Template saved.');
    }

    public function destroyTemplate(LmsTemplate $template)
    {
        $template->delete();
        return back()->with('success', 'Template deleted.');
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 4: Copy Course to Next Term
    // ══════════════════════════════════════════════════════════════════

    public function copyToNextTerm(LmsCourse $course)
    {
        $newTerm = Term::where('is_active', true)->first();
        $new = $course->replicate(['published_at']);
        $new->title = $course->title;
        $new->term_id = $newTerm?->id;
        $new->status = 'draft';
        $new->save();

        foreach ($course->modules as $mod) {
            $newMod = $mod->replicate();
            $newMod->course_id = $new->id;
            $newMod->save();
            foreach ($mod->lessons as $lesson) {
                $newLesson = $lesson->replicate();
                $newLesson->module_id = $newMod->id;
                $newLesson->save();
            }
        }

        // Auto-enroll current class students
        if ($new->class_id) {
            $students = Student::where('class_id', $new->class_id)->where('is_active', true)->pluck('id');
            foreach ($students as $sid) {
                LmsEnrollment::firstOrCreate(['course_id' => $new->id, 'student_id' => $sid], ['enrolled_at' => now()]);
            }
        }

        return redirect()->route('admin.lms.course', $new)->with('success', 'Course copied to current term as draft.');
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 5: Live Classes
    // ══════════════════════════════════════════════════════════════════

    public function liveClasses(LmsCourse $course): View
    {
        $classes = LmsLiveClass::where('course_id', $course->id)->withCount('attendance')->orderByDesc('scheduled_at')->get();
        return view('admin.lms.live-classes', compact('course', 'classes'));
    }

    public function storeLiveClass(Request $request, LmsCourse $course)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200', 'description' => 'nullable|string',
            'scheduled_at' => 'required|date', 'duration_minutes' => 'required|integer|min:10',
            'platform' => 'required|in:jitsi,zoom,google_meet,teams,custom',
            'meeting_url' => 'nullable|url',
        ]);
        $data['course_id'] = $course->id;
        $data['created_by'] = auth()->id();

        $liveClass = LmsLiveClass::create($data);

        if ($data['platform'] === 'jitsi' && !$data['meeting_url']) {
            $liveClass->update(['meeting_url' => $liveClass->generateJitsiUrl()]);
        }

        SendLmsNotificationsJob::dispatch(
            $course->id,
            'live_class',
            "Live Class: {$data['title']}",
            "Scheduled for " . \Carbon\Carbon::parse($data['scheduled_at'])->format('d M Y H:i'),
            route('admin.lms.live-classes', $course)
        );

        return back()->with('success', 'Live class scheduled. Students notified.');
    }

    public function updateLiveClass(Request $request, LmsLiveClass $liveClass)
    {
        $data = $request->validate([
            'status' => 'required|in:scheduled,live,ended,cancelled',
            'recording_url' => 'nullable|url',
        ]);
        $liveClass->update($data);
        return back()->with('success', 'Live class updated.');
    }

    public function destroyLiveClass(LmsLiveClass $liveClass)
    {
        $liveClass->delete();
        return back()->with('success', 'Live class deleted.');
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 5: LMS Settings
    // ══════════════════════════════════════════════════════════════════

    public function settings(): View
    {
        $school = current_school();
        $settings = [
            'lms_enabled' => $school?->getSetting('lms_enabled', 'true'),
            'lms_max_file_size_mb' => $school?->getSetting('lms_max_file_size_mb', '50'),
            'lms_allow_student_discussions' => $school?->getSetting('lms_allow_student_discussions', 'true'),
            'lms_auto_enroll_class' => $school?->getSetting('lms_auto_enroll_class', 'true'),
            'lms_default_quiz_attempts' => $school?->getSetting('lms_default_quiz_attempts', '1'),
            'lms_show_answers_after_quiz' => $school?->getSetting('lms_show_answers_after_quiz', 'true'),
            'lms_late_submission_penalty' => $school?->getSetting('lms_late_submission_penalty', '0'),
            'lms_jitsi_domain' => $school?->getSetting('lms_jitsi_domain', 'meet.jit.si'),
        ];
        return view('admin.lms.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        $this->authorize('manage_lms_settings');
        $school = current_school();
        $keys = ['lms_enabled', 'lms_max_file_size_mb', 'lms_allow_student_discussions', 'lms_auto_enroll_class', 'lms_default_quiz_attempts', 'lms_show_answers_after_quiz', 'lms_late_submission_penalty', 'lms_jitsi_domain'];
        foreach ($keys as $key) {
            $school->setSetting($key, $request->input($key, 'false'));
        }
        return back()->with('success', 'LMS settings saved.');
    }

    public function completionCertificate(LmsEnrollment $enrollment)
    {
        if ($enrollment->progress_percent < 100) {
            return back()->with('error', 'Course not yet completed.');
        }

        $enrollment->load(['course.teacher', 'course.subject', 'student']);
        $school = current_school();

        $data = [
            'enrollment' => $enrollment,
            'course' => $enrollment->course,
            'student' => $enrollment->student,
            'teacher' => $enrollment->course->teacher,
            'school' => $school,
            'completedAt' => $enrollment->completed_at ?? $enrollment->updated_at,
            'logoPath' => $school?->logo ? public_path('storage/' . $school->logo) : null,
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.lms.completion-certificate-pdf', $data)
            ->setPaper('a4', 'landscape');

        $filename = 'certificate-' . \Str::slug($enrollment->student->full_name) . '-' . \Str::slug($enrollment->course->title) . '.pdf';
        return $pdf->download($filename);
    }
}
