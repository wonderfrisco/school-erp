<?php

namespace Tests\Feature;

use App\Enums\AdmissionStatus;
use App\Models\{AcademicYear, ClassSubject, House, School, SchoolClass, Student, StudentEnrolment, Subject, User};
use App\Services\EnrolmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\{Permission, Role};
use Tests\TestCase;

class EnrolmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private EnrolmentService $service;
    private School $school;
    private AcademicYear $year1;
    private AcademicYear $year2;
    private SchoolClass $class1;
    private SchoolClass $class2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);

        $this->service = app(EnrolmentService::class);

        $this->school = School::factory()->create();
        $this->year1  = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'name' => '2024/2025']);
        $this->year2  = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_active' => false, 'name' => '2025/2026']);
        $this->class1 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => 'SHS 1 Arts', 'level' => 'shs', 'level_number' => 1]);
        $this->class2 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => 'SHS 2 Arts', 'level' => 'shs', 'level_number' => 2]);
    }

    // ── reconcileSubjectsOnPromotion ─────────────────────────────────────────

    /** @test */
    public function it_updates_class_id_on_student_subjects_after_promotion(): void
    {
        $student = Student::factory()->create([
            'school_id'         => $this->school->id,
            'class_id'          => $this->class1->id,
            'academic_year_id'  => $this->year1->id,
            'is_active'         => true,
        ]);

        $subject = Subject::factory()->create(['school_id' => $this->school->id, 'type' => 'core']);
        $student->subjects()->attach($subject->id, [
            'class_id'      => $this->class1->id,
            'subject_type'  => 'core',
            'elective_group'=> null,
        ]);

        // Promote: update student's class_id
        $student->update(['class_id' => $this->class2->id]);

        $this->service->reconcileSubjectsOnPromotion([$student->id], $this->class2->id);

        $this->assertDatabaseHas('student_subjects', [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'class_id'   => $this->class2->id,
        ]);
    }

    /** @test */
    public function it_auto_adds_core_subjects_from_new_class_that_student_lacks(): void
    {
        $student = Student::factory()->create([
            'school_id'        => $this->school->id,
            'class_id'         => $this->class2->id,
            'academic_year_id' => $this->year2->id,
            'is_active'        => true,
        ]);

        $coreSubject = Subject::factory()->create(['school_id' => $this->school->id, 'type' => 'core']);
        ClassSubject::create([
            'class_id'      => $this->class2->id,
            'subject_id'    => $coreSubject->id,
            'subject_type'  => 'core',
            'elective_group'=> null,
            'sort_order'    => 1,
        ]);

        $this->assertDatabaseMissing('student_subjects', ['student_id' => $student->id]);

        $this->service->reconcileSubjectsOnPromotion([$student->id], $this->class2->id);

        $this->assertDatabaseHas('student_subjects', [
            'student_id'   => $student->id,
            'subject_id'   => $coreSubject->id,
            'class_id'     => $this->class2->id,
            'subject_type' => 'core',
        ]);
    }

    /** @test */
    public function it_removes_subjects_no_longer_in_new_class_curriculum(): void
    {
        $student = Student::factory()->create([
            'school_id'        => $this->school->id,
            'class_id'         => $this->class1->id,
            'academic_year_id' => $this->year1->id,
            'is_active'        => true,
        ]);

        $oldSubject = Subject::factory()->create(['school_id' => $this->school->id, 'type' => 'elective']);
        $student->subjects()->attach($oldSubject->id, [
            'class_id'      => $this->class1->id,
            'subject_type'  => 'elective_mandatory',
            'elective_group'=> null,
        ]);

        $newSubject = Subject::factory()->create(['school_id' => $this->school->id, 'type' => 'core']);
        ClassSubject::create([
            'class_id'      => $this->class2->id,
            'subject_id'    => $newSubject->id,
            'subject_type'  => 'core',
            'elective_group'=> null,
            'sort_order'    => 1,
        ]);

        $this->service->reconcileSubjectsOnPromotion([$student->id], $this->class2->id);

        // Old subject (not in new class) should be gone
        $this->assertDatabaseMissing('student_subjects', [
            'student_id' => $student->id,
            'subject_id' => $oldSubject->id,
        ]);

        // New core subject should be added
        $this->assertDatabaseHas('student_subjects', [
            'student_id' => $student->id,
            'subject_id' => $newSubject->id,
        ]);
    }

    /** @test */
    public function it_preserves_elective_group_choices_on_promotion(): void
    {
        $student = Student::factory()->create([
            'school_id'        => $this->school->id,
            'class_id'         => $this->class1->id,
            'academic_year_id' => $this->year1->id,
            'is_active'        => true,
        ]);

        $electiveA = Subject::factory()->create(['school_id' => $this->school->id, 'type' => 'elective']);
        $electiveB = Subject::factory()->create(['school_id' => $this->school->id, 'type' => 'elective']);

        // Both subjects exist in the new class as group electives
        foreach ([$electiveA, $electiveB] as $sub) {
            ClassSubject::create([
                'class_id'      => $this->class2->id,
                'subject_id'    => $sub->id,
                'subject_type'  => 'elective_group',
                'elective_group'=> 'A',
                'sort_order'    => 1,
            ]);
        }

        // Student chose electiveA (not electiveB)
        $student->subjects()->attach($electiveA->id, [
            'class_id'      => $this->class1->id,
            'subject_type'  => 'elective_group',
            'elective_group'=> 'A',
        ]);

        $this->service->reconcileSubjectsOnPromotion([$student->id], $this->class2->id);

        // Chosen elective preserved
        $this->assertDatabaseHas('student_subjects', [
            'student_id' => $student->id,
            'subject_id' => $electiveA->id,
        ]);
        // Unchosen elective NOT added
        $this->assertDatabaseMissing('student_subjects', [
            'student_id' => $student->id,
            'subject_id' => $electiveB->id,
        ]);
    }

    /** @test */
    public function reconcile_is_idempotent(): void
    {
        $student = Student::factory()->create([
            'school_id'        => $this->school->id,
            'class_id'         => $this->class2->id,
            'academic_year_id' => $this->year2->id,
            'is_active'        => true,
        ]);

        $coreSubject = Subject::factory()->create(['school_id' => $this->school->id, 'type' => 'core']);
        ClassSubject::create([
            'class_id'      => $this->class2->id,
            'subject_id'    => $coreSubject->id,
            'subject_type'  => 'core',
            'elective_group'=> null,
            'sort_order'    => 1,
        ]);

        // Run twice — should not create duplicate rows
        $this->service->reconcileSubjectsOnPromotion([$student->id], $this->class2->id);
        $this->service->reconcileSubjectsOnPromotion([$student->id], $this->class2->id);

        $this->assertCount(1, \App\Models\StudentSubject::where('student_id', $student->id)->get());
    }
}
