<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Which students in a class take which of the class's subjects
 * (the student_subjects table), managed a whole class at a time.
 *
 * Rules:
 *  - only subjects the class offers (class_subjects) can be given;
 *  - only active students currently in the class can be changed;
 *  - a student takes at most one subject per choice group (elective_group);
 *  - removing a subject never touches grades already entered.
 */
class StudentSubjectService
{
    /** The class's subjects, in the class's order. */
    public function classSubjects(SchoolClass $class): Collection
    {
        return ClassSubject::where('class_id', $class->id)
            ->join('subjects', 'subjects.id', '=', 'class_subjects.subject_id')
            ->orderBy('class_subjects.sort_order')
            ->orderBy('subjects.name')
            ->get([
                'class_subjects.subject_id', 'class_subjects.subject_type', 'class_subjects.elective_group',
                'subjects.name', 'subjects.code',
            ])
            ->map(fn ($r) => [
                'id'    => (int) $r->subject_id,
                'name'  => $r->name,
                'code'  => $r->code,
                'type'  => $r->subject_type,
                'group' => $r->subject_type === 'elective_group' ? ($r->elective_group ?: 'A') : null,
            ])
            ->values();
    }

    /** Active students sitting in the class now. */
    public function students(SchoolClass $class): Collection
    {
        return Student::where('school_id', $class->school_id)
            ->where('class_id', $class->id)
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'index_number']);
    }

    /** [student_id => [subject_id, ...]] limited to the class's subjects. */
    public function assignments(Collection $students, Collection $subjects): array
    {
        if ($students->isEmpty() || $subjects->isEmpty()) return [];

        return DB::table('student_subjects')
            ->whereIn('student_id', $students->pluck('id'))
            ->whereIn('subject_id', $subjects->pluck('id'))
            ->get(['student_id', 'subject_id'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('subject_id')->map(fn ($v) => (int) $v)->values()->all())
            ->all();
    }

    /**
     * Subjects (per student) that already have grades, for the removal warning.
     * @return array<int, int[]> [student_id => [subject_id, ...]]
     */
    public function gradedPairs(array $studentIds, array $subjectIds): array
    {
        if (!$studentIds || !$subjectIds) return [];

        return DB::table('grades')
            ->whereIn('student_id', $studentIds)
            ->whereIn('subject_id', $subjectIds)
            ->select('student_id', 'subject_id')->distinct()
            ->get()
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('subject_id')->map(fn ($v) => (int) $v)->all())
            ->all();
    }

    /**
     * Apply a list of changes.
     *
     * @param  array $changes  [['student_id'=>int,'subject_id'=>int,'on'=>bool], ...]
     * @param  bool  $confirmGraded  allow removing subjects that have grades
     * @return array{added:int, removed:int, skipped:int, graded:array}
     *         graded = removals blocked because grades exist (only when !$confirmGraded)
     */
    public function apply(SchoolClass $class, array $changes, bool $confirmGraded = false): array
    {
        $subjects   = $this->classSubjects($class)->keyBy('id');
        $studentIds = $this->students($class)->pluck('id')->flip();

        // Keep the last instruction per (student, subject); drop anything outside the class.
        $want = [];
        $skipped = 0;
        foreach ($changes as $c) {
            $st = (int) ($c['student_id'] ?? 0);
            $sb = (int) ($c['subject_id'] ?? 0);
            if (!isset($studentIds[$st]) || !$subjects->has($sb)) { $skipped++; continue; }
            $on = filter_var($c['on'] ?? false, FILTER_VALIDATE_BOOLEAN);
            // Core and required subjects are for everyone in the class: never removed here.
            if (!$on && $subjects[$sb]['group'] === null && in_array($subjects[$sb]['type'], ['core', 'elective_mandatory'], true)) {
                continue;
            }
            $want[$st][$sb] = $on;
        }
        if (!$want) return ['added' => 0, 'removed' => 0, 'skipped' => $skipped, 'graded' => []];

        // Choice groups: turning one subject on turns the others in its group off.
        foreach ($want as $st => $subs) {
            foreach ($subs as $sb => $on) {
                $group = $subjects[$sb]['group'];
                if (!$on || $group === null) continue;
                foreach ($subjects as $other) {
                    if ($other['id'] !== $sb && $other['group'] === $group) {
                        $want[$st][$other['id']] = false;
                    }
                }
            }
        }
        // Two subjects of one group both switched on for one student: keep the
        // first, in class order.
        foreach ($want as $st => $subs) {
            $seen = [];
            foreach ($subjects as $s) {
                if ($s['group'] === null || empty($subs[$s['id']])) continue;
                if (isset($seen[$s['group']])) { $want[$st][$s['id']] = false; continue; }
                $seen[$s['group']] = true;
            }
        }

        $have = DB::table('student_subjects')
            ->whereIn('student_id', array_keys($want))
            ->get(['student_id', 'subject_id'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('subject_id')->map(fn ($v) => (int) $v)->flip()->all())
            ->all();

        $toAdd = [];
        $toRemove = [];
        foreach ($want as $st => $subs) {
            foreach ($subs as $sb => $on) {
                $has = isset($have[$st][$sb]);
                if ($on && !$has) $toAdd[] = [$st, $sb];
                if (!$on && $has) $toRemove[] = [$st, $sb];
            }
        }

        // Removals that would hide grades already entered need a second yes.
        if ($toRemove && !$confirmGraded) {
            $graded = $this->gradedPairs(
                array_values(array_unique(array_column($toRemove, 0))),
                array_values(array_unique(array_column($toRemove, 1)))
            );
            $blocked = [];
            foreach ($toRemove as [$st, $sb]) {
                if (in_array($sb, $graded[$st] ?? [], true)) $blocked[] = ['student_id' => $st, 'subject_id' => $sb];
            }
            if ($blocked) {
                return ['added' => 0, 'removed' => 0, 'skipped' => $skipped, 'graded' => $blocked];
            }
        }

        $now = now();
        DB::transaction(function () use ($toAdd, $toRemove, $subjects, $class, $now) {
            foreach (array_chunk($toAdd, 500) as $chunk) {
                DB::table('student_subjects')->insertOrIgnore(array_map(fn ($p) => [
                    'student_id'     => $p[0],
                    'subject_id'     => $p[1],
                    'class_id'       => $class->id,
                    'subject_type'   => $subjects[$p[1]]['type'],
                    'elective_group' => $subjects[$p[1]]['group'],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ], $chunk));
            }
            foreach ($toRemove as [$st, $sb]) {
                DB::table('student_subjects')->where('student_id', $st)->where('subject_id', $sb)->delete();
            }
        });

        return ['added' => count($toAdd), 'removed' => count($toRemove), 'skipped' => $skipped, 'graded' => []];
    }

    /** Give every student in the class its missing core and required subjects. Adds only. */
    public function fillRequired(SchoolClass $class): int
    {
        $required = $this->classSubjects($class)->whereIn('type', ['core', 'elective_mandatory']);
        $changes = [];
        foreach ($this->students($class) as $st) {
            foreach ($required as $s) {
                $changes[] = ['student_id' => $st->id, 'subject_id' => $s['id'], 'on' => true];
            }
        }
        return $this->apply($class, $changes)['added'];
    }

    /**
     * Read the filled-in template: row with the header "Index No." then one
     * student per row; a subject column marked 1 / x / yes / ✓ means "takes it",
     * blank or 0 means "does not". Columns whose header isn't a class subject
     * are ignored. Students are matched by index number.
     *
     * @return array{changes: array, unmatched: string[], columns: int}
     */
    public function changesFromSheet(SchoolClass $class, array $rows): array
    {
        $subjects = $this->classSubjects($class);
        $students = $this->students($class)->keyBy(fn ($s) => mb_strtolower(trim((string) $s->index_number)));

        $headerRow = null;
        foreach ($rows as $i => $row) {
            foreach ($row as $cell) {
                if (preg_match('/^index\s*(no\.?|number)?$/i', trim((string) $cell))) { $headerRow = $i; break 2; }
            }
        }
        if ($headerRow === null) return ['changes' => [], 'unmatched' => [], 'columns' => 0];

        $indexCol = null;
        $subjectCols = [];
        foreach ($rows[$headerRow] as $col => $label) {
            $label = trim((string) $label);
            if ($label === '') continue;
            if (preg_match('/^index\s*(no\.?|number)?$/i', $label)) { $indexCol = $col; continue; }
            $match = $subjects->first(fn ($s) =>
                mb_strtolower($label) === mb_strtolower($s['name'])
                || ($s['code'] && mb_strtolower($label) === mb_strtolower($s['code']))
                || mb_strtolower($label) === mb_strtolower("{$s['name']} ({$s['code']})")
            );
            if ($match) $subjectCols[$col] = $match['id'];
        }

        $changes = [];
        $unmatched = [];
        foreach (array_slice($rows, $headerRow + 1) as $row) {
            $idx = mb_strtolower(trim((string) ($row[$indexCol] ?? '')));
            if ($idx === '') continue;
            $st = $students->get($idx);
            if (!$st) { $unmatched[] = trim((string) $row[$indexCol]); continue; }
            foreach ($subjectCols as $col => $subjectId) {
                $v = mb_strtolower(trim((string) ($row[$col] ?? '')));
                $changes[] = [
                    'student_id' => $st->id,
                    'subject_id' => $subjectId,
                    'on'         => in_array($v, ['1', 'x', 'yes', 'y', '✓', '✔', 'true'], true),
                ];
            }
        }

        return ['changes' => $changes, 'unmatched' => $unmatched, 'columns' => count($subjectCols)];
    }
}
