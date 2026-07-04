<?php

namespace App\Services;

use App\Models\{AcademicYear, Grade, SchoolClass, Student, StudentEnrolment};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PromotionService
{
    public function getPromotionPreview(int $fromYearId, int $toYearId): array
    {
        $classes = SchoolClass::where('is_active', true)->orderByRaw("
            FIELD(level, 'primary','jhs','shs'), level_number ASC
        ")->get();

        $preview = [];

        foreach ($classes as $class) {
            $students = Student::where('class_id', $class->id)
                ->where('academic_year_id', $fromYearId)
                ->where('admission_status', 'admitted')
                ->where('is_active', true)
                ->orderBy('full_name')
                ->get();

            if ($students->isEmpty()) continue;

            $nextClass = $this->getNextClass($class);

            foreach ($students as $student) {
                $avgScore = $this->getStudentAverage($student->id, $class->id, $fromYearId);
                $passMark = current_school()?->passMark() ?? 50;
                $passed = $avgScore !== null && $avgScore >= $passMark;

                $preview[] = [
                    'student' => $student,
                    'current_class' => $class,
                    'next_class' => $nextClass,
                    'avg_score' => $avgScore,
                    'passed' => $passed,
                    'recommendation' => $this->getRecommendation($passed, $nextClass, $class),
                ];
            }
        }

        return $preview;
    }

    public function getNextClass(SchoolClass $current): ?SchoolClass
    {
        $nextNumber = $current->level_number + 1;

        $next = SchoolClass::where('level', $current->level)
            ->where('level_number', $nextNumber)
            ->where('is_active', true)
            ->when($current->program_id, fn($q) => $q->where('program_id', $current->program_id))
            ->first();

        if ($next) return $next;

        $levelOrder = ['primary' => 'jhs', 'jhs' => 'shs'];
        $nextLevel = $levelOrder[$current->level] ?? null;

        if ($nextLevel) {
            return SchoolClass::where('level', $nextLevel)
                ->where('level_number', 1)
                ->where('is_active', true)
                ->first();
        }

        return null;
    }

    public function getStudentAverage(int $studentId, int $classId, int $yearId): ?float
    {
        $avg = Grade::where('student_id', $studentId)
            ->where('class_id', $classId)
            ->where('academic_year_id', $yearId)
            ->avg('total_score');

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    private function getRecommendation(bool $passed, ?SchoolClass $nextClass, SchoolClass $currentClass): string
    {
        if (!$passed) return 'repeat';
        if (!$nextClass) return 'graduate';
        return 'promote';
    }

    public function executePromotion(array $decisions, int $fromYearId, int $toYearId): array
    {
        $promoted = 0;
        $repeated = 0;
        $graduated = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($decisions as $studentId => $decision) {
                $student = Student::find($studentId);
                if (!$student) continue;

                $action = $decision['action'] ?? 'promote';
                $targetClassId = $decision['class_id'] ?? null;

                switch ($action) {
                    case 'promote':
                        if (!$targetClassId) {
                            $currentClass = SchoolClass::find($student->class_id);
                            $nextClass = $currentClass ? $this->getNextClass($currentClass) : null;
                            $targetClassId = $nextClass?->id;
                        }
                        if ($targetClassId) {
                            $this->promoteStudent($student, $targetClassId, $toYearId);
                            $promoted++;
                        } else {
                            $errors[] = "No target class for {$student->full_name}";
                        }
                        break;

                    case 'repeat':
                        $this->repeatStudent($student, $toYearId);
                        $repeated++;
                        break;

                    case 'graduate':
                        $this->graduateStudent($student);
                        $graduated++;
                        break;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return compact('promoted', 'repeated', 'graduated', 'errors');
    }

    private function promoteStudent(Student $student, int $newClassId, int $newYearId): void
    {
        StudentEnrolment::where('student_id', $student->id)
            ->where('academic_year_id', $student->academic_year_id)
            ->update(['status' => 'completed', 'left_at' => now()]);

        $student->update([
            'class_id' => $newClassId,
            'academic_year_id' => $newYearId,
        ]);

        StudentEnrolment::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'class_id' => $newClassId,
            'stream_id' => $student->stream_id,
            'academic_year_id' => $newYearId,
            'status' => 'enrolled',
            'enrolled_at' => now(),
        ]);
    }

    private function repeatStudent(Student $student, int $newYearId): void
    {
        StudentEnrolment::where('student_id', $student->id)
            ->where('academic_year_id', $student->academic_year_id)
            ->update(['status' => 'completed', 'left_at' => now()]);

        $student->update(['academic_year_id' => $newYearId]);

        StudentEnrolment::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'class_id' => $student->class_id,
            'stream_id' => $student->stream_id,
            'academic_year_id' => $newYearId,
            'status' => 'enrolled',
            'enrolled_at' => now(),
        ]);
    }

    private function graduateStudent(Student $student): void
    {
        StudentEnrolment::where('student_id', $student->id)
            ->where('academic_year_id', $student->academic_year_id)
            ->update(['status' => 'completed', 'left_at' => now()]);

        $student->update([
            'admission_status' => 'graduated',
            'is_active' => false,
        ]);
    }

    public function getClassSummary(int $yearId): Collection
    {
        return SchoolClass::where('is_active', true)
            ->withCount(['students' => fn($q) => $q->where('academic_year_id', $yearId)->where('is_active', true)])
            ->orderByRaw("FIELD(level, 'primary','jhs','shs'), level_number ASC")
            ->get()
            ->filter(fn($c) => $c->students_count > 0);
    }
}
