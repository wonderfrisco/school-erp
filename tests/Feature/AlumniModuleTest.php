<?php

namespace Tests\Feature;

use App\Jobs\SendAlumniBulkSmsJob;
use App\Models\Alumni;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AlumniModuleTest extends TestCase
{
    use RefreshDatabase;

    protected School $school;
    protected User $admin;
    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);

        $this->school = School::factory()->create(['is_active' => true]);

        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');

        $this->teacher = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->teacher->assignRole('class_teacher');
    }

    private function alumnus(array $attrs = []): Alumni
    {
        return Alumni::create(array_merge([
            'school_id'       => $this->school->id,
            'full_name'       => 'Kofi Mensah',
            'index_number'    => 'IDX'.random_int(1000, 9999),
            'graduation_year' => '2020',
            'status'          => 'active',
        ], $attrs));
    }

    public function test_overview_and_directory_render_for_admin(): void
    {
        $this->alumnus();

        $this->actingAs($this->admin)->get(route('admin.alumni.overview'))
            ->assertOk()->assertSee('Alumni hub')->assertSee('Needs attention')->assertSee('Year groups and how to reach them');

        $this->actingAs($this->admin)->get(route('admin.alumni.directory.index'))
            ->assertOk()->assertSee('Kofi Mensah');
        $this->actingAs($this->admin)->get(route('admin.alumni.communication.index'))
            ->assertOk()->assertSee('Send SMS to Alumni');
    }

    public function test_staff_without_alumni_permission_are_forbidden(): void
    {
        $this->actingAs($this->teacher)->get(route('admin.alumni.overview'))->assertForbidden();
        $this->actingAs($this->teacher)->get(route('admin.alumni.directory.index'))->assertForbidden();
        $this->actingAs($this->teacher)->get(route('admin.alumni.communication.index'))->assertForbidden();
    }

    public function test_search_does_not_escape_the_year_filter(): void
    {
        $this->alumnus(['full_name' => 'Kofi Old', 'graduation_year' => '2015']);
        $this->alumnus(['full_name' => 'Kofi New', 'graduation_year' => '2020']);

        $this->actingAs($this->admin)
            ->get(route('admin.alumni.directory.index', ['search' => 'Kofi', 'year' => '2020']))
            ->assertOk()
            ->assertSee('Kofi New')
            ->assertDontSee('Kofi Old');
    }

    public function test_live_search_returns_the_phone_number(): void
    {
        $this->alumnus(['phone_number' => '0244111222']);

        $this->actingAs($this->admin)
            ->getJson(route('admin.alumni.directory.index', ['search' => 'Kofi']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonPath('0.phone_number', '0244111222');
    }

    public function test_directory_quick_views_instant_search_and_export_selected(): void
    {
        $confirmed = $this->alumnus(['full_name' => 'Ama Confirmed', 'phone_number' => '0244111111', 'contact_verified_at' => now()]);
        $this->alumnus(['full_name' => 'Yaw Unconfirmed', 'phone_number' => '0244222222']);
        $this->alumnus(['full_name' => 'Esi Nophone', 'phone_number' => null, 'email' => 'esi@example.com']);
        $this->actingAs($this->admin);

        $this->get(route('admin.alumni.directory.index', ['view' => 'verified']))
            ->assertOk()->assertSee('Ama Confirmed')->assertDontSee('Yaw Unconfirmed');
        $this->get(route('admin.alumni.directory.index', ['view' => 'no_phone']))
            ->assertOk()->assertSee('Esi Nophone')->assertDontSee('Ama Confirmed');
        $this->get(route('admin.alumni.directory.index', ['view' => 'bogus', 'sort' => 'name']))->assertOk();

        // search also matches email and phone; the partial is just the results block
        $this->get(route('admin.alumni.directory.index', ['search' => 'esi@example', '_partial' => 1]))
            ->assertOk()->assertSee('Esi Nophone')->assertDontSee('<html', false);
        $this->get(route('admin.alumni.directory.index', ['search' => '0244222222']))->assertSee('Yaw Unconfirmed');

        $this->get(route('admin.alumni.directory.export.excel', ['ids' => [$confirmed->id]]))->assertOk();
    }

    public function test_record_page_shows_history_completeness_classmates_and_duplicates(): void
    {
        $a = $this->alumnus(['full_name' => 'Ama Serwaa', 'phone_number' => '0244123456', 'contact_verified_at' => now(), 'email' => 'ama@example.com', 'graduation_year' => '2018']);
        $this->alumnus(['full_name' => 'Kojo Classmate', 'graduation_year' => '2018']);
        $this->alumnus(['full_name' => 'Ama Serwaa', 'graduation_year' => '2019']);

        $this->actingAs($this->admin)->get(route('admin.alumni.directory.show', $a))
            ->assertOk()
            ->assertSee('Confirmed their phone number with an SMS code')
            ->assertSee('Profile completeness')
            ->assertSee('Kojo Classmate')
            ->assertSee('Possible duplicate')
            ->assertSee('https://wa.me/233244123456', false);

        // without the finance permission, money is not shown
        $this->actingAs($this->teacher)->get(route('admin.alumni.directory.show', $a))->assertDontSee('Given to appeals');
    }

    public function test_search_term_cannot_break_out_of_the_alpine_component(): void
    {
        $payload = "';alert(1);'";

        $response = $this->actingAs($this->admin)
            ->get(route('admin.alumni.directory.index', ['search' => $payload]))
            ->assertOk();

        // Old code rendered search: '&#039;;alert(1);&#039;' which the browser decodes back to a quote.
        $this->assertStringNotContainsString("q: '&#039;", $response->getContent());
        $this->assertStringContainsString("q: '\\u0027;alert(1);\\u0027'", $response->getContent());
    }

    public function test_create_form_saves_the_phone_number(): void
    {
        $this->actingAs($this->admin)->post(route('admin.alumni.directory.store'), [
            'full_name'       => 'Ama Owusu',
            'index_number'    => 'IDX5555',
            'graduation_year' => 2021,
            'phone_number'    => '0201234567',
        ])->assertRedirect();

        $this->assertDatabaseHas('alumni', [
            'school_id'    => $this->school->id,
            'full_name'    => 'Ama Owusu',
            'phone_number' => '0201234567',
            'status'       => 'active',
        ]);
    }

    public function test_update_validates_like_create_and_saves_status(): void
    {
        $a = $this->alumnus();

        $this->actingAs($this->admin)->put(route('admin.alumni.directory.update', $a), [
            'full_name' => str_repeat('x', 250), 'graduation_year' => 2020, 'status' => 'active',
        ])->assertSessionHasErrors('full_name');

        $this->actingAs($this->admin)->put(route('admin.alumni.directory.update', $a), [
            'full_name' => 'Kofi Mensah', 'graduation_year' => 2020, 'status' => 'inactive', 'phone_number' => '0244000000',
        ])->assertRedirect(route('admin.alumni.directory.show', $a));

        $this->assertSame('inactive', $a->fresh()->status);
        $this->assertSame('0244000000', $a->fresh()->phone_number);
    }

    public function test_admin_can_delete_and_teacher_cannot(): void
    {
        $a = $this->alumnus();

        $this->actingAs($this->teacher)->delete(route('admin.alumni.directory.destroy', $a))->assertForbidden();
        $this->assertModelExists($a);

        $this->actingAs($this->admin)->delete(route('admin.alumni.directory.destroy', $a))
            ->assertRedirect(route('admin.alumni.directory.index'));
        $this->assertModelMissing($a);
    }

    public function test_bulk_sms_is_queued_with_normalised_unique_numbers(): void
    {
        Queue::fake();

        $this->alumnus(['phone_number' => '0244000001', 'graduation_year' => '2020']);
        $this->alumnus(['phone_number' => '+233244000001', 'graduation_year' => '2020']); // same phone
        $this->alumnus(['phone_number' => 'not-a-phone', 'graduation_year' => '2020']);  // invalid
        $this->alumnus(['phone_number' => '0501112222', 'graduation_year' => '2018']);  // other year

        $this->actingAs($this->admin)->post(route('admin.alumni.communication.send'), [
            'message' => 'Homecoming this Saturday!',
            'year'    => 2020,
        ])->assertRedirect(route('admin.alumni.communication.index'));

        Queue::assertPushed(SendAlumniBulkSmsJob::class, function (SendAlumniBulkSmsJob $job) {
            return $job->schoolId === $this->school->id
                && $job->phones === ['+233244000001']
                && $job->message === 'Homecoming this Saturday!';
        });
    }

    public function test_bulk_sms_requires_its_own_permission(): void
    {
        Queue::fake();
        $this->alumnus(['phone_number' => '0244000001']);

        $this->actingAs($this->teacher)->post(route('admin.alumni.communication.send'), [
            'message' => 'Hello alumni',
        ])->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_directory_only_shows_own_school_alumni(): void
    {
        $other = School::factory()->create(['is_active' => true]);
        $this->alumnus(['full_name' => 'Mine Alumnus']);
        $this->alumnus(['full_name' => 'Foreign Alumnus', 'school_id' => $other->id]);

        $this->actingAs($this->admin)->get(route('admin.alumni.directory.index'))
            ->assertOk()
            ->assertSee('Mine Alumnus')
            ->assertDontSee('Foreign Alumnus');
    }

    public function test_graduating_one_student_creates_an_alumni_record_once(): void
    {
        $student = Student::factory()->create(['school_id' => $this->school->id, 'contact' => '0244999888']);

        $this->actingAs($this->admin)->post(route('admin.admission.deactivate', $student), [
            'type' => 'graduate', 'graduation_year' => 2025,
        ])->assertRedirect();

        $this->assertDatabaseHas('alumni', [
            'school_id'       => $this->school->id,
            'student_id'      => $student->id,
            'full_name'       => $student->full_name,
            'index_number'    => $student->index_number,
            'graduation_year' => '2025',
            'phone_number'    => '0244999888',
        ]);

        // Calling the service again (e.g. a re-run) must not duplicate the record.
        app(\App\Services\AlumniService::class)->createFromGraduation($student->fresh(), 2025);
        $this->assertSame(1, Alumni::where('student_id', $student->id)->count());
    }

    public function test_graduating_a_class_creates_alumni_for_every_student(): void
    {
        $class = SchoolClass::factory()->create(['school_id' => $this->school->id]);
        $students = Student::factory()->count(3)->create([
            'school_id' => $this->school->id, 'class_id' => $class->id, 'is_active' => true,
        ]);

        $this->actingAs($this->admin)->post(route('admin.academic.graduation.execute'), [
            'class_id' => $class->id,
        ])->assertRedirect();

        foreach ($students as $student) {
            $this->assertDatabaseHas('alumni', ['school_id' => $this->school->id, 'student_id' => $student->id]);
        }
    }
}
