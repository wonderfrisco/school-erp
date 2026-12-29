<?php

namespace Tests\Feature;

use App\Jobs\SendAlumniWelcomeSmsJob;
use App\Models\Alumni;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\LoginCode;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\AlumniService;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FakeSmsService;
use Tests\TestCase;

class AlumniPortalTest extends TestCase
{
    use RefreshDatabase;

    protected School $school;
    protected User $admin;
    protected FakeSmsService $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);

        $this->sms = new FakeSmsService();
        $this->app->instance(SmsService::class, $this->sms);

        $this->school = School::factory()->create(['is_active' => true, 'slug' => 'test-shs', 'name' => 'Test SHS']);

        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
    }

    private function alumnus(array $attrs = []): Alumni
    {
        return Alumni::create(array_merge([
            'school_id'       => $this->school->id,
            'full_name'       => 'Kofi Mensah',
            'index_number'    => 'IDX1001',
            'graduation_year' => '2020',
            'phone_number'    => '0244000001',
            'status'          => 'active',
        ], $attrs));
    }

    private function graduatedStudent(array $attrs = []): Student
    {
        return Student::factory()->create(array_merge([
            'school_id'        => $this->school->id,
            'index_number'     => 'IDX2002',
            'date_of_birth'    => '2005-03-14',
            'is_active'        => false,
            'admission_status' => 'graduated',
        ], $attrs));
    }

    private function login(Alumni $alumni): void
    {
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => $alumni->index_number]);
        $this->post(route('alumni.verify.post', 'test-shs'), ['code' => $this->sms->lastCode()]);
    }

    // ── Graduation ───────────────────────────────────────────────

    public function test_graduation_turns_the_student_account_into_an_alumni_account(): void
    {
        Queue::fake();

        $student = Student::factory()->create(['school_id' => $this->school->id, 'contact' => '0244555666']);
        $user = User::factory()->create([
            'school_id' => $this->school->id, 'role' => 'student', 'password' => '2006-01-01',
        ]);
        $user->assignRole('student');
        $student->update(['user_id' => $user->id]);

        $this->actingAs($this->admin)->post(route('admin.admission.deactivate', $student), [
            'type' => 'graduate', 'graduation_year' => 2025,
        ])->assertRedirect();

        $alumni = Alumni::where('student_id', $student->id)->firstOrFail();
        $user->refresh();

        $this->assertSame($user->id, $alumni->user_id, 'the student account is reused');
        $this->assertSame('alumni', $user->role);
        $this->assertTrue($user->hasRole('alumni'));
        $this->assertFalse($user->hasRole('student'));
        $this->assertFalse(Hash::check('2006-01-01', $user->password), 'the date-of-birth password stops working');
        $this->assertNull($alumni->contact_verified_at, 'a phone copied from school records starts unconfirmed');
        $this->assertSame('graduation', $alumni->signup_source);

        Queue::assertPushed(SendAlumniWelcomeSmsJob::class, fn ($job) => $job->alumniId === $alumni->id);
    }

    public function test_graduation_creates_an_account_when_the_student_never_logged_in(): void
    {
        Queue::fake();
        $student = Student::factory()->create(['school_id' => $this->school->id]);

        $alumni = app(AlumniService::class)->createFromGraduation($student, 2025);

        $this->assertNotNull($alumni->user);
        $this->assertSame('alumni', $alumni->user->role);
        $this->assertStringEndsWith('@alumni.portal', $alumni->user->email);
    }

    public function test_welcome_sms_contains_the_portal_link(): void
    {
        $alumni = $this->alumnus();

        (new SendAlumniWelcomeSmsJob($alumni->id))->handle($this->sms);

        $this->assertSame('+233244000001', $this->sms->sent[0]['phone']);
        $this->assertStringContainsString(route('alumni.login', 'test-shs'), $this->sms->sent[0]['message']);
    }

    // ── Who may log in where ─────────────────────────────────────

    public function test_staff_login_rejects_student_and_alumni_accounts(): void
    {
        foreach (['student', 'alumni'] as $role) {
            User::factory()->create([
                'school_id' => $this->school->id, 'role' => $role,
                'email' => "{$role}@example.test", 'password' => 'secret-pass', 'is_active' => true,
            ]);

            $this->post(route('login.post'), ['login' => "{$role}@example.test", 'password' => 'secret-pass'])
                ->assertSessionHasErrors('login');
            $this->assertGuest('web');
        }
    }

    public function test_student_portal_turns_away_graduates(): void
    {
        $student = $this->graduatedStudent();
        $user = User::factory()->create(['school_id' => $this->school->id, 'role' => 'alumni']);
        $student->update(['user_id' => $user->id]);

        $this->post(route('student.login.post'), ['index_number' => 'IDX2002', 'date_of_birth' => '2005-03-14'])
            ->assertSessionHasErrors('index_number');
        $this->assertGuest('student_portal');
    }

    // ── SMS-code login ───────────────────────────────────────────

    public function test_alumnus_logs_in_with_an_sms_code(): void
    {
        $alumni = $this->alumnus();
        Event::create(['school_id' => $this->school->id, 'title' => 'Homecoming Day', 'event_date' => now()->addWeek(),
            'event_type' => 'other', 'audience' => 'alumni', 'created_by' => $this->admin->id]);
        Event::create(['school_id' => $this->school->id, 'title' => 'Staff Briefing', 'event_date' => now()->addWeek(),
            'event_type' => 'other', 'audience' => 'staff', 'created_by' => $this->admin->id]);
        Announcement::create(['school_id' => $this->school->id, 'title' => 'Dues are open', 'content' => 'Pay online.',
            'audience' => 'all', 'published_at' => now()->subDay(), 'created_by' => $this->admin->id]);

        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => 'idx1001'])
            ->assertRedirect(route('alumni.verify', 'test-shs'));

        $this->assertCount(1, $this->sms->sent);
        $this->assertSame('+233244000001', $this->sms->sent[0]['phone']);
        $this->assertTrue($this->sms->sent[0]['bypassQuietHours'], 'codes must go out even during quiet hours');

        $this->post(route('alumni.verify.post', 'test-shs'), ['code' => $this->sms->lastCode()])
            ->assertRedirect(route('alumni.dashboard', 'test-shs'));

        $this->assertAuthenticated('alumni_portal');
        $alumni->refresh();
        $this->assertNotNull($alumni->user_id, 'an account is created on first login');
        $this->assertNotNull($alumni->contact_verified_at, 'receiving the code confirms the phone');

        $this->get(route('alumni.dashboard', 'test-shs'))
            ->assertOk()
            ->assertSee('Welcome, Kofi')
            ->assertSee('Homecoming Day')
            ->assertDontSee('Staff Briefing')
            ->assertSee('Dues are open');
    }

    public function test_codes_are_stored_hashed(): void
    {
        $this->alumnus();
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => 'IDX1001']);

        $record = LoginCode::firstOrFail();
        $this->assertNotSame($this->sms->lastCode(), $record->code_hash);
        $this->assertTrue(Hash::check($this->sms->lastCode(), $record->code_hash));
    }

    public function test_unknown_index_number_gets_the_same_response_and_no_sms(): void
    {
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => 'NOPE999'])
            ->assertRedirect(route('alumni.verify', 'test-shs'));

        $this->assertCount(0, $this->sms->sent);

        $this->post(route('alumni.verify.post', 'test-shs'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest('alumni_portal');
    }

    public function test_a_code_burns_after_five_wrong_guesses(): void
    {
        $this->alumnus();
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => 'IDX1001']);
        $code  = $this->sms->lastCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('alumni.verify.post', 'test-shs'), ['code' => $wrong])->assertSessionHasErrors('code');
        }

        $this->post(route('alumni.verify.post', 'test-shs'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('alumni_portal');
    }

    public function test_codes_cannot_be_requested_more_than_once_a_minute(): void
    {
        $this->alumnus();
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => 'IDX1001']);
        $this->post(route('alumni.resend', 'test-shs'))->assertSessionHas('warning');
        $this->assertCount(1, $this->sms->sent);

        $this->travel(61)->seconds();
        $this->post(route('alumni.resend', 'test-shs'));
        $this->assertCount(2, $this->sms->sent);
    }

    public function test_expired_codes_are_rejected(): void
    {
        $this->alumnus();
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => 'IDX1001']);

        $this->travel(11)->minutes();
        $this->post(route('alumni.verify.post', 'test-shs'), ['code' => $this->sms->lastCode()])->assertSessionHasErrors('code');
        $this->assertGuest('alumni_portal');
    }

    public function test_inactive_alumni_cannot_log_in(): void
    {
        $this->alumnus(['status' => 'inactive']);
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => 'IDX1001']);

        $this->assertCount(0, $this->sms->sent);
    }

    public function test_alumni_of_one_school_cannot_use_another_schools_portal(): void
    {
        $other = School::factory()->create(['is_active' => true, 'slug' => 'other-shs']);
        $this->login($this->alumnus());
        $this->assertAuthenticated('alumni_portal');

        $this->get(route('alumni.dashboard', 'other-shs'))->assertRedirect(route('alumni.login', 'other-shs'));
        $this->assertGuest('alumni_portal');
    }

    public function test_portal_pages_render(): void
    {
        $this->get(route('alumni.login', 'test-shs'))->assertOk()->assertSee('Send me a code');
        $this->get(route('alumni.signup', 'test-shs'))->assertOk()->assertSee('Join the alumni network');
        $this->get(route('alumni.signup.pending', 'test-shs'))->assertOk();

        $this->alumnus();
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => 'IDX1001']);
        $this->get(route('alumni.verify', 'test-shs'))->assertOk()->assertSee('Enter your code');
        $this->post(route('alumni.verify.post', 'test-shs'), ['code' => $this->sms->lastCode()]);

        $this->get(route('alumni.profile', 'test-shs'))->assertOk()->assertSee('My Profile')->assertSee('0244000001');
        $this->actingAs($this->admin)->get(route('admin.alumni.overview'))->assertOk();
    }

    public function test_unknown_or_inactive_school_slug_is_404(): void
    {
        School::factory()->create(['is_active' => false, 'slug' => 'closed-shs']);

        $this->get(route('alumni.login', 'no-such-school'))->assertNotFound();
        $this->get(route('alumni.login', 'closed-shs'))->assertNotFound();
    }

    public function test_portal_requires_login(): void
    {
        $this->get(route('alumni.dashboard', 'test-shs'))->assertRedirect(route('alumni.login', 'test-shs'));
    }

    // ── Sign-up ──────────────────────────────────────────────────

    private function signup(array $overrides = []): void
    {
        $this->post(route('alumni.signup.post', 'test-shs'), array_merge([
            'full_name'       => 'Ama Owusu',
            'index_number'    => 'IDX2002',
            'graduation_year' => 2015,
            'date_of_birth'   => '2005-03-14',
            'phone_number'    => '0201234567',
            'email'           => 'ama@example.test',
            'consent'         => '1',
        ], $overrides))->assertRedirect(route('alumni.signup.verify', 'test-shs'));

        $this->post(route('alumni.signup.verify.post', 'test-shs'), ['code' => $this->sms->lastCode()]);
    }

    public function test_signup_matching_a_former_student_is_approved_automatically(): void
    {
        $student = $this->graduatedStudent();

        $this->signup();

        $this->assertAuthenticated('alumni_portal');
        $alumni = Alumni::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('active', $alumni->status);
        $this->assertSame('+233201234567', $alumni->phone_number);
        $this->assertNotNull($alumni->contact_verified_at);
        $this->assertNotNull($alumni->consent_at);
        $this->assertSame('alumni', $alumni->user->role);
    }

    public function test_signup_without_a_match_waits_for_approval(): void
    {
        Queue::fake();

        $this->signup(['index_number' => 'OLD1990', 'date_of_birth' => '1972-01-01', 'graduation_year' => 1990]);

        $this->assertGuest('alumni_portal');
        $pending = Alumni::pending()->where('index_number', 'OLD1990')->firstOrFail();
        $this->assertNull($pending->user_id);

        // Not counted or messaged until approved
        $this->actingAs($this->admin)->get(route('admin.alumni.directory.index'))->assertDontSee('Ama Owusu');
        $this->actingAs($this->admin)->get(route('admin.alumni.signups.index'))->assertOk()->assertSee('Ama Owusu');

        $this->actingAs($this->admin)->post(route('admin.alumni.signups.approve', $pending))->assertRedirect();

        $pending->refresh();
        $this->assertSame('active', $pending->status);
        $this->assertSame('+233201234567', $pending->phone_number);
        $this->assertNotNull($pending->contact_verified_at);
        $this->assertNotNull($pending->user_id);
        Queue::assertPushed(SendAlumniWelcomeSmsJob::class, fn ($job) => $job->approved);
    }

    public function test_pending_signup_for_an_existing_record_leaves_it_alone_until_approved(): void
    {
        Queue::fake();
        $existing = $this->alumnus(['index_number' => 'OLD1990', 'phone_number' => '0244000001']);

        $this->signup(['index_number' => 'OLD1990', 'date_of_birth' => '1972-01-01']);

        $this->assertSame('active', $existing->fresh()->status, 'the real record stays active while pending');
        $pending = Alumni::pending()->where('index_number', 'OLD1990')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.alumni.signups.approve', $pending));

        $this->assertModelMissing($pending);
        $existing->refresh();
        $this->assertSame('+233201234567', $existing->phone_number, 'approval merges into the existing record');
        $this->assertSame('Ama Owusu', $existing->full_name);
    }

    public function test_rejecting_a_signup_deletes_only_the_pending_row(): void
    {
        $existing = $this->alumnus(['index_number' => 'OLD1990']);
        $this->signup(['index_number' => 'OLD1990', 'date_of_birth' => '1972-01-01']);
        $pending = Alumni::pending()->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.alumni.signups.reject', $pending));

        $this->assertModelMissing($pending);
        $this->assertModelExists($existing);
    }

    public function test_signup_rejects_current_students_and_already_registered_alumni(): void
    {
        Student::factory()->create(['school_id' => $this->school->id, 'index_number' => 'CUR0001', 'is_active' => true]);
        $this->post(route('alumni.signup.post', 'test-shs'), [
            'full_name' => 'X', 'index_number' => 'CUR0001', 'graduation_year' => 2020,
            'date_of_birth' => '2005-01-01', 'phone_number' => '0201234567', 'consent' => '1',
        ])->assertSessionHasErrors('index_number');

        $user = User::factory()->create(['school_id' => $this->school->id, 'role' => 'alumni']);
        $this->alumnus(['index_number' => 'REG0001', 'user_id' => $user->id, 'contact_verified_at' => now()]);
        $this->post(route('alumni.signup.post', 'test-shs'), [
            'full_name' => 'X', 'index_number' => 'REG0001', 'graduation_year' => 2020,
            'date_of_birth' => '2005-01-01', 'phone_number' => '0201234567', 'consent' => '1',
        ])->assertSessionHasErrors('index_number');

        $this->assertCount(0, $this->sms->sent);
    }

    public function test_signup_requires_consent_and_a_valid_phone(): void
    {
        $this->post(route('alumni.signup.post', 'test-shs'), [
            'full_name' => 'X', 'index_number' => 'NEW0001', 'graduation_year' => 2020,
            'date_of_birth' => '2005-01-01', 'phone_number' => '12345',
        ])->assertSessionHasErrors(['consent']);

        $this->post(route('alumni.signup.post', 'test-shs'), [
            'full_name' => 'X', 'index_number' => 'NEW0001', 'graduation_year' => 2020,
            'date_of_birth' => '2005-01-01', 'phone_number' => '12345', 'consent' => '1',
        ])->assertSessionHasErrors(['phone_number']);
    }

    // ── Profile ──────────────────────────────────────────────────

    public function test_alumnus_updates_profile_and_confirms_a_new_phone(): void
    {
        $alumni = $this->alumnus();
        $this->login($alumni);

        $this->put(route('alumni.profile.update', 'test-shs'), [
            'email' => 'kofi@example.test', 'job_title' => 'Engineer', 'current_location' => 'Accra',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Engineer', $alumni->fresh()->current_occupation);

        $this->post(route('alumni.profile.phone', 'test-shs'), ['phone_number' => '0559998888'])->assertSessionHasNoErrors();
        $this->assertSame('+233559998888', end($this->sms->sent)['phone'], 'the code goes to the NEW number');
        $this->assertSame('0244000001', $alumni->fresh()->phone_number, 'nothing changes before confirmation');

        $this->post(route('alumni.profile.phone.confirm', 'test-shs'), ['code' => $this->sms->lastCode()])->assertSessionHasNoErrors();
        $this->assertSame('+233559998888', $alumni->fresh()->phone_number);
    }

    public function test_staff_editing_a_phone_clears_its_confirmation(): void
    {
        $alumni = $this->alumnus(['contact_verified_at' => now()]);

        $this->actingAs($this->admin)->put(route('admin.alumni.directory.update', $alumni), [
            'full_name' => 'Kofi Mensah', 'graduation_year' => 2020, 'status' => 'active', 'phone_number' => '0277777777',
        ])->assertRedirect();

        $this->assertNull($alumni->fresh()->contact_verified_at);
    }

    public function test_logout(): void
    {
        $this->login($this->alumnus());
        $this->post(route('alumni.logout', 'test-shs'))->assertRedirect(route('alumni.login', 'test-shs'));
        $this->assertGuest('alumni_portal');
    }

    public function test_signup_review_shows_checks_against_school_records(): void
    {
        $sid = $this->school->id;
        Student::factory()->create(['school_id' => $sid, 'index_number' => 'IDX777', 'full_name' => 'Kwabena Owusu Ansah', 'date_of_birth' => '1999-03-14', 'is_active' => false]);
        Alumni::create(['school_id' => $sid, 'full_name' => 'Yaw Ansah', 'index_number' => 'Y1', 'graduation_year' => '2017', 'status' => 'active', 'phone_number' => '0209876543']);
        $leader = Alumni::create(['school_id' => $sid, 'full_name' => 'Abena Mensah', 'index_number' => 'L1', 'graduation_year' => '2017', 'status' => 'active', 'phone_number' => '0244555111']);
        \App\Models\AlumniOfficer::create(['school_id' => $sid, 'alumni_id' => $leader->id, 'position' => 'Class prefect', 'graduation_year' => '2017']);

        $pending = Alumni::create(['school_id' => $sid, 'full_name' => 'Kwabena Ansah', 'index_number' => 'IDX777', 'graduation_year' => '2017',
            'status' => 'pending', 'signup_source' => 'self_signup',
            'signup_details' => ['full_name' => 'Kwabena Ansah', 'graduation_year' => '2017', 'date_of_birth' => '1999-03-15', 'phone_number' => '+233209876543']]);

        $page = $this->actingAs($this->admin)->get(route('admin.alumni.signups.index'))
            ->assertOk()
            ->assertSee('Check before approving')
            ->assertSee('Abena Mensah')->assertSee('0244555111');

        $texts = collect($page->viewData('checks')[$pending->id])->map(fn ($c) => $c[0].': '.$c[1]);
        $this->assertContains('good: School records have this index number for Kwabena Owusu Ansah.', $texts);
        $this->assertContains('warn: Date of birth on the school record is '.school_date('1999-03-14').'.', $texts);
        $this->assertTrue($texts->contains(fn ($t) => str_starts_with($t, "warn: This phone is already on Yaw Ansah's record")));
        $this->assertTrue($texts->contains(fn ($t) => str_contains($t, 'Similar names in the class of 2017: Yaw Ansah')));
        $this->assertSame(1, $page->viewData('stats')['waiting']);
    }
}
