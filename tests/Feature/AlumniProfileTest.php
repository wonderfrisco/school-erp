<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\AlumniEducation;
use App\Models\GhanaRegion;
use App\Models\House;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\AlumniService;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeSmsService;
use Tests\TestCase;

/** Alumni Phase 2: richer profiles, education, privacy, the portal directory and data removal. */
class AlumniProfileTest extends TestCase
{
    use RefreshDatabase;

    protected School $school;
    protected User $admin;
    protected FakeSmsService $sms;
    protected GhanaRegion $ashanti;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        Storage::fake('private');

        $this->sms = new FakeSmsService();
        $this->app->instance(SmsService::class, $this->sms);

        $this->school  = School::factory()->create(['is_active' => true, 'slug' => 'test-shs']);
        $this->admin   = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
        $this->ashanti = GhanaRegion::create(['name' => 'Ashanti', 'code' => 'AH']);
    }

    private function alumnus(array $attrs = []): Alumni
    {
        static $n = 0;
        $n++;

        return Alumni::create(array_merge([
            'school_id'       => $this->school->id,
            'full_name'       => "Person {$n}",
            'index_number'    => "IDX{$n}",
            'graduation_year' => '2020',
            'phone_number'    => '02440000'.str_pad((string) $n, 2, '0', STR_PAD_LEFT),
            'status'          => 'active',
        ], $attrs));
    }

    private function loginAs(Alumni $alumni): void
    {
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => $alumni->index_number]);
        $this->post(route('alumni.verify.post', 'test-shs'), ['code' => $this->sms->lastCode()]);
        $this->assertAuthenticated('alumni_portal');
    }

    public function test_alumnus_fills_in_career_and_location(): void
    {
        $me = $this->alumnus();
        $this->loginAs($me);

        $this->put(route('alumni.profile.update', 'test-shs'), [
            'job_title'    => 'Nurse',
            'employer'     => 'Komfo Anokye Teaching Hospital',
            'industry'     => 'Healthcare',
            'country'      => 'Ghana',
            'region_id'    => $this->ashanti->id,
            'current_location' => 'Kumasi',
            'linkedin_url' => 'https://www.linkedin.com/in/someone',
            'bio'          => 'Proud old student.',
        ])->assertSessionHasNoErrors();

        $me->refresh();
        $this->assertSame('Nurse at Komfo Anokye Teaching Hospital', $me->workLabel());
        $this->assertSame('Kumasi, Ashanti', $me->locationLabel());
        $this->assertSame('Nurse', $me->current_occupation, 'kept in step for admin lists and exports');
    }

    public function test_profile_rejects_unknown_industry_and_non_linkedin_links(): void
    {
        $this->loginAs($this->alumnus());

        $this->put(route('alumni.profile.update', 'test-shs'), [
            'industry' => 'Piracy', 'linkedin_url' => 'https://evil.example.com/linkedin.com/',
        ])->assertSessionHasErrors(['industry', 'linkedin_url']);
    }

    public function test_region_is_cleared_when_living_abroad(): void
    {
        $me = $this->alumnus(['region_id' => $this->ashanti->id]);
        $this->loginAs($me);

        $this->put(route('alumni.profile.update', 'test-shs'), [
            'country' => 'United Kingdom', 'region_id' => $this->ashanti->id, 'current_location' => 'London',
        ])->assertSessionHasNoErrors();

        $this->assertNull($me->fresh()->region_id);
        $this->assertSame('London, United Kingdom', $me->fresh()->locationLabel());
    }

    public function test_education_can_be_added_and_removed_only_by_its_owner(): void
    {
        $me = $this->alumnus();
        $this->loginAs($me);

        $this->post(route('alumni.profile.education.store', 'test-shs'), [
            'institution' => 'KNUST', 'level' => 'bachelor', 'course' => 'BSc Nursing', 'start_year' => 2021, 'end_year' => 2025,
        ])->assertSessionHasNoErrors();

        $edu = AlumniEducation::firstOrFail();
        $this->assertSame($me->id, $edu->alumni_id);
        $this->assertSame("Bachelor's degree", $edu->levelLabel());

        $this->post(route('alumni.profile.education.store', 'test-shs'), [
            'institution' => 'UG', 'level' => 'master', 'start_year' => 2025, 'end_year' => 2020,
        ])->assertSessionHasErrors('end_year');

        $theirs = AlumniEducation::create(['school_id' => $this->school->id, 'alumni_id' => $this->alumnus()->id,
            'institution' => 'UCC', 'level' => 'diploma']);
        $this->delete(route('alumni.profile.education.destroy', ['test-shs', $theirs]))->assertNotFound();
        $this->assertModelExists($theirs);

        $this->delete(route('alumni.profile.education.destroy', ['test-shs', $edu]))->assertSessionHasNoErrors();
        $this->assertModelMissing($edu);
    }

    public function test_directory_only_lists_people_who_opted_in_and_respects_each_field(): void
    {
        $me = $this->alumnus(['full_name' => 'Me Myself']);
        $this->alumnus(['full_name' => 'Hidden Person']);
        $this->alumnus([
            'full_name' => 'Listed Person', 'directory_visible' => true, 'employer' => 'MTN Ghana', 'job_title' => 'Engineer',
            'phone_number' => '0209999999', 'email' => 'listed@example.test',
            'privacy' => ['show_phone' => false, 'show_email' => true, 'show_work' => true, 'show_location' => true, 'show_photo' => true],
        ]);
        $this->alumnus(['full_name' => 'Pending Person', 'directory_visible' => true, 'status' => 'pending']);

        $this->loginAs($me);

        $this->get(route('alumni.directory', 'test-shs'))
            ->assertOk()
            ->assertSee('Listed Person')
            ->assertSee('Engineer at MTN Ghana')
            ->assertSee('listed@example.test')
            ->assertDontSee('0209999999')          // phone hidden by their choice
            ->assertDontSee('Hidden Person')       // never opted in
            ->assertDontSee('Pending Person')      // not approved yet
            ->assertSee('You are not listed yet');
    }

    public function test_privacy_settings_are_saved_and_off_by_default(): void
    {
        $me = $this->alumnus();
        $this->assertFalse($me->directory_visible, 'nobody is listed until they choose to be');
        $this->assertFalse($me->shows('show_phone'), 'phone is private by default');

        $this->loginAs($me);
        $this->put(route('alumni.profile.privacy', 'test-shs'), [
            'directory_visible' => '1', 'show_phone' => '1', 'show_work' => '1',
        ])->assertSessionHasNoErrors();

        $me->refresh();
        $this->assertTrue($me->directory_visible);
        $this->assertTrue($me->shows('show_phone'));
        $this->assertFalse($me->shows('show_email'), 'unticked boxes are saved as off');
    }

    public function test_photos_are_private_and_follow_privacy_settings(): void
    {
        $me = $this->alumnus();
        $hidden = $this->alumnus(['profile_photo' => 'alumni/x/hidden.jpg']);
        Storage::disk('private')->put('alumni/x/hidden.jpg', 'img');
        $listed = $this->alumnus(['profile_photo' => 'alumni/x/listed.jpg', 'directory_visible' => true]);
        Storage::disk('private')->put('alumni/x/listed.jpg', 'img');

        $this->get(route('alumni.photo', ['test-shs', $listed]))->assertRedirect(); // must be logged in

        $this->loginAs($me);

        $this->post(route('alumni.profile.photo', 'test-shs'), [
            'photo' => UploadedFile::fake()->image('me.jpg', 300, 300),
        ])->assertSessionHasNoErrors();
        $me->refresh();
        Storage::disk('private')->assertExists($me->profile_photo);

        $this->get(route('alumni.photo', ['test-shs', $me]))->assertOk();
        $this->get(route('alumni.photo', ['test-shs', $listed]))->assertOk();
        $this->get(route('alumni.photo', ['test-shs', $hidden]))->assertNotFound();

        $old = $me->profile_photo;
        $this->delete(route('alumni.profile.photo.remove', 'test-shs'));
        Storage::disk('private')->assertMissing($old);
        $this->assertNull($me->fresh()->profile_photo);

        $this->post(route('alumni.profile.photo', 'test-shs'), [
            'photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('photo');
    }

    public function test_removal_request_hides_the_alumnus_and_flags_them_for_staff(): void
    {
        $me = $this->alumnus(['full_name' => 'Leaving Person', 'directory_visible' => true]);
        $this->loginAs($me);

        $this->post(route('alumni.profile.removal', 'test-shs'))->assertSessionHasNoErrors();
        $me->refresh();
        $this->assertNotNull($me->removal_requested_at);
        $this->assertFalse($me->directory_visible);

        $this->actingAs($this->admin)->get(route('admin.alumni.overview'))->assertSee('asked for their data to be removed');
        $this->actingAs($this->admin)->get(route('admin.alumni.directory.index', ['removal' => 1]))
            ->assertOk()->assertSee('Leaving Person')->assertSee('Asked for removal');
    }

    public function test_deleting_an_alumnus_removes_photo_and_closes_their_login(): void
    {
        $me = $this->alumnus(['profile_photo' => 'alumni/x/me.jpg']);
        Storage::disk('private')->put('alumni/x/me.jpg', 'img');
        $this->loginAs($me);
        $user = $me->fresh()->user;

        $this->actingAs($this->admin)->delete(route('admin.alumni.directory.destroy', $me))->assertRedirect();

        $this->assertModelMissing($me);
        Storage::disk('private')->assertMissing('alumni/x/me.jpg');
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_graduation_carries_the_house_over(): void
    {
        Queue::fake();
        $house = House::factory()->create(['school_id' => $this->school->id]);
        $student = Student::factory()->create(['school_id' => $this->school->id, 'house_id' => $house->id]);

        $alumni = app(AlumniService::class)->createFromGraduation($student, 2025);

        $this->assertSame($house->id, $alumni->house_id);
    }

    public function test_admin_sees_and_edits_the_richer_profile(): void
    {
        $a = $this->alumnus(['full_name' => 'Kofi Mensah']);
        AlumniEducation::create(['school_id' => $this->school->id, 'alumni_id' => $a->id,
            'institution' => 'University of Ghana', 'level' => 'master', 'end_year' => 2024]);

        $this->actingAs($this->admin)->put(route('admin.alumni.directory.update', $a), [
            'full_name' => 'Kofi Mensah', 'graduation_year' => 2020, 'status' => 'active',
            'employer' => 'Ecobank', 'current_occupation' => 'Analyst', 'industry' => 'Banking & Finance',
            'region_id' => $this->ashanti->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get(route('admin.alumni.directory.show', $a))
            ->assertOk()
            ->assertSee('Analyst at Ecobank')
            ->assertSee('Banking &amp; Finance', false)
            ->assertSee('University of Ghana');

        $this->actingAs($this->admin)->get(route('admin.alumni.directory.edit', $a))->assertOk()->assertSee('Ashanti');
        $this->actingAs($this->admin)->get(route('admin.alumni.overview'))->assertOk()->assertSee('Where alumni work');
    }

    public function test_profile_and_directory_pages_render(): void
    {
        $this->loginAs($this->alumnus());

        $this->get(route('alumni.profile', 'test-shs'))->assertOk()->assertSee('Privacy')->assertSee('Remove my data');
        $this->get(route('alumni.directory', 'test-shs'))->assertOk()->assertSee('Alumni Directory');
        $this->get(route('alumni.dashboard', 'test-shs'))->assertOk()->assertSee('Profile complete');
    }
}
