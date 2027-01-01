<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\PtaDue;
use App\Models\PtaMember;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PTA dues show on the Fees page of both the parent and the student portal. */
class PtaDuesPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_pta_dues_show_on_the_parent_and_student_fees_pages(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true]);
        $year = \App\Models\AcademicYear::factory()->create(['school_id' => $school->id]);
        $term = Term::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Term 1', 'is_active' => true]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent', 'is_active' => true]);
        $studentUser = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $studentUser->assignRole('student');
        $student = Student::factory()->create(['school_id' => $school->id, 'user_id' => $studentUser->id, 'admission_status' => 'admitted', 'is_active' => true]);
        Guardian::create(['school_id' => $school->id, 'student_id' => $student->id, 'user_id' => $parent->id, 'name' => 'Test Parent',
            'phone_number' => '0240000001', 'relationship' => 'father', 'priority' => 'primary']);
        $member = PtaMember::create(['school_id' => $school->id, 'user_id' => $parent->id, 'status' => 'active', 'role' => 'member', 'joined_at' => now()]);

        // nothing owed: no PTA card
        $this->actingAs($parent, 'parent_portal')->get(route('parent.fees'))->assertOk()->assertDontSee('PTA dues');

        PtaDue::create(['school_id' => $school->id, 'member_id' => $member->id, 'term_id' => $term->id, 'amount' => 300, 'paid_amount' => 100, 'status' => 'partial']);

        $this->get(route('parent.fees'))->assertOk()
            ->assertSee('PTA dues')->assertSee('200.00')->assertSee('100.00 paid of')
            ->assertDontSee('â€', false);

        $this->app['auth']->shouldUse('web');
        $this->actingAs($studentUser, 'student_portal')->get(route('student.fees'))->assertOk()
            ->assertSee('PTA dues')->assertSee('Owed by your parent or guardian to the PTA')->assertSee('200.00');
    }
}
