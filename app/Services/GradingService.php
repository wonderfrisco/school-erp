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

    /**
     * Turn raw component marks into the class score and exam score.
     *
     * $raw is keyed by component key; blanks / missing keys stay null (not
     * entered) and count as 0 in the total. Marks are clamped to 0..out_of.
     *
     * @return array{class_score: float, exam_score: float, component_scores: array, entered: bool}
     */
    public static function scoresFromComponents(array $components, array $raw): array
    {
        $ca = 0.0; $exam = 0.0; $stored = []; $entered = false;
        foreach ($components as $c) {
            $v = $raw[$c['key']] ?? null;
            if ($v === '' || $v === null || !is_numeric($v)) {
                $stored[$c['key']] = null;
                continue;
            }
            $v = min($c['out_of'], max(0, (float) $v));
            $stored[$c['key']] = $v;
            $entered = true;
            $scaled = $v / $c['out_of'] * $c['weight'];
            if ($c['part'] === 'exam') $exam += $scaled; else $ca += $scaled;
        }

        return [
            'class_score'      => round($ca, 2),
            'exam_score'       => round($exam, 2),
            'component_scores' => $stored,
            'entered'          => $entered,
        ];
    }

    /**
     * Recompute class/exam scores from stored component marks for one class
     * and term (unlocked grades only). Returns how many grades changed.
     */
    public function rebuildFromComponents(int $classId, int $termId, int $yearId): int
    {
        $parts = current_school()?->assessmentComponents() ?? [];
        if (!$parts) return 0;

        $changed = 0;
        Grade::where('class_id', $classId)->where('term_id', $termId)
            ->where('academic_year_id', $yearId)->where('is_locked', false)
            ->whereNotNull('component_scores')
            ->get()
            ->each(function (Grade $g) use ($parts, &$changed) {
                if ($g->subject_remark === 'Absent') return;
                $calc = self::scoresFromComponents($parts, (array) $g->component_scores);
                if (!$calc['entered']) return;
                if (abs((float) $g->class_score - $calc['class_score']) < 0.005
                    && abs((float) $g->exam_score - $calc['exam_score']) < 0.005) return;
                $info = $this->computeGrade($calc['class_score'] + $calc['exam_score']);
                $g->update([
                    'class_score' => $calc['class_score'],
                    'exam_score'  => $calc['exam_score'],
                    'grade'       => $info['grade'],
                    'remark'      => $g->subject_remark ?: $info['remark'],
                ]);
                $changed++;
            });

        return $changed;
    }

    // ── SAVE GRADE ────────────────────────────────────────────────────────
    public function saveGrade(array $data): Grade
    {
        // Use school-configured weights — falls back to config defaults (30/70)
        $school   = current_school();
        $caMax    = $school?->caWeight()   ?? config('school-erp.grading.ca_weight',   30);
        $examMax  = $school?->examWeight() ?? config('school-erp.grading.exam_weight', 70);

        // Component mode: the parts decide the class and exam scores.
        $componentScores = null;
        $parts = $school?->assessmentComponents() ?? [];
        if ($parts && array_key_exists('components', $data)) {
            $calc = self::scoresFromComponents($parts, (array) ($data['components'] ?? []));
            $data['class_score'] = $calc['class_score'];
            $data['exam_score']  = $calc['exam_score'];
            $componentScores     = $calc['component_scores'];
        }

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
            ] + ($componentScores !== null ? ['component_scores' => $componentScores] : [])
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
        $parts = current_school()?->assessmentComponents() ?? [];

        foreach ($rows as $i => $row) {
            try {
                // Template: A=S/N, B=index_number, C=student_name, D=class_score, E=exam_score, F=remark(formula)
                if (empty($row[1])) continue;
                $student = Student::where('index_number', trim($row[1]))->first();
                if (!$student) { $errors[] = "Row ".($i+6).": Index '{$row[1]}' not found"; continue; }

                $base = [
                    'student_id'       => $student->id,
                    'subject_id'       => $subjectId,
                    'class_id'         => $classId,
                    'term_id'          => $termId,
                    'academic_year_id' => $yearId,
                ];
                if ($parts) {
                    // Component template: one column per component from col D.
                    $raw = [];
                    foreach ($parts as $k => $c) {
                        $raw[$c['key']] = $row[3 + $k] ?? null;
                    }
                    if (!array_filter($raw, fn ($v) => $v !== null && $v !== '')) continue;
                    $this->saveGrade($base + ['components' => $raw]);
                } else {
                    $this->saveGrade($base + [
                        'class_score'      => $row[3] ?? 0,  // col D
                        'exam_score'       => $row[4] ?? 0,  // col E
                    ]);
                }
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
        // Highest band whose minimum the total reaches — so decimals such as
        // 79.5 land in 70–79 instead of slipping between 79 and 80.
        $scale = self::getGradeScale();
        usort($scale, fn ($a, $b) => $b['min'] <=> $a['min']);
        foreach ($scale as $band) {
            if ($total >= $band['min']) return $band;
        }
        return end($scale) ?: ['grade' => 'F9', 'remark' => 'Fail'];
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
