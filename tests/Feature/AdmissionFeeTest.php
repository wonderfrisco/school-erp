<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Admission fee 0 = no fee: students go straight to the admission form. */
class AdmissionFeeTest extends TestCase
{
    use RefreshDatabase;

    private function applicant(float $fee): User
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true, 'admission_fee' => $fee]);
        $user   = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $user->assignRole('student');
        Student::factory()->create(['school_id' => $school->id, 'user_id' => $user->id, 'admission_status' => 'imported']);

        return $user;
    }

    public function test_free_admission_skips_the_payment_page(): void
    {
        $user = $this->applicant(0);

        $this->actingAs($user, 'student_portal')
            ->get(route('student.payment'))
            ->assertRedirect(route('student.admission-form'));

        // A direct POST must not start a gateway charge either.
        $this->post(route('student.payment.initialize'), ['email' => 'a@example.com'])
            ->assertRedirect(route('student.admission-form'));

        $this->get(route('student.admission-form'))->assertOk();
    }

    public function test_paid_admission_shows_the_school_fee(): void
    {
        $user = $this->applicant(75);

        $this->actingAs($user, 'student_portal')
            ->get(route('student.payment'))
            ->assertOk()->assertSee('75.00');

        $this->get(route('student.admission-form'))->assertRedirect(route('student.payment'));
    }
}
