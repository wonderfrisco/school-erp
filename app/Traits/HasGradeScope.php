<?php

namespace App\Traits;

use App\Models\AcademicYear;
use App\Models\CoordinatorSubject;
use App\Models\StaffSubject;

trait HasGradeScope
{
    /**
     * Returns scoping constraints for the current user:
     *   class_id                – class teacher: locked to one class
     *   dept_id                 – HOD: locked to one department
     *   subject_class_pairs     – teacher/coordinator: {subject_id, class_id} they personally teach
     *   coordinator_subject_ids – coordinator: subject IDs they oversee (ALL classes)
     */
    protected function getUserScope(): array
    {
        $user         = auth()->user();
        $staff        = $user->staffProfile;
        $activeYearId = AcademicYear::current()?->id;

        // Teaching pairs: subject+class combos the user personally teaches.
        // Applies to subject_teacher, subject_coordinator, and hod (all teach first).
        $subjectClassPairs = null;
        if ($staff && $user->hasAnyRole(['subject_teacher', 'subject_coordinator', 'hod']) && $activeYearId) {
            $subjectClassPairs = StaffSubject::withoutGlobalScope('school')
                ->where('staff_id', $staff->id)
                ->where('academic_year_id', $activeYearId)
                ->select('subject_id', 'class_id')
                ->get();
        }

        // Coordinator: subjects overseen across ALL classes (from dedicated table).
        $coordinatorSubjectIds = null;
        if ($staff && $user->hasRole('subject_coordinator') && $activeYearId) {
            $coordinatorSubjectIds = CoordinatorSubject::withoutGlobalScope('school')
                ->where('staff_id', $staff->id)
                ->where('academic_year_id', $activeYearId)
                ->pluck('subject_id')
                ->values()
                ->all();
        }

        return [
            'class_id'                => ($user->hasRole('class_teacher') && $staff?->class_id)
                ? (int) $staff->class_id : null,
            'dept_id'                 => ($user->hasRole('hod') && $staff?->department_id)
                ? (int) $staff->department_id : null,
            'subject_class_pairs'     => $subjectClassPairs,
            'coordinator_subject_ids' => $coordinatorSubjectIds,
        ];
    }

    /**
     * Returns a single string describing which role-context the user operates in
     * for grade monitoring pages. Priority: admin > hod > coordinator > subject_teacher.
     * Returns null if the user has none of these contexts.
     */
    protected function getUserRoleContext(): ?string
    {
        $user  = auth()->user();
        $scope = $this->getUserScope();

        if ($user->hasAnyRole(['school_admin', 'headmaster', 'assistant_headmaster', 'super_admin'])) {
            return 'admin';
        }
        if ($user->hasRole('hod') && $scope['dept_id']) {
            return 'hod';
        }
        if ($scope['coordinator_subject_ids'] !== null) {
            return 'coordinator';
        }
        if ($user->hasRole('subject_teacher')) {
            return 'subject_teacher';
        }
        return null;
    }
}
