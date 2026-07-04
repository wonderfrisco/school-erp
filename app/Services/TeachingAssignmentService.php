<?php

namespace App\Services;

use App\Models\{ClassSubject, TeacherAssignment, TimetableSubjectRequirement, User};

class TeachingAssignmentService
{
    public function assign(int $schoolId, int $classId, int $subjectId, ?int $teacherId, int $periodsPerWeek, ?int $roomId = null, array $extra = []): array
    {
        $warning = null;
        if ($teacherId) {
            $currentLoad = TeacherAssignment::where('teacher_id', $teacherId)
                ->where('school_id', $schoolId)
                ->where(fn($q) => $q->where('class_id', '!=', $classId)->orWhere('subject_id', '!=', $subjectId))
                ->sum('periods_per_week');
            $max = User::where('id', $teacherId)->value('max_weekly_periods') ?? 30;
            if (($currentLoad + $periodsPerWeek) > $max) {
                $warning = "Teacher load will be " . ($currentLoad + $periodsPerWeek) . "/{$max} periods (overloaded).";
            }
        }

        // 1. Subject Requirement
        TimetableSubjectRequirement::updateOrCreate(
            ['school_id' => $schoolId, 'class_id' => $classId, 'subject_id' => $subjectId],
            array_filter([
                'teacher_id'        => $teacherId,
                'periods_per_week'  => $periodsPerWeek,
                'preferred_room_id' => $roomId,
                'needs_double_period' => $extra['needs_double_period'] ?? null,
            ], fn($v) => $v !== null)
        );

        // 2. Teacher Assignment
        if ($teacherId) {
            TeacherAssignment::updateOrCreate(
                ['school_id' => $schoolId, 'teacher_id' => $teacherId, 'class_id' => $classId, 'subject_id' => $subjectId],
                array_filter([
                    'periods_per_week'    => $periodsPerWeek,
                    'preferred_room_id'   => $roomId,
                    'is_class_teacher'    => $extra['is_class_teacher'] ?? null,
                    'max_periods_per_day' => $extra['max_periods_per_day'] ?? null,
                ], fn($v) => $v !== null)
            );
        } else {
            TeacherAssignment::where('school_id', $schoolId)
                ->where('class_id', $classId)
                ->where('subject_id', $subjectId)
                ->delete();
        }

        // 3. Class-Subject pivot
        ClassSubject::where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->update(['teacher_id' => $teacherId]);

        return ['warning' => $warning];
    }

    public function unassignRequirement(int $schoolId, int $classId, int $subjectId): void
    {
        TimetableSubjectRequirement::where('school_id', $schoolId)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->delete();

        TeacherAssignment::where('school_id', $schoolId)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->delete();

        ClassSubject::where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->update(['teacher_id' => null]);
    }

    public function unassignTeacher(int $schoolId, int $classId, int $subjectId, int $teacherId): void
    {
        TeacherAssignment::where('school_id', $schoolId)
            ->where('teacher_id', $teacherId)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->delete();

        TimetableSubjectRequirement::where('school_id', $schoolId)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->where('teacher_id', $teacherId)
            ->update(['teacher_id' => null]);

        ClassSubject::where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->update(['teacher_id' => null]);
    }

    public function importFromRequirements(int $schoolId, int $teacherId): int
    {
        $existingKeys = TeacherAssignment::where('teacher_id', $teacherId)
            ->where('school_id', $schoolId)
            ->get(['class_id', 'subject_id'])
            ->map(fn($a) => $a->class_id . '-' . $a->subject_id)
            ->toArray();

        $reqs = TimetableSubjectRequirement::where('teacher_id', $teacherId)
            ->where('school_id', $schoolId)
            ->get();

        $imported = 0;
        foreach ($reqs as $req) {
            if (!in_array($req->class_id . '-' . $req->subject_id, $existingKeys)) {
                TeacherAssignment::create([
                    'school_id'         => $schoolId,
                    'teacher_id'        => $teacherId,
                    'class_id'          => $req->class_id,
                    'subject_id'        => $req->subject_id,
                    'periods_per_week'  => $req->periods_per_week,
                    'preferred_room_id' => $req->preferred_room_id,
                ]);
                $imported++;
            }
        }
        return $imported;
    }
}
