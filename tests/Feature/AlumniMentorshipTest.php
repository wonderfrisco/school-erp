<?php

namespace Tests\Feature;

use App\Jobs\SendAlumniBulkSmsJob;
use App\Models\Alumni;
use App\Models\AlumniMentor;
use App\Models\AlumniOpportunity;
use App\Models\MentorshipRequest;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FakeSmsService;
use Tests\TestCase;

/** Alumni Phase 5: mentoring for students, and opportunities. */
class AlumniMentorshipTest extends TestCase
{
    use RefreshDatabase;

    protected School $school;
    protected User $admin;
    protected User $teacher;
    protected FakeSmsService $sms;
    protected Student $student;
    protected User $studentUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);

        $this->sms = new FakeSmsService();
        $this->app->instance(SmsService::class, $this->sms);

        $this->school = School::factory()->create(['is_active' => true, 'slug' => 'test-shs']);
        $this->admin  = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
        $this->teacher = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->teacher->assignRole('class_teacher');

        $this->studentUser = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->studentUser->assignRole('student');
        $this->student = Student::factory()->create([
            'school_id' => $this->school->id, 'user_id' => $this->studentUser->id,
            'full_name' => 'Abena Serwaa Mensah', 'contact' => '0209999999',
        ]);
    }

    private function alumnus(array $attrs = []): Alumni
    {
        static $n = 0;
        $n++;

        return Alumni::create(array_merge([
            'school_id'       => $this->school->id,
            'full_name'       => "Person {$n}",
            'index_number'    => "IDX{$n}",
            'graduation_year' => '2015',
            'phone_number'    => '02440000'.str_pad((string) $n, 2, '0', STR_PAD_LEFT),
            'email'           => "person{$n}@example.com",
            'status'          => 'active',
        ], $attrs));
    }

    private function mentor(array $attrs = [], array $alumniAttrs = []): AlumniMentor
    {
        $alumni = $this->alumnus($alumniAttrs);

        return AlumniMentor::create(array_merge([
            'school_id'   => $this->school->id,
            'alumni_id'   => $alumni->id,
            'fields'      => ['Engineering'],
            'headline'    => 'Civil engineer',
            'max_mentees' => 2,
            'share_email' => true,
            'share_phone' => false,
            'status'      => 'approved',
        ], $attrs));
    }

    private function loginAlumni(Alumni $alumni): void
    {
        // actingAs(..., 'student_portal') switches the default guard; put it back.
        $this->app['auth']->shouldUse('web');
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => $alumni->index_number]);
        $this->post(route('alumni.verify.post', 'test-shs'), ['code' => $this->sms->lastCode()]);
        $this->assertAuthenticated('alumni_portal');
    }

    private function asStudent(): static
    {
        return $this->actingAs($this->studentUser, 'student_portal');
    }

    private function message(): string
    {
        return 'I am in SHS 2 science and want to study engineering. Please help me choose.';
    }

    // ── Mentor sign-up and approval ──────────────────────────────

    public function test_alumnus_offers_to_mentor_and_needs_approval(): void
    {
        $me = $this->alumnus();
        $this->loginAlumni($me);

        $this->get(route('alumni.mentoring', 'test-shs'))->assertOk()->assertSee('Become a mentor');

        $this->put(route('alumni.mentoring.save', 'test-shs'), [
            'fields' => ['Not a real field'], 'headline' => 'x', 'max_mentees' => 3, 'share_email' => 1,
        ])->assertSessionHasErrors('fields.0');

        $this->put(route('alumni.mentoring.save', 'test-shs'), [
            'fields' => ['Engineering', 'Education'], 'headline' => 'Engineer at a Tema firm', 'max_mentees' => 3,
            'share_email' => 1, 'is_accepting' => 1,
        ])->assertSessionHasNoErrors();

        $mentor = AlumniMentor::firstOrFail();
        $this->assertSame('pending', $mentor->status);

        // Not visible to students until approved.
        $this->asStudent()->get(route('student.mentors'))->assertOk()->assertDontSee('Engineer at a Tema firm');

        $this->actingAs($this->admin, 'web')->post(route('admin.alumni.mentorship.review', $mentor), ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->asStudent()->get(route('student.mentors'))->assertSee('Engineer at a Tema firm');
    }

    public function test_editing_public_content_sends_mentor_back_for_review(): void
    {
        $mentor = $this->mentor();
        $this->loginAlumni($mentor->alumni);

        $base = ['fields' => ['Engineering'], 'headline' => 'Civil engineer', 'max_mentees' => 5, 'share_email' => 1, 'is_accepting' => 1];

        $this->put(route('alumni.mentoring.save', 'test-shs'), $base);            // only capacity changed
        $this->assertSame('approved', $mentor->fresh()->status);

        $this->put(route('alumni.mentoring.save', 'test-shs'), ['headline' => 'Call me on WhatsApp'] + $base);
        $this->assertSame('pending', $mentor->fresh()->status);
    }

    public function test_mentor_must_share_a_way_to_be_reached(): void
    {
        $me = $this->alumnus(['email' => null]);
        $this->loginAlumni($me);

        $this->put(route('alumni.mentoring.save', 'test-shs'), [
            'fields' => ['Engineering'], 'headline' => 'Engineer', 'max_mentees' => 3, 'share_email' => 1,
        ])->assertSessionHasErrors('share_email');
    }

    public function test_reject_needs_reason_and_suspend_ends_open_mentoring(): void
    {
        $pending = $this->mentor(['status' => 'pending']);
        $this->actingAs($this->admin, 'web')->post(route('admin.alumni.mentorship.review', $pending), ['status' => 'rejected'])->assertSessionHasErrors('note');

        $mentor = $this->mentor();
        $open   = MentorshipRequest::create(['school_id' => $this->school->id, 'alumni_mentor_id' => $mentor->id, 'student_id' => $this->student->id, 'topic' => 'Engineering', 'message' => 'x', 'status' => 'pending']);
        $active = MentorshipRequest::create(['school_id' => $this->school->id, 'alumni_mentor_id' => $mentor->id, 'student_id' => $this->student->id, 'topic' => 'Engineering', 'message' => 'x', 'status' => 'accepted']);

        $this->actingAs($this->admin, 'web')->post(route('admin.alumni.mentorship.review', $mentor), ['status' => 'suspended']);

        $this->assertSame('cancelled', $open->fresh()->status);
        $this->assertSame('closed', $active->fresh()->status);
        $this->asStudent()->get(route('student.mentors'))->assertDontSee('Civil engineer');
    }

    public function test_admin_mentorship_hub_filters_and_flags_stale_requests(): void
    {
        $this->mentor(['status' => 'pending', 'headline' => 'Nurse educator', 'fields' => ['Healthcare']]);
        $this->mentor(['status' => 'pending', 'headline' => 'Bridge builder', 'fields' => ['Engineering']]);
        $approved = $this->mentor(['headline' => 'Road engineer']);
        $req = MentorshipRequest::create(['school_id' => $this->school->id, 'alumni_mentor_id' => $approved->id,
            'student_id' => $this->student->id, 'topic' => 'Engineering courses', 'message' => $this->message(), 'status' => 'pending']);
        $req->created_at = now()->subDays(10);
        $req->save();

        $this->actingAs($this->admin, 'web');
        $this->get(route('admin.alumni.mentorship.index'))->assertOk()
            ->assertSee('Review 2 mentors')->assertSee('Needs attention')->assertSee('No reply for 7+ days')->assertSee('Fields covered');
        $this->get(route('admin.alumni.mentorship.index', ['field' => 'Healthcare']))->assertOk()
            ->assertSee('Nurse educator')->assertDontSee('Bridge builder');
        $this->get(route('admin.alumni.mentorship.index', ['q' => 'Bridge']))->assertOk()
            ->assertSee('Bridge builder')->assertDontSee('Nurse educator');
        $this->get(route('admin.alumni.mentorship.index', ['req' => 'stale']))->assertOk()
            ->assertSee('Engineering courses')->assertSee('No reply in 10 days');
    }

    public function test_admin_pages_and_permissions(): void
    {
        $this->mentor(['status' => 'pending']);

        $this->actingAs($this->admin, 'web')->get(route('admin.alumni.mentorship.index'))->assertOk()->assertSee('Civil engineer');
        $this->actingAs($this->admin, 'web')->get(route('admin.alumni.opportunities.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.alumni.opportunities.create'))->assertOk();

        $this->actingAs($this->teacher, 'web')->get(route('admin.alumni.mentorship.index'))->assertForbidden();
        $this->actingAs($this->teacher, 'web')->get(route('admin.alumni.opportunities.index'))->assertForbidden();
    }

    // ── Requests ─────────────────────────────────────────────────

    public function test_student_requests_mentor_who_is_texted_and_accepts(): void
    {
        Queue::fake();
        $mentor = $this->mentor();

        $this->asStudent()->post(route('student.mentors.request', $mentor), ['topic' => 'Engineering', 'message' => 'too short'])
            ->assertSessionHasErrors('message');
        $this->asStudent()->post(route('student.mentors.request', $mentor), ['topic' => 'Engineering', 'message' => $this->message()])
            ->assertSessionHasNoErrors();

        Queue::assertPushed(SendAlumniBulkSmsJob::class, fn ($job) => $job->phones === [\App\Support\PhoneNumber::normalizeGhana($mentor->alumni->phone_number)]);

        $request = MentorshipRequest::firstOrFail();

        // Contact is hidden until accepted.
        $this->asStudent()->get(route('student.mentors'))->assertSee('Waiting for the mentor')->assertDontSee($mentor->alumni->email);

        // The mentor sees first name and class, never the student's phone or full name.
        $this->loginAlumni($mentor->alumni);
        $this->get(route('alumni.mentoring', 'test-shs'))
            ->assertOk()
            ->assertSee('Abena')
            ->assertDontSee('Serwaa Mensah')
            ->assertDontSee('0209999999');

        $this->post(route('alumni.mentoring.respond', ['test-shs', $request]), ['decision' => 'accept', 'reply' => 'Happy to help!'])->assertSessionHasNoErrors();
        $this->assertSame('accepted', $request->fresh()->status);

        $this->asStudent()->get(route('student.mentors'))->assertSee($mentor->alumni->email)->assertSee('Happy to help!');
    }

    public function test_request_limits(): void
    {
        Queue::fake();
        $full = $this->mentor(['max_mentees' => 1]);
        MentorshipRequest::create(['school_id' => $this->school->id, 'alumni_mentor_id' => $full->id, 'student_id' => Student::factory()->create(['school_id' => $this->school->id])->id, 'topic' => 'x', 'message' => 'x', 'status' => 'accepted']);

        $this->asStudent()->post(route('student.mentors.request', $full), ['topic' => 'Engineering', 'message' => $this->message()])->assertSessionHasErrors('mentor');

        $notAccepting = $this->mentor(['is_accepting' => false]);
        $this->asStudent()->post(route('student.mentors.request', $notAccepting), ['topic' => 'Engineering', 'message' => $this->message()])->assertSessionHasErrors('mentor');

        $one = $this->mentor();
        $this->asStudent()->post(route('student.mentors.request', $one), ['topic' => 'Engineering', 'message' => $this->message()])->assertSessionHasNoErrors();
        $this->asStudent()->post(route('student.mentors.request', $one), ['topic' => 'Engineering', 'message' => $this->message()])->assertSessionHasErrors('mentor');

        $this->asStudent()->post(route('student.mentors.request', $this->mentor()), ['topic' => 'Engineering', 'message' => $this->message()])->assertSessionHasNoErrors();
        $this->asStudent()->post(route('student.mentors.request', $this->mentor()), ['topic' => 'Engineering', 'message' => $this->message()])->assertSessionHasNoErrors();
        $this->asStudent()->post(route('student.mentors.request', $this->mentor()), ['topic' => 'Engineering', 'message' => $this->message()])
            ->assertSessionHasErrors('mentor');   // a 4th open request
    }

    public function test_mentor_cannot_answer_someone_elses_request_and_student_can_cancel(): void
    {
        $mentor = $this->mentor();
        $other  = $this->mentor();
        $request = MentorshipRequest::create(['school_id' => $this->school->id, 'alumni_mentor_id' => $mentor->id, 'student_id' => $this->student->id, 'topic' => 'x', 'message' => 'x', 'status' => 'pending']);

        $this->loginAlumni($other->alumni);
        $this->post(route('alumni.mentoring.respond', ['test-shs', $request]), ['decision' => 'accept'])->assertNotFound();

        $this->asStudent()->post(route('student.mentors.cancel', $request));
        $this->assertSame('cancelled', $request->fresh()->status);

        $someoneElse = MentorshipRequest::create(['school_id' => $this->school->id, 'alumni_mentor_id' => $mentor->id, 'student_id' => Student::factory()->create(['school_id' => $this->school->id])->id, 'topic' => 'x', 'message' => 'x', 'status' => 'pending']);
        $this->asStudent()->post(route('student.mentors.cancel', $someoneElse))->assertForbidden();
    }

    public function test_admin_can_end_a_mentorship(): void
    {
        $mentor = $this->mentor();
        $request = MentorshipRequest::create(['school_id' => $this->school->id, 'alumni_mentor_id' => $mentor->id, 'student_id' => $this->student->id, 'topic' => 'x', 'message' => 'x', 'status' => 'accepted']);

        $this->actingAs($this->admin, 'web')->post(route('admin.alumni.mentorship.requests.close', $request));

        $this->assertSame('closed', $request->fresh()->status);
        $this->assertSame($this->admin->id, $request->fresh()->closed_by);
    }

    // ── Opportunities ────────────────────────────────────────────

    private function opportunityData(array $overrides = []): array
    {
        return array_merge([
            'type' => 'internship', 'title' => 'Summer internship', 'organisation' => 'Ghana Water',
            'description' => 'Eight weeks in the lab.', 'audience' => 'both', 'deadline' => today()->addMonth()->toDateString(),
        ], $overrides);
    }

    public function test_alumni_post_is_reviewed_before_students_see_it(): void
    {
        $me = $this->alumnus();
        $this->loginAlumni($me);

        $this->post(route('alumni.opportunities.store', 'test-shs'), $this->opportunityData(['apply_url' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('apply_url');
        $this->post(route('alumni.opportunities.store', 'test-shs'), $this->opportunityData())->assertSessionHasNoErrors();

        $o = AlumniOpportunity::firstOrFail();
        $this->assertSame('pending', $o->status);
        $this->assertSame($me->id, $o->alumni_id);

        $this->asStudent()->get(route('student.opportunities'))->assertOk()->assertDontSee('Summer internship');

        $this->actingAs($this->admin, 'web')->post(route('admin.alumni.opportunities.review', $o), ['status' => 'rejected'])->assertSessionHasErrors('note');
        $this->actingAs($this->admin, 'web')->post(route('admin.alumni.opportunities.review', $o), ['status' => 'approved'])->assertSessionHasNoErrors();

        $this->asStudent()->get(route('student.opportunities'))->assertSee('Summer internship')->assertSee('Ghana Water');
    }

    public function test_audience_and_deadline_filter_what_students_see(): void
    {
        $base = ['school_id' => $this->school->id, 'organisation' => 'Org', 'description' => 'd', 'status' => 'approved'];
        AlumniOpportunity::create($base + ['type' => 'job', 'title' => 'Alumni only job', 'audience' => 'alumni']);
        AlumniOpportunity::create($base + ['type' => 'scholarship', 'title' => 'Old scholarship', 'audience' => 'both', 'deadline' => today()->subDay()]);
        AlumniOpportunity::create($base + ['type' => 'scholarship', 'title' => 'Open scholarship', 'audience' => 'students']);

        $this->asStudent()->get(route('student.opportunities'))
            ->assertSee('Open scholarship')->assertDontSee('Alumni only job')->assertDontSee('Old scholarship');
        $this->asStudent()->get(route('student.opportunities', ['type' => 'job']))->assertDontSee('Open scholarship');

        $this->loginAlumni($this->alumnus());
        $this->get(route('alumni.opportunities', 'test-shs'))->assertSee('Alumni only job')->assertDontSee('Open scholarship');
    }

    public function test_staff_post_goes_live_and_alumni_can_only_remove_their_own(): void
    {
        $this->actingAs($this->admin, 'web')->post(route('admin.alumni.opportunities.store'), $this->opportunityData(['title' => 'Staff post']))->assertRedirect();
        $staff = AlumniOpportunity::firstOrFail();
        $this->assertSame('approved', $staff->status);

        $this->loginAlumni($this->alumnus());
        $this->delete(route('alumni.opportunities.destroy', ['test-shs', $staff]))->assertNotFound();
        $this->assertDatabaseHas('alumni_opportunities', ['id' => $staff->id]);
    }

    public function test_admin_opportunity_board_tabs_filters_and_closing_soon(): void
    {
        $this->actingAs($this->admin, 'web');
        $base = ['school_id' => $this->school->id, 'organisation' => 'Org', 'description' => 'd', 'audience' => 'both'];
        AlumniOpportunity::create($base + ['type' => 'job', 'title' => 'Closing job', 'status' => 'approved', 'deadline' => today()->addDays(3)]);
        AlumniOpportunity::create($base + ['type' => 'scholarship', 'title' => 'Later scholarship', 'status' => 'approved', 'deadline' => today()->addDays(60)]);
        AlumniOpportunity::create($base + ['type' => 'job', 'title' => 'Expired job', 'status' => 'approved', 'deadline' => today()->subDay()]);
        AlumniOpportunity::create($base + ['type' => 'internship', 'title' => 'Waiting internship', 'status' => 'pending', 'alumni_id' => $this->alumnus()->id]);

        $page = $this->get(route('admin.alumni.opportunities.index'))->assertOk()->assertSee('Waiting internship')->assertDontSee('Later scholarship');
        $this->assertSame(2, $page->viewData('stats')['live']);
        $this->assertSame(1, $page->viewData('stats')['closing']);
        $this->assertSame(['Closing job'], $page->viewData('closingSoon')->pluck('title')->all());

        $this->get(route('admin.alumni.opportunities.index', ['status' => 'approved']))
            ->assertSeeInOrder(['Closing job', 'Later scholarship'])->assertDontSee('Expired job');
        $this->get(route('admin.alumni.opportunities.index', ['status' => 'expired']))
            ->assertSee('Expired job')->assertDontSee('Later scholarship');
        $this->get(route('admin.alumni.opportunities.index', ['status' => 'approved', 'type' => 'scholarship']))
            ->assertSee('Later scholarship')->assertDontSee('Expired job')->assertDontSee('Waiting internship');
        $this->get(route('admin.alumni.opportunities.index', ['status' => 'approved', 'q' => 'later']))
            ->assertSee('Later scholarship')->assertDontSee('Waiting internship');

        $this->get(route('admin.alumni.opportunities.edit', AlumniOpportunity::where('title', 'Closing job')->first()))
            ->assertOk()->assertSee('Edit opportunity')->assertSee('Closing job');
    }
}
