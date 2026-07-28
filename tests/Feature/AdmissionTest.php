<?php

namespace Tests\Feature;

use App\Events\StudentAdmitted;
use App\Models\House;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\AdmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdmissionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected School $school;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed permissions
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);

        $this->school = School::factory()->create([
            'name'      => 'Test SHS',
            'emis_code' => 'TEST-SHS',
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        $this->admin->assignRole('school_admin');
    }

    /** @test */
    public function admission_index_requires_authentication(): void
    {
        $this->get(route('admin.admission.index'))
             ->assertRedirect(route('login'));
    }

    /** @test */
    public function admin_can_view_admission_index(): void
    {
        $this->actingAs($this->admin)
             ->get(route('admin.admission.index'))
             ->assertOk()
             ->assertViewIs('admin.admission.index');
    }

    /** @test */
    public function admin_can_admit_a_student(): void
    {
        Event::fake([StudentAdmitted::class]);

        $class = SchoolClass::factory()->create(['school_id' => $this->school->id]);
        $house = House::factory()->create([
            'school_id'     => $this->school->id,
            'gender'        => 'male',
            'capacity'      => 50,
            'current_count' => 0,
        ]);

        $studentUser = User::factory()->create([
            'school_id' => $this->school->id,
            'is_active' => false,
        ]);
        $student = Student::factory()->create([
            'school_id'       => $this->school->id,
            'user_id'         => $studentUser->id,
            'class_id'        => $class->id,
            'house_id'        => $house->id,
            'gender_id'       => \App\Models\Gender::MALE,
            'status'          => 'Boarding',
            'admission_status'=> 'documents_uploaded',
            'is_active'       => false,
        ]);

        $this->actingAs($this->admin)
             ->patch(route('admin.admission.update-status', $student), [
                 'status' => 'admitted',
             ])
             ->assertRedirect()
             ->assertSessionHas('success');

        $student->refresh();
        $this->assertEquals('admitted', $student->admission_status);
        $this->assertTrue($student->is_active);

        $house->refresh();
        $this->assertEquals(1, $house->current_count);

        Event::assertDispatched(StudentAdmitted::class);
    }

    /** @test */
    public function school_scoping_prevents_cross_school_access(): void
    {
        $otherSchool = School::factory()->create();
        $otherUser   = User::factory()->create(['school_id' => $otherSchool->id]);
        $otherUser->assignRole('school_admin');

        $student = Student::factory()->create(['school_id' => $this->school->id]);

        // Other school admin cannot see this student
        $this->actingAs($otherUser)
             ->get(route('admin.admission.show', $student))
             ->assertNotFound();
    }

    /** @test */
    public function grade_entry_respects_lock(): void
    {
        $this->actingAs($this->admin);

        $class   = SchoolClass::factory()->create(['school_id' => $this->school->id]);
        $subject = \App\Models\Subject::factory()->create(['school_id' => $this->school->id]);
        $year    = \App\Models\AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $term    = \App\Models\Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'is_active' => true]);
        $student = Student::factory()->create(['school_id' => $this->school->id, 'class_id' => $class->id, 'is_active' => true]);
        $student->subjects()->attach($subject->id, ['class_id' => $class->id, 'subject_type' => 'core']);

        // Create a locked grade
        \App\Models\Grade::factory()->create([
            'school_id'       => $this->school->id,
            'student_id'      => $student->id,
            'class_id'        => $class->id,
            'subject_id'      => $subject->id,
            'term_id'         => $term->id,
            'academic_year_id'=> $year->id,
            'class_score'     => 25,
            'exam_score'      => 60,
            'grade'           => 'A1',
            'is_locked'       => true,
        ]);

        // Attempt to save over a locked grade
        $response = $this->post(route('admin.grades.store'), [
            'class_id'         => $class->id,
            'subject_id'       => $subject->id,
            'term_id'          => $term->id,
            'academic_year_id' => $year->id,
            'grades' => [
                $student->id => ['class_score' => 10, 'exam_score' => 30],
            ],
        ]);

        $response->assertRedirect()->assertSessionHas('success');

        // The locked grade should remain unchanged
        $grade = \App\Models\Grade::where('student_id', $student->id)->first();
        $this->assertEquals(85, $grade->total_score);
        $this->assertEquals('A1', $grade->grade);
    }

    /** @test */
    public function finance_receipt_number_is_sequential_per_school(): void
    {
        $service = app(\App\Services\FinanceService::class);

        // Fake a current school in the container
        app()->instance('current_school_id', $this->school->id);
        app()->instance('current_school', $this->school);

        $year  = \App\Models\AcademicYear::factory()->create(['school_id' => $this->school->id]);
        $term  = \App\Models\Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id]);
        $class = SchoolClass::factory()->create(['school_id' => $this->school->id]);
        $student = Student::factory()->create(['school_id' => $this->school->id, 'class_id' => $class->id]);
        $cat = \App\Models\FinanceCategory::factory()->create(['school_id' => $this->school->id]);

        $this->actingAs($this->admin);

        $p1 = $service->recordPayment([
            'school_id'           => $this->school->id,
            'finance_category_id' => $cat->id,
            'term_id'             => $term->id,
            'academic_year_id'    => $year->id,
            'payer_name'          => 'Test Parent',
            'student_id'          => $student->id,
            'amount'              => 500.00,
            'payment_date'        => today()->toDateString(),
            'payment_method'      => 'cash',
        ]);

        $p2 = $service->recordPayment([
            'school_id'           => $this->school->id,
            'finance_category_id' => $cat->id,
            'term_id'             => $term->id,
            'academic_year_id'    => $year->id,
            'payer_name'          => 'Another Parent',
            'student_id'          => $student->id,
            'amount'              => 250.00,
            'payment_date'        => today()->toDateString(),
            'payment_method'      => 'mtn_momo',
        ]);

        $year = now()->year;
        $this->assertEquals("RCP-{$year}-00001", $p1->receipt_number);
        $this->assertEquals("RCP-{$year}-00002", $p2->receipt_number);
    }

    /** @test */
    public function inventory_fifo_issuance_works_correctly(): void
    {
        app()->instance('current_school_id', $this->school->id);
        app()->instance('current_school', $this->school);
        $this->actingAs($this->admin);

        $service = app(\App\Services\InventoryService::class);
        $cat = \App\Models\InventoryCategory::factory()->create(['school_id' => $this->school->id]);
        $item = \App\Models\InventoryItem::factory()->create([
            'school_id'            => $this->school->id,
            'inventory_category_id'=> $cat->id,
            'reorder_level'        => 5,
        ]);

        // Two batches: older first
        $b1 = \App\Models\InventoryBatch::factory()->create([
            'school_id'          => $this->school->id,
            'inventory_item_id'  => $item->id,
            'quantity_received'  => 20,
            'quantity_remaining' => 20,
            'received_date'      => now()->subDays(10)->toDateString(),
        ]);
        $b2 = \App\Models\InventoryBatch::factory()->create([
            'school_id'          => $this->school->id,
            'inventory_item_id'  => $item->id,
            'quantity_received'  => 30,
            'quantity_remaining' => 30,
            'received_date'      => now()->subDays(5)->toDateString(),
        ]);

        // Issue 25 — should consume all of b1 (20) and 5 from b2
        $service->issueStock([
            'inventory_item_id' => $item->id,
            'quantity_issued'   => 25,
            'recipient_name'    => 'Test Department',
            'recipient_type'    => 'department',
            'issued_date'       => today()->toDateString(),
        ]);

        $this->assertEquals(0,  $b1->fresh()->quantity_remaining);
        $this->assertEquals(25, $b2->fresh()->quantity_remaining);
    }
}
