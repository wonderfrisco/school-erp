<?php

namespace App\Http\Controllers\Student;

use App\Events\Lms\CourseEnrollmentChanged;
use App\Models\LmsAnnouncement;
use App\Models\LmsAssignment;
use App\Models\LmsBookmark;
use App\Models\LmsCourse;
use App\Models\LmsDiscussion;
use App\Models\LmsDiscussionLike;
use App\Models\LmsDiscussionReply;
use App\Models\LmsEnrollment;
use App\Models\LmsLesson;
use App\Models\LmsLessonProgress;
use App\Models\LmsLiveAttendance;
use App\Models\LmsLiveClass;
use App\Models\LmsNote;
use App\Models\LmsNotification;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAnswer;
use App\Models\LmsQuizAttempt;
use App\Models\LmsStreak;
use App\Models\LmsSubmission;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LmsController extends BaseStudentPortalController
{
    // ── My Courses ──────────────────────────────────────────────────
    public function index(): View
    {
        $student = $this->getStudent();
        $enrollments = LmsEnrollment::where('student_id', $student->id)->where('status', 'active')
            ->with(['course.teacher', 'course.modules'])->get();

        $notifications = LmsNotification::where('student_id', $student->id)->where('is_read', false)->count();

        // Continue where you left off — find next incomplete lesson
        $continueLesson = null;
        foreach ($enrollments as $e) {
            if ($e->progress_percent >= 100) {
                continue;
            }
            $lessonIds = LmsLesson::whereHas('module', fn ($q) => $q->where('course_id', $e->course_id)->orderBy('sort_order'))
                ->where('is_published', true)->orderBy('sort_order')->pluck('id');
            $completedIds = LmsLessonProgress::where('student_id', $student->id)->whereIn('lesson_id', $lessonIds)->where('status', 'completed')->pluck('lesson_id');
            $nextId = $lessonIds->diff($completedIds)->first();
            if ($nextId) {
                $continueLesson = LmsLesson::with('module.course')->find($nextId);
                break;
            }
        }

        $streak = LmsStreak::where('student_id', $student->id)->orderByDesc('activity_date')->first();

        return view('student.lms.index', compact('student', 'enrollments', 'notifications', 'continueLesson', 'streak'));
    }

    // ── Course View ─────────────────────────────────────────────────
    public function course(LmsCourse $course): View
    {
        $student = $this->getStudent();
        $enrollment = LmsEnrollment::where('course_id', $course->id)->where('student_id', $student->id)->firstOrFail();
        $course->load(['modules' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order'), 'modules.lessons' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order')]);

        $progressMap = LmsLessonProgress::where('student_id', $student->id)
            ->whereIn('lesson_id', $course->modules->flatMap->lessons->pluck('id'))
            ->pluck('status', 'lesson_id');

        $assignments = LmsAssignment::where('course_id', $course->id)->where('is_published', true)->get();
        $quizzes = LmsQuiz::where('course_id', $course->id)->where('is_published', true)->get();
        $liveClasses = LmsLiveClass::where('course_id', $course->id)->where('scheduled_at', '>=', now()->subHours(2))->orderBy('scheduled_at')->get();
        $announcements = LmsAnnouncement::where('course_id', $course->id)->orderByDesc('created_at')->limit(5)->get();

        return view('student.lms.course', compact('student', 'course', 'enrollment', 'progressMap', 'assignments', 'quizzes', 'liveClasses', 'announcements'));
    }

    private function verifyEnrollment(int $studentId, int $courseId): void
    {
        if (! LmsEnrollment::where('student_id', $studentId)->where('course_id', $courseId)->where('status', 'active')->exists()) {
            abort(403, 'You are not enrolled in this course.');
        }
    }

    // G-08: Self-enroll in open courses ────────────────────────────────
    public function selfEnroll(LmsCourse $course)
    {
        if (! $course->allow_self_enroll || $course->status !== 'published') {
            return back()->with('error', 'This course is not open for self-enrollment.');
        }
        $student = $this->getStudent();
        if (LmsEnrollment::where('course_id', $course->id)->where('student_id', $student->id)->exists()) {
            return redirect()->route('student.lms.course', $course)->with('info', 'Already enrolled.');
        }
        $enrollment = LmsEnrollment::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
        event(new CourseEnrollmentChanged($course, $enrollment, 'enrolled'));

        return redirect()->route('student.lms.course', $course)->with('success', 'You are now enrolled!');
    }

    // ── Lesson View ─────────────────────────────────────────────────
    public function lesson(LmsLesson $lesson): View
    {
        $student = $this->getStudent();
        // G-09: free preview lessons are accessible without enrollment
        if (! $lesson->is_free_preview) {
            $this->verifyEnrollment($student->id, $lesson->module->course_id);
        }
        $lesson->load(['module.course', 'attachments']);

        $progress = LmsLessonProgress::firstOrCreate(
            ['student_id' => $student->id, 'lesson_id' => $lesson->id],
            ['status' => 'in_progress', 'started_at' => now()]
        );

        LmsStreak::recordActivity($student->id);

        $bookmark = LmsBookmark::where('student_id', $student->id)->where('lesson_id', $lesson->id)->exists();
        $note = LmsNote::where('student_id', $student->id)->where('lesson_id', $lesson->id)->first();

        return view('student.lms.lesson', compact('student', 'lesson', 'progress', 'bookmark', 'note'));
    }

    public function completeLesson(LmsLesson $lesson)
    {
        $student = $this->getStudent();
        LmsLessonProgress::updateOrCreate(
            ['student_id' => $student->id, 'lesson_id' => $lesson->id],
            ['status' => 'completed', 'completed_at' => now()]
        );

        $this->updateCourseProgress($student->id, $lesson->module->course_id);

        return back()->with('success', 'Lesson marked as complete!');
    }

    private function updateCourseProgress(int $studentId, int $courseId): void
    {
        $totalLessons = LmsLesson::whereHas('module', fn ($q) => $q->where('course_id', $courseId))->where('is_published', true)->count();
        $completed = LmsLessonProgress::where('student_id', $studentId)
            ->whereIn('lesson_id', LmsLesson::whereHas('module', fn ($q) => $q->where('course_id', $courseId))->pluck('id'))
            ->where('status', 'completed')->count();
        $pct = $totalLessons > 0 ? round($completed / $totalLessons * 100) : 0;

        $update = ['progress_percent' => $pct];
        if ($pct >= 100) {
            $update['completed_at'] = now();
        }

        LmsEnrollment::where('course_id', $courseId)->where('student_id', $studentId)->update($update);
    }

    // ── Assignment Detail ──────────────────────────────────────────
    public function assignment(LmsAssignment $assignment): View
    {
        $student = $this->getStudent();
        $this->verifyEnrollment($student->id, $assignment->course_id);
        $assignment->load(['course.teacher', 'module']);

        $submission = LmsSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)->first();

        $allSubmissions = LmsSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)->orderByDesc('submitted_at')->get();

        $classStats = null;
        $gradedSubs = LmsSubmission::where('assignment_id', $assignment->id)->where('status', 'graded');
        if ($gradedSubs->count() > 0) {
            $classStats = [
                'avg' => round($gradedSubs->avg('score'), 1),
                'max' => $gradedSubs->max('score'),
                'min' => $gradedSubs->min('score'),
                'total' => $gradedSubs->count(),
            ];
        }

        $canSubmit = ! $submission || ($assignment->allow_resubmission && $submission->status === 'resubmit_requested');
        $canLateSubmit = $canSubmit && $assignment->allow_late && $assignment->isOverdue();

        return view('student.lms.assignment', compact('student', 'assignment', 'submission', 'allSubmissions', 'classStats', 'canSubmit', 'canLateSubmit'));
    }

    // ── Assignment Submission ───────────────────────────────────────
    public function submitAssignment(Request $request, LmsAssignment $assignment)
    {
        $student = $this->getStudent();
        $this->verifyEnrollment($student->id, $assignment->course_id);
        $existing = LmsSubmission::where('assignment_id', $assignment->id)->where('student_id', $student->id)->first();
        if ($existing && ! $assignment->allow_resubmission && $existing->status !== 'resubmit_requested') {
            return back()->with('error', 'Already submitted.');
        }

        $data = ['assignment_id' => $assignment->id, 'student_id' => $student->id, 'submitted_at' => now(), 'status' => 'submitted'];
        $isLate = $assignment->due_date && now()->gt($assignment->due_date);
        $data['is_late'] = $isLate;

        // G-07: enforce max_late_days — hard cutoff, not just penalty
        if ($isLate && $assignment->max_late_days) {
            $daysLate = (int) now()->diffInDays($assignment->due_date, true);
            if ($daysLate > $assignment->max_late_days) {
                return back()->with('error', "The submission window has closed. This assignment allows a maximum of {$assignment->max_late_days} late day(s).");
            }
        }

        if ($assignment->submission_type === 'text') {
            $request->validate(['content' => 'required|string|max:50000']);
            $data['content'] = $request->input('content');
        }
        if ($assignment->submission_type === 'url') {
            $request->validate(['url' => 'required|url|max:500']);
            $data['url'] = $request->input('url');
        }
        if ($assignment->submission_type === 'file') {
            $maxMb = (int) (current_school()?->getSetting('lms_max_file_size_mb', 50) ?? 50);
            $request->validate(['file' => "required|file|max:{$maxMb}000|mimes:pdf,doc,docx,txt,jpg,jpeg,png,pptx,xlsx,zip"]);
            $data['file_path'] = $request->file('file')->store('lms/submissions', 'public');
        }

        if ($existing) {
            $existing->update($data);
        } else {
            LmsSubmission::create($data);
        }
        LmsStreak::recordActivity($student->id);

        return back()->with('success', 'Assignment submitted!');
    }

    // ── Quiz Taking ─────────────────────────────────────────────────
    public function startQuiz(LmsQuiz $quiz)
    {
        $student = $this->getStudent();
        $this->verifyEnrollment($student->id, $quiz->course_id);
        if (! $quiz->canAttempt($student->id)) {
            return back()->with('error', 'No attempts remaining.');
        }

        $attempt = LmsQuizAttempt::create([
            'quiz_id' => $quiz->id, 'student_id' => $student->id,
            'attempt_number' => $quiz->studentAttempts($student->id) + 1,
            'started_at' => now(), 'max_score' => $quiz->questions()->sum('points'),
        ]);

        return redirect()->route('student.lms.quiz-take', $attempt);
    }

    public function takeQuiz(LmsQuizAttempt $attempt)
    {
        $student = $this->getStudent();
        if ($attempt->student_id !== $student->id) {
            abort(403);
        }
        if ($attempt->finished_at) {
            return redirect()->route('student.lms.quiz-result', $attempt);
        }
        if ($attempt->isTimedOut()) {
            $this->autoSubmitQuiz($attempt);

            return redirect()->route('student.lms.quiz-result', $attempt)->with('info', 'Time expired. Quiz auto-submitted.');
        }

        $quiz = $attempt->quiz->load('questions');
        // Strip correct answers before sending to view
        $questions = $quiz->shuffle_questions ? $quiz->questions->shuffle() : $quiz->questions;
        $questions = $questions->map(function ($q) {
            $q = clone $q;
            $q->correct_answer = null;
            $q->explanation = null;

            return $q;
        });

        return view('student.lms.quiz-take', compact('student', 'attempt', 'quiz', 'questions'));
    }

    private function autoSubmitQuiz(LmsQuizAttempt $attempt): void
    {
        if ($attempt->finished_at) {
            return;
        }
        $attempt->update([
            'score' => 0, 'percentage' => 0, 'finished_at' => now(),
            'is_auto_submitted' => true,
            'time_taken_seconds' => $attempt->started_at->diffInSeconds(now()),
        ]);
    }

    public function submitQuiz(Request $request, LmsQuizAttempt $attempt)
    {
        $student = $this->getStudent();
        if ($attempt->student_id !== $student->id) {
            abort(403);
        }
        if ($attempt->finished_at) {
            return back()->with('error', 'Already submitted.');
        }

        $totalScore = 0;
        $maxScore = 0;

        foreach ($attempt->quiz->questions as $q) {
            $answer = $request->input("q_{$q->id}");
            $isCorrect = $q->isAutoGradable() ? $q->checkAnswer($answer) : null;
            $pointsEarned = $isCorrect ? $q->points : 0;

            LmsQuizAnswer::create([
                'attempt_id' => $attempt->id, 'question_id' => $q->id,
                'answer' => is_array($answer) ? $answer : [$answer],
                'is_correct' => $isCorrect, 'points_earned' => $pointsEarned,
            ]);

            $totalScore += $pointsEarned;
            $maxScore += $q->points;
        }

        $attempt->update([
            'score' => $totalScore, 'max_score' => $maxScore,
            'percentage' => $maxScore > 0 ? round($totalScore / $maxScore * 100, 1) : 0,
            'finished_at' => now(),
            'time_taken_seconds' => $attempt->started_at->diffInSeconds(now()),
        ]);

        LmsStreak::recordActivity($student->id);

        return redirect()->route('student.lms.quiz-result', $attempt)->with('success', 'Quiz submitted!');
    }

    public function quizResult(LmsQuizAttempt $attempt): View
    {
        $student = $this->getStudent();
        if ($attempt->student_id !== $student->id) {
            abort(403);
        }
        $attempt->load(['quiz.questions', 'answers']);

        return view('student.lms.quiz-result', compact('student', 'attempt'));
    }

    // ── Bookmarks & Notes ───────────────────────────────────────────
    public function toggleBookmark(LmsLesson $lesson)
    {
        $student = $this->getStudent();
        $existing = LmsBookmark::where('student_id', $student->id)->where('lesson_id', $lesson->id)->first();
        if ($existing) {
            $existing->delete();

            return back()->with('success', 'Bookmark removed.');
        }
        LmsBookmark::create(['student_id' => $student->id, 'lesson_id' => $lesson->id]);

        return back()->with('success', 'Lesson bookmarked!');
    }

    public function saveNote(Request $request, LmsLesson $lesson)
    {
        $student = $this->getStudent();
        LmsNote::updateOrCreate(
            ['student_id' => $student->id, 'lesson_id' => $lesson->id],
            ['content' => $request->input('content', '')]
        );

        return back()->with('success', 'Note saved.');
    }

    // ── Time Tracking Heartbeat ────────────────────────────────────
    public function heartbeat(Request $request, LmsLesson $lesson)
    {
        $student = $this->getStudent();
        $seconds = min((int) $request->input('seconds', 30), 60);
        $progress = LmsLessonProgress::where('student_id', $student->id)
            ->where('lesson_id', $lesson->id)->first();
        if (! $progress) {
            return response()->json(['ok' => true]);
        }

        $progress->increment('time_spent_seconds', $seconds);

        // G-05: persist highest video watch % seen so far
        $videoPct = $request->has('video_percent') ? (int) $request->input('video_percent') : null;
        if ($videoPct !== null && $videoPct > $progress->video_watch_percent) {
            $progress->update(['video_watch_percent' => min($videoPct, 100)]);
        }

        return response()->json(['ok' => true]);
    }

    // ── Live Class Join / Leave ────────────────────────────────────
    public function joinLiveClass(LmsLiveClass $liveClass)
    {
        $student = $this->getStudent();
        $this->verifyEnrollment($student->id, $liveClass->course_id);

        LmsLiveAttendance::updateOrCreate(
            ['live_class_id' => $liveClass->id, 'student_id' => $student->id],
            ['joined_at' => now()]
        );

        if ($liveClass->meeting_url) {
            return redirect()->away($liveClass->meeting_url);
        }

        return back()->with('error', 'No meeting URL available.');
    }

    // G-06: record left_at timestamp
    public function leaveLiveClass(LmsLiveClass $liveClass)
    {
        $student = $this->getStudent();
        LmsLiveAttendance::where('live_class_id', $liveClass->id)
            ->where('student_id', $student->id)
            ->whereNull('left_at')
            ->update(['left_at' => now()]);

        return response()->json(['ok' => true]);
    }

    // ── Discussions ─────────────────────────────────────────────────
    public function discussions(LmsCourse $course): View
    {
        $student = $this->getStudent();
        $this->verifyEnrollment($student->id, $course->id);
        $discussions = LmsDiscussion::where('course_id', $course->id)
            ->orderByDesc('is_pinned')->orderByDesc('last_reply_at')->orderByDesc('created_at')->get();
        $allowNewTopics = current_school()?->getSetting('lms_allow_student_discussions', 'true') !== 'false';

        return view('student.lms.discussions', compact('student', 'course', 'discussions', 'allowNewTopics'));
    }

    // G-19: students can start new discussion topics when the school setting permits
    public function storeDiscussion(Request $request, LmsCourse $course)
    {
        $student = $this->getStudent();
        $this->verifyEnrollment($student->id, $course->id);

        if (current_school()?->getSetting('lms_allow_student_discussions', 'true') === 'false') {
            abort(403, 'Student-created discussions are disabled.');
        }

        $request->validate([
            'title' => 'required|string|max:200',
            'body' => 'required|string|max:10000',
        ]);

        LmsDiscussion::create([
            'course_id' => $course->id,
            'author_id' => auth('student_portal')->id(),
            'title' => $request->title,
            'body' => $request->body,
        ]);

        return back()->with('success', 'Discussion topic created.');
    }

    public function discussionDetail(LmsDiscussion $discussion): View
    {
        $student = $this->getStudent();
        $this->verifyEnrollment($student->id, $discussion->course_id);
        $discussion->load(['author', 'course']);
        $replies = LmsDiscussionReply::where('discussion_id', $discussion->id)
            ->whereNull('parent_id')->with(['author', 'children.author'])
            ->orderByDesc('is_best_answer')->orderBy('created_at')->get();
        $userId = auth('student_portal')->id();
        $likedIds = LmsDiscussionLike::where('user_id', $userId)
            ->whereIn('reply_id', $replies->flatMap(fn ($r) => $r->children->push($r))->pluck('id'))
            ->pluck('reply_id')->all();

        return view('student.lms.discussion', compact('student', 'discussion', 'replies', 'likedIds'));
    }

    public function storeReply(Request $request, LmsDiscussion $discussion)
    {
        $student = $this->getStudent();
        $this->verifyEnrollment($student->id, $discussion->course_id);
        if ($discussion->is_locked) {
            return back()->with('error', 'Discussion is locked.');
        }
        $request->validate(['body' => 'required|string|max:5000']);
        LmsDiscussionReply::create([
            'discussion_id' => $discussion->id,
            'author_id' => auth('student_portal')->id(),
            'body' => $request->body,
            'parent_id' => $request->parent_id,
        ]);
        $discussion->increment('replies_count');
        $discussion->update(['last_reply_at' => now()]);

        return back()->with('success', 'Reply posted.');
    }

    // G-04: toggle like on a reply
    public function toggleReplyLike(LmsDiscussionReply $reply)
    {
        $userId = auth('student_portal')->id();
        $existing = LmsDiscussionLike::where('reply_id', $reply->id)->where('user_id', $userId)->first();
        if ($existing) {
            $existing->delete();
            $reply->decrement('likes_count');

            return response()->json(['liked' => false, 'count' => max(0, $reply->likes_count)]);
        }
        LmsDiscussionLike::create(['reply_id' => $reply->id, 'user_id' => $userId]);
        $reply->increment('likes_count');

        return response()->json(['liked' => true, 'count' => $reply->likes_count]);
    }

    // ── Bookmarks List ────────────────────────────────────────────
    public function bookmarks(): View
    {
        $student = $this->getStudent();
        $bookmarks = LmsBookmark::where('student_id', $student->id)
            ->with(['lesson.module.course'])->orderByDesc('created_at')->get();

        return view('student.lms.bookmarks', compact('student', 'bookmarks'));
    }

    // ── Notifications ───────────────────────────────────────────────
    public function notifications(): View
    {
        $student = $this->getStudent();
        $notifications = LmsNotification::where('student_id', $student->id)->orderByDesc('created_at')->paginate(20);
        LmsNotification::where('student_id', $student->id)->where('is_read', false)->update(['is_read' => true]);

        return view('student.lms.notifications', compact('student', 'notifications'));
    }

    // ── Completion Certificate ──────────────────────────────────────
    public function certificate(LmsCourse $course)
    {
        $student = $this->getStudent();
        $enrollment = LmsEnrollment::where('course_id', $course->id)
            ->where('student_id', $student->id)->where('status', 'active')->firstOrFail();

        if ($enrollment->progress_percent < 100) {
            return back()->with('error', 'You must complete all lessons before downloading the certificate.');
        }

        $enrollment->load(['course.teacher', 'course.subject']);
        $school = current_school();

        $data = [
            'enrollment' => $enrollment,
            'course' => $enrollment->course,
            'student' => $student,
            'teacher' => $enrollment->course->teacher,
            'school' => $school,
            'completedAt' => $enrollment->completed_at ?? $enrollment->updated_at,
            'logoPath' => $school?->logo ? public_path('storage/'.$school->logo) : null,
        ];

        $pdf = Pdf::loadView('admin.lms.completion-certificate-pdf', $data)
            ->setPaper('a4', 'landscape');

        $filename = 'certificate-'.\Str::slug($student->full_name).'-'.\Str::slug($course->title).'.pdf';

        return $pdf->download($filename);
    }
}
