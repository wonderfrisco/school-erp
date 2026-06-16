<?php

namespace Tests\Unit;

use App\Models\{AcademicYear, School, SchoolClass, Student, StudentEnrolment};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifies Student::scopeForClassYear() branches:
 *   - current year  → uses students.class_id
 *   - historical    → uses student_enrolments
 *   - null active year → treated as current (safe default)
 *   - requireActive flag
 */
class StudentScopeTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private AcademicYear $active;
    private AcademicYear $past;
    private SchoolClass $class1;
    private SchoolClass $class2;

    protected function setUp(): void
    {
        // Check BEFORE booting the app — some migrations use MySQL-specific
        // ALTER TABLE ... ADD CONSTRAINT syntax that SQLite does not support.
        if (($_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?? 'sqlite') === 'sqlite') {
            $this->markTestSkipped('StudentScopeTest requires MySQL — set DB_CONNECTION=mysql in phpunit.xml to run.');
        }

        parent::setUp();

        $this->school = School::factory()->create();
        $this->active = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->past   = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_active' => false]);
        $this->class1 = SchoolClass::factory()->create(['school_id' => $this->school->id]);
        $this->class2 = SchoolClass::factory()->create(['school_id' => $this->school->id]);
    }

    /** @test */
    public function current_year_finds_student_by_class_id(): void
    {
        $student = Student::factory()->create([
            'school_id'        => $this->school->id,
            'class_id'         => $this->class1->id,
            'academic_year_id' => $this->active->id,
            'is_active'        => true,
        ]);

        $found = Student::query()->withoutGlobalScope('school')
            ->forClassYear($this->class1->id, $this->active->id, $this->active->id)
            ->get();

        $this->assertTrue($found->contains($student));
    }

    /** @test */
    public function current_year_excludes_student_in_different_class(): void
    {
        $student = Student::factory()->create([
            'school_id'        => $this->school->id,
            'class_id'         => $this->class2->id,
            'academic_year_id' => $this->active->id,
            'is_active'        => true,
        ]);

        $found = Student::query()->withoutGlobalScope('school')
            ->forClassYear($this->class1->id, $this->active->id, $this->active->id)
            ->get();

        $this->assertFalse($found->contains($student));
    }

    /** @test */
    public function historical_year_finds_student_via_enrolment_record(): void
    {
        // Student is now in class2 (promoted), but was in class1 last year
        $student = Student::factory()->create([
            'school_id'        => $this->school->id,
            'class_id'         => $this->class2->id,      // current class
            'academic_year_id' => $this->active->id,
            'is_active'        => true,
        ]);

        StudentEnrolment::create([
            'school_id'        => $this->school->id,
            'student_id'       => $student->id,
            'class_id'         => $this->class1->id,       // was in class1
            'academic_year_id' => $this->past->id,
            'status'           => 'completed',
            'enrolled_at'      => now()->subYear(),
            'left_at'          => now()->subMonths(6),
        ]);

        $found = Student::query()->withoutGlobalScope('school')
            ->forClassYear($this->class1->id, $this->past->id, $this->active->id)
            ->get();

        $this->assertTrue($found->contains($student),
            'Historical query should find student via enrolment record even after promotion.');
    }

    /** @test */
    public function historical_year_does_not_find_student_without_enrolment(): void
    {
        $student = Student::factory()->create([
            'school_id'        => $this->school->id,
            'class_id'         => $this->class1->id,
            'academic_year_id' => $this->active->id,
            'is_active'        => true,
        ]);

        // No enrolment record for the past year
        $found = Student::query()->withoutGlobalScope('school')
            ->forClassYear($this->class1->id, $this->past->id, $this->active->id)
            ->get();

        $this->assertFalse($found->contains($student));
    }

    /** @test */
    public function require_active_false_includes_graduated_student(): void
    {
        $student = Student::factory()->create([
            'school_id'        => $this->school->id,
            'class_id'         => $this->class1->id,
            'academic_year_id' => $this->past->id,
            'is_active'        => false,    // graduated
        ]);

        StudentEnrolment::create([
            'school_id'        => $this->school->id,
            'student_id'       => $student->id,
            'class_id'         => $this->class1->id,
            'academic_year_id' => $this->past->id,
            'status'           => 'completed',
            'enrolled_at'      => now()->subYear(),
            'left_at'          => now()->subMonths(6),
        ]);

        $withActive    = Student::query()->withoutGlobalScope('school')
            ->forClassYear($this->class1->id, $this->past->id, $this->active->id, requireActive: true)
            ->get();
        $withoutActive = Student::query()->withoutGlobalScope('school')
            ->forClassYear($this->class1->id, $this->past->id, $this->active->id, requireActive: false)
            ->get();

        $this->assertFalse($withActive->contains($student), 'requireActive:true should exclude inactive student.');
        $this->assertTrue($withoutActive->contains($student), 'requireActive:false should include graduated student.');
    }

    /** @test */
    public function null_active_year_treats_query_as_current(): void
    {
        $student = Student::factory()->create([
            'school_id'        => $this->school->id,
            'class_id'         => $this->class1->id,
            'academic_year_id' => $this->active->id,
            'is_active'        => true,
        ]);

        // Passing null as activeYearId — should fall through to current-year path
        $found = Student::query()->withoutGlobalScope('school')
            ->forClassYear($this->class1->id, null, null)
            ->get();

        $this->assertTrue($found->contains($student));
    }
}
