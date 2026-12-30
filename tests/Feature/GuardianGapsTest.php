<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Student list "Guardian" filter and the matching dashboard notices. */
class GuardianGapsTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true]);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
    }

    private function student(string $name, ?string $firstGuardianPhone = null, bool $guardian = true): Student
    {
        $s = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true,
            'admission_status' => 'admitted', 'full_name' => $name]);
        if ($guardian) {
            Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'name' => "Parent of $name",
                'phone_number' => $firstGuardianPhone ?? '', 'relationship' => 'father', 'priority' => 'primary']);
        }
        // Every student has a second guardian with a good phone; it never counts.
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'name' => "Mum of $name",
            'phone_number' => '0244999999', 'relationship' => 'mother', 'priority' => 'secondary']);

        return $s;
    }

    public function test_filter_finds_students_without_a_first_guardian_or_with_one_sms_cannot_reach(): void
    {
        $this->student('Okay Kid', '0244123456');
        $this->student('Orphan Kid', null, guardian: false);
        $this->student('Badphone Kid', '12345');
        $this->student('Nophone Kid', '');

        $this->actingAs($this->admin);

        $none = $this->getJson(route('admin.admission.index', ['guardian' => 'none']))->assertOk()->json('students');
        $this->assertSame(['Orphan Kid'], array_column($none, 'full_name'));

        $noSms = $this->getJson(route('admin.admission.index', ['guardian' => 'no_sms']))->assertOk()->json('students');
        $names = array_column($noSms, 'full_name');
        sort($names);
        $this->assertSame(['Badphone Kid', 'Nophone Kid'], $names);

        $this->getJson(route('admin.admission.index'))->assertOk()->assertJsonPath('meta.total', 4);
        $this->get(route('admin.admission.index', ['guardian' => 'none']))->assertOk()->assertSee('No guardian');
    }

    public function test_dashboard_lists_both_notices_with_links_to_the_filter(): void
    {
        $this->student('Okay Kid', '0244123456');
        $this->student('Orphan Kid', null, guardian: false);
        $this->student('Badphone Kid', '12345');

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Students with no guardian')
            ->assertSee("Guardian phone can&#039;t get SMS", false)
            ->assertViewHas('actionNoGuardian', 1)
            ->assertViewHas('actionGuardianNoSms', 1)
            ->assertSee('guardian=none', false)
            ->assertSee(route('admin.communication.sms.numbers-to-fix'), false);
    }
}
