<?php
namespace App\Services;

use App\Events\{GradesLocked, GradesUnlocked};
use App\Models\{Grade, Student};

class GradingService
{
    // GES WASSCE grade scale (Ghana) — system default; overridden per-school via school_settings
    public static array $gradeScale = [
        ['min'=>80,'max'=>100,'grade'=>'A1','remark'=>'Excellent'],
        ['min'=>70,'max'=>79, 'grade'=>'B2','remark'=>'Very Good'],
        ['min'=>65,'max'=>69, 'grade'=>'B3','remark'=>'Good'],
        ['min'=>60,'max'=>64, 'grade'=>'C4','remark'=>'Credit'],
        ['min'=>55,'max'=>59, 'grade'=>'C5','remark'=>'Credit'],
        ['min'=>50,'max'=>54, 'grade'=>'C6','remark'=>'Credit'],
        ['min'=>45,'max'=>49, 'grade'=>'D7','remark'=>'Pass'],
        ['min'=>40,'max'=>44, 'grade'=>'E8','remark'=>'Pass'],
        ['min'=>0, 'max'=>39, 'grade'=>'F9','remark'=>'Fail'],
    ];

    /**
     * Returns grade scale, preferring school settings then config, then static default.
     */
    public static function getGradeScale(): array
    {
        $school = current_school();
        if ($school) {
            $scale = $school->gradeScale();
            if (!empty($scale)) {
                return array_map(fn($s) => [
                    'min'    => (int)$s['min'],
                    'max'    => (int)$s['max'],
                    'grade'  => $s['grade'],
                    'remark' => $s['label'] ?? $s['remark'] ?? '',
                ], $scale);
            }
        }
        $configScale = config('school-erp.grading.grade_scale');
        if (!empty($configScale)) {
            return array_map(fn($s) => [
                'min'    => (int)$s['min'],
                'max'    => (int)$s['max'],
                'grade'  => $s['grade'],
                'remark' => $s['label'] ?? $s['remark'] ?? '',
            ], $configScale);
        }
        return self::$gradeScale;
    }

    // ── SAVE GRADE ────────────────────────────────────────────────────────
    public function saveGrade(array $data): Grade
    {
        // Use school-configured weights — falls back to config defaults (30/70)
        $school   = current_school();
        $caMax    = $school?->caWeight()   ?? config('school-erp.grading.ca_weight',   30);
        $examMax  = $school?->examWeight() ?? config('school-erp.grading.exam_weight', 70);

        $classScore = min($caMax,   max(0, (float)($data['class_score'] ?? 0)));
        $examScore  = min($examMax, max(0, (float)($data['exam_score']  ?? 0)));
        $total      = $classScore + $examScore;
        $gradeInfo  = $this->computeGrade($total);

        $grade = Grade::updateOrCreate(
            [
                'student_id'       => $data['student_id'],
                'subject_id'       => $data['subject_id'],
                'term_id'          => $data['term_id'],
                'academic_year_id' => $data['academic_year_id'],
            ],
            [
                'school_id'      => auth()->user()->school_id,
                'class_id'       => $data['class_id'],
                'class_score'    => $classScore,
                'exam_score'     => $examScore,
                'grade'          => $gradeInfo['grade'],
                'remark'         => $data['subject_remark'] ?? $gradeInfo['remark'],
                'subject_remark' => $data['subject_remark'] ?? null,
                'entered_by'     => auth()->id(),
                'is_locked'      => false,
            ]
        );

        // Recalculate subject analytics after each save
        $this->recalculateSubjectAnalytics(
            $data['class_id'], $data['subject_id'],
            $data['term_id'], $data['academic_year_id']
        );

        return $grade;
    }

    // ── SUBJECT ANALYTICS ─────────────────────────────────────────────────
    public function recalculateSubjectAnalytics(int $classId, int $subjectId, int $termId, int $yearId): void
    {
        $grades = Grade::where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->where('term_id', $termId)
            ->where('academic_year_id', $yearId)
            ->orderByDesc('total_score')
            ->get();

        if ($grades->isEmpty()) return;

        $avg     = round($grades->avg('total_score'), 2);
        $highest = $grades->max('total_score');
        $lowest  = $grades->min('total_score');

        foreach ($grades as $position => $grade) {
            $grade->update([
                'class_position' => $position + 1,
                'class_average'  => $avg,
                'highest_score'  => $highest,
                'lowest_score'   => $lowest,
            ]);
        }
    }

    // ── TERM POSITIONS (overall) ───────────────────────────────────────────
    public function recalculatePositions(int $classId, int $termId, int $yearId): void
    {
        $totals = Grade::where('class_id', $classId)
            ->where('term_id', $termId)
            ->where('academic_year_id', $yearId)
            ->selectRaw('student_id, SUM(total_score) as aggregate, COUNT(*) as subjects')
            ->groupBy('student_id')
            ->orderByDesc('aggregate')
            ->get();

        foreach ($totals as $position => $row) {
            Grade::where('student_id', $row->student_id)
                ->where('class_id', $classId)
                ->where('term_id', $termId)
                ->where('academic_year_id', $yearId)
                ->update(['position' => $position + 1]);
        }
    }

    // ── LOCK / UNLOCK ─────────────────────────────────────────────────────
    /**
     * Lock grades. Pass $subjectIds to restrict to specific subjects; null = all subjects.
     */
    public function lockGrades(int $classId, int $termId, int $yearId, ?array $subjectIds = null): int
    {
        // Recalculate positions and analytics before locking
        $this->recalculatePositions($classId, $termId, $yearId);

        $targetSubjects = $subjectIds
            ?? Grade::where('class_id', $classId)->where('term_id', $termId)
                ->where('academic_year_id', $yearId)->distinct()->pluck('subject_id')->all();

        foreach ($targetSubjects as $sid) {
            $this->recalculateSubjectAnalytics($classId, (int)$sid, $termId, $yearId);
        }

        $query = Grade::where('class_id', $classId)
            ->where('term_id', $termId)
            ->where('academic_year_id', $yearId)
            ->where('is_locked', false);

        if ($subjectIds !== null) {
            $query->whereIn('subject_id', $subjectIds);
        }

        $count = $query->update([
            'is_locked'  => true,
            'locked_by'  => auth()->id(),
            'locked_at'  => now(),
        ]);

        event(new GradesLocked($classId, $termId, $yearId));
        return $count;
    }

    /**
     * Unlock grades. Pass $subjectIds to restrict to specific subjects; null = all subjects.
     */
    public function unlockGrades(int $classId, int $termId, int $yearId, string $justification, ?array $subjectIds = null): int
    {
        $query = Grade::where('class_id', $classId)
            ->where('term_id', $termId)
            ->where('academic_year_id', $yearId)
            ->where('is_locked', true);

        if ($subjectIds !== null) {
            $query->whereIn('subject_id', $subjectIds);
        }

        $count = $query->update([
            'is_locked'            => false,
            'unlock_justification' => $justification,
            'unlocked_by'          => auth()->id(),
            'unlocked_at'          => now(),
        ]);

        event(new GradesUnlocked($classId, $termId, $yearId, $justification));
        return $count;
    }

    // ── IMPORT ────────────────────────────────────────────────────────────
    public function importGrades(array $rows, int $classId, int $subjectId, int $termId, int $yearId): array
    {
        $saved = 0; $errors = [];

        foreach ($rows as $i => $row) {
            try {
                // Template: A=S/N, B=index_number, C=student_name, D=class_score, E=exam_score, F=remark(formula)
                if (empty($row[1])) continue;
                $student = Student::where('index_number', trim($row[1]))->first();
                if (!$student) { $errors[] = "Row ".($i+6).": Index '{$row[1]}' not found"; continue; }

                $this->saveGrade([
                    'student_id'       => $student->id,
                    'subject_id'       => $subjectId,
                    'class_id'         => $classId,
                    'term_id'          => $termId,
                    'academic_year_id' => $yearId,
                    'class_score'      => $row[3] ?? 0,  // col D
                    'exam_score'       => $row[4] ?? 0,  // col E
                ]);
                $saved++;
            } catch (\Throwable $e) {
                $errors[] = "Row ".($i+6).": ".$e->getMessage();
            }
        }

        return ['saved' => $saved, 'errors' => $errors];
    }

    // ── GRADE SUMMARY FOR CLASS/TERM ──────────────────────────────────────
    public function getClassSummary(int $classId, int $termId, int $yearId): array
    {
        // Use school-configured pass mark — falls back to config default (50)
        $passMark = current_school()?->passMark() ?? config('school-erp.grading.pass_mark', 50);

        $grades = Grade::where('class_id', $classId)
            ->where('term_id', $termId)
            ->where('academic_year_id', $yearId)
            ->with(['student', 'subject'])
            ->get();

        if ($grades->isEmpty()) return [];

        // Per-student aggregates
        $studentTotals = $grades->groupBy('student_id')->map(function ($g) use ($passMark) {
            return [
                'student'    => $g->first()->student,
                'total'      => round($g->sum('total_score'), 2),
                'average'    => round($g->avg('total_score'), 2),
                'subjects'   => $g->count(),
                'passed'     => $g->where('total_score', '>=', $passMark)->count(),
                'failed'     => $g->where('total_score', '<',  $passMark)->count(),
                'grades'     => $g->sortBy('subject.name'),
                'position'   => $g->first()->position,
            ];
        })->sortByDesc('total')->values();

        // Class-wide stats
        $allScores = $grades->pluck('total_score');

        return [
            'students'      => $studentTotals,
            'class_average' => round($allScores->avg(), 2),
            'highest'       => $allScores->max(),
            'lowest'        => $allScores->min(),
            'pass_rate'     => $grades->count() > 0
                ? round($grades->where('total_score', '>=', $passMark)->count() / $grades->count() * 100, 1)
                : 0,
            'grade_dist'    => $grades->groupBy('grade')->map->count()->sortKeysDesc(),
        ];
    }

    // ── STUDENT TRANSCRIPT ────────────────────────────────────────────────
    public function getStudentTranscript(int $studentId, ?int $yearId = null): array
    {
        $query = Grade::where('student_id', $studentId)
            ->with(['subject', 'term.academicYear'])
            ->orderBy('academic_year_id')
            ->orderBy('term_id');

        if ($yearId) $query->where('academic_year_id', $yearId);

        $grades = $query->get();

        return $grades->groupBy('academic_year_id')->map(function ($yearGrades, $yearId) {
            return [
                'year'   => $yearGrades->first()->term?->academicYear?->name ?? $yearId,
                'terms'  => $yearGrades->groupBy('term_id')->map(function ($termGrades) {
                    return [
                        'term'    => $termGrades->first()->term?->name,
                        'grades'  => $termGrades->sortBy('subject.name'),
                        'average' => round($termGrades->avg('total_score'), 2),
                        'total'   => round($termGrades->sum('total_score'), 2),
                        'position'=> $termGrades->first()->position,
                    ];
                }),
            ];
        })->values()->toArray();
    }

    // ── HELPERS ───────────────────────────────────────────────────────────
    public function computeGrade(float $total): array
    {
        foreach (self::getGradeScale() as $scale) {
            if ($total >= $scale['min'] && $total <= $scale['max']) return $scale;
        }
        return ['grade' => 'F9', 'remark' => 'Fail'];
    }

    public function getGradeColor(string $grade): string
    {
        return match(true) {
            in_array($grade, ['A1']) => 'text-emerald-700 bg-emerald-100',
            in_array($grade, ['B2','B3']) => 'text-blue-700 bg-blue-100',
            in_array($grade, ['C4','C5','C6']) => 'text-amber-700 bg-amber-100',
            in_array($grade, ['D7','E8']) => 'text-orange-700 bg-orange-100',
            default => 'text-red-700 bg-red-100',
        };
    }
}
