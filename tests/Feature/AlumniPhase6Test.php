<?php

namespace Tests\Feature;

use App\Jobs\SendAlumniBulkSmsJob;
use App\Models\Alumni;
use App\Models\AlumniCampaign;
use App\Models\AlumniDonation;
use App\Models\AlumniEducation;
use App\Models\AlumniProject;
use App\Models\AlumniSmsOptOut;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Models\Vote;
use App\Models\VoteCandidate;
use App\Models\VotePosition;
use App\Models\VoteResult;
use App\Services\AlumniCampaignService;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FakeSmsService;
use Tests\TestCase;

/** Alumni Phase 6: campaigns and opt-outs, import, merge, analytics, settings, elections. */
class AlumniPhase6Test extends TestCase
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

        $this->school = School::factory()->create(['is_active' => true, 'slug' => 'test-shs']);
        $this->admin  = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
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
            'status'          => 'active',
        ], $attrs));
    }

    private function loginAlumni(Alumni $alumni): void
    {
        $this->app['auth']->shouldUse('web');
        $this->post(route('alumni.login.post', 'test-shs'), ['index_number' => $alumni->index_number]);
        $this->post(route('alumni.verify.post', 'test-shs'), ['code' => $this->sms->lastCode()]);
        $this->assertAuthenticated('alumni_portal');
    }

    private function csv(string $body): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'alm').'.csv';
        file_put_contents($path, $body);

        return new UploadedFile($path, 'alumni.csv', 'text/csv', null, true);
    }

    // ── Campaigns and opt-outs ───────────────────────────────────

    public function test_campaign_skips_opted_out_numbers_and_is_recorded(): void
    {
        Queue::fake();
        $a = $this->alumnus();
        $b = $this->alumnus();
        AlumniSmsOptOut::create(['school_id' => $this->school->id, 'phone' => '+233'.substr($b->phone_number, 1), 'source' => 'staff']);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.alumni.communication.send'), ['message' => 'Homecoming is on Saturday at the school.'])
            ->assertSessionHasNoErrors();

        $campaign = AlumniCampaign::sole();
        $this->assertSame(1, $campaign->recipients);
        $this->assertSame('All alumni', $campaign->audience);

        Queue::assertPushed(SendAlumniBulkSmsJob::class, function ($job) use ($campaign, $b) {
            return $job->campaignId === $campaign->id
                && count($job->phones) === 1
                && ! in_array('+233'.substr($b->phone_number, 1), $job->phones, true);
        });
    }

    public function test_job_updates_campaign_delivery_count(): void
    {
        $campaign = AlumniCampaign::create([
            'school_id' => $this->school->id, 'audience' => 'All alumni', 'message' => 'Hello there',
            'recipients' => 2, 'segments' => 1, 'estimated_cost' => 0.06, 'status' => 'queued', 'sent_by' => $this->admin->id,
        ]);

        (new SendAlumniBulkSmsJob($this->school->id, ['+233244000001', '+233244000002'], 'Hello there', $campaign->id))
            ->handle(app(SmsService::class));

        $campaign->refresh();
        $this->assertSame('sent', $campaign->status);
        $this->assertNotNull($campaign->sent_count);
        $this->assertNotNull($campaign->finished_at);
    }

    public function test_segment_count(): void
    {
        $this->assertSame(1, AlumniCampaignService::segments(str_repeat('a', 160)));
        $this->assertSame(2, AlumniCampaignService::segments(str_repeat('a', 161)));
        $this->assertSame(1, AlumniCampaignService::segments(str_repeat('é', 70)));
        $this->assertSame(2, AlumniCampaignService::segments(str_repeat('₵', 71)));
    }

    public function test_staff_add_and_remove_opt_out(): void
    {
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.alumni.communication.opt-outs.store'), ['phone' => '0244111222'])
            ->assertSessionHasNoErrors();
        $optOut = AlumniSmsOptOut::sole();

        $this->get(route('admin.alumni.communication.index'))->assertOk()->assertSee('Sent messages', false);

        $this->delete(route('admin.alumni.communication.opt-outs.destroy', $optOut))->assertRedirect();
        $this->assertSame(0, AlumniSmsOptOut::count());
    }

    public function test_alumnus_turns_sms_off_and_on_from_portal(): void
    {
        $me = $this->alumnus();
        $this->loginAlumni($me);

        $this->put(route('alumni.profile.sms', 'test-shs'), [])->assertRedirect();
        $this->assertTrue(app(AlumniCampaignService::class)->isOptedOut($me->fresh()));

        $this->put(route('alumni.profile.sms', 'test-shs'), ['receive_sms' => 1])->assertRedirect();
        $this->assertFalse(app(AlumniCampaignService::class)->isOptedOut($me->fresh()));
    }

    // ── Import ───────────────────────────────────────────────────

    public function test_import_template_downloads(): void
    {
        $this->actingAs($this->admin, 'web')->get(route('admin.alumni.import.template'))->assertOk();
        $this->get(route('admin.alumni.import.index'))->assertOk();
    }

    public function test_import_creates_valid_rows_and_skips_duplicates_and_bad_rows(): void
    {
        $this->alumnus(['index_number' => 'OLD001']);

        $file = $this->csv(implode("\n", [
            'Full name,Index number,Graduation year,Programme,Phone,Email',
            'Kofi Mensah,NEW001,2009,General Science,0244123456,kofi@example.com',
            'Ama Owusu,OLD001,2010,Business,0244123457,',
            'Yaw Boateng,NEW001,2011,Arts,0244123458,',
            ',NEW002,2012,Arts,,',
            'Esi Ansah,NEW003,1800,Arts,,',
        ]));

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.alumni.import.store'), ['file' => $file])
            ->assertSessionHasNoErrors();

        $kofi = Alumni::where('index_number', 'NEW001')->sole();
        $this->assertSame('Kofi Mensah', $kofi->full_name);
        $this->assertSame(Alumni::SOURCE_IMPORT, $kofi->signup_source);
        $this->assertSame('active', $kofi->status);
        $this->assertSame(2, Alumni::count());   // OLD001 + NEW001
    }

    // ── Merge ────────────────────────────────────────────────────

    public function test_merge_moves_history_and_fills_blanks(): void
    {
        $keep = $this->alumnus(['email' => null, 'employer' => 'Old Firm']);
        $dup  = $this->alumnus(['email' => 'dup@example.com', 'employer' => 'New Firm']);

        AlumniEducation::create(['school_id' => $this->school->id, 'alumni_id' => $dup->id, 'institution' => 'KNUST', 'level' => 'degree']);
        $project = AlumniProject::create(['school_id' => $this->school->id, 'title' => 'Lab', 'target_amount' => 100, 'status' => 'active']);
        $donation = AlumniDonation::create([
            'school_id' => $this->school->id, 'alumni_project_id' => $project->id, 'alumni_id' => $dup->id,
            'amount' => 20, 'method' => 'cash', 'status' => 'paid',
        ]);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.alumni.directory.merge.preview', [$keep, 'other' => $dup->index_number]))
            ->assertOk();

        $this->post(route('admin.alumni.directory.merge', [$keep, $dup]))
            ->assertRedirect(route('admin.alumni.directory.show', $keep));

        $keep->refresh();
        $this->assertNull(Alumni::find($dup->id));
        $this->assertSame('dup@example.com', $keep->email);
        $this->assertSame('Old Firm', $keep->employer);
        $this->assertSame($keep->id, $donation->fresh()->alumni_id);
        $this->assertSame(1, AlumniEducation::where('alumni_id', $keep->id)->count());
    }

    public function test_cannot_merge_record_into_itself(): void
    {
        $a = $this->alumnus();
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.alumni.directory.merge', [$a, $a]))
            ->assertStatus(422);
    }

    // ── Analytics, settings, export audit ────────────────────────

    public function test_analytics_page_renders(): void
    {
        $this->alumnus(['graduation_year' => '2015']);
        $this->alumnus(['graduation_year' => '2018']);

        $this->actingAs($this->admin, 'web')->get(route('admin.alumni.analytics'))->assertOk()->assertSee('2018');
    }

    public function test_settings_page_saves_sms_price(): void
    {
        $this->actingAs($this->admin, 'web')->get(route('admin.alumni.settings'))->assertOk();

        $this->put(route('admin.alumni.association.settings'), ['alumni_sms_price' => '0.05'])
            ->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(0.05, app(AlumniCampaignService::class)->pricePerSms($this->school->fresh()), 0.0001);
    }

    public function test_directory_export_is_audited(): void
    {
        $this->alumnus();
        $this->actingAs($this->admin, 'web')->get(route('admin.alumni.directory.export.excel'))->assertOk();

        $this->assertTrue(AuditLog::withoutGlobalScopes()->where('action', 'alumni.exported')->exists());
    }

    // ── Elections ────────────────────────────────────────────────

    private function election(array $attrs = []): array
    {
        $vote = Vote::create(array_merge([
            'school_id' => $this->school->id, 'name' => 'Association executives', 'eligible_voters' => 'alumni',
            'is_open' => true, 'opened_at' => now(), 'created_by' => $this->admin->id,
        ], $attrs));
        $position = VotePosition::create(['school_id' => $this->school->id, 'vote_id' => $vote->id, 'name' => 'President']);
        $students = Student::factory()->count(2)->create(['school_id' => $this->school->id]);
        $candidates = $students->map(fn ($s) => VoteCandidate::create([
            'school_id' => $this->school->id, 'vote_position_id' => $position->id, 'student_id' => $s->id,
        ]));

        return [$vote, $position, $candidates];
    }

    public function test_alumnus_votes_once_per_position(): void
    {
        [$vote, $position, $candidates] = $this->election();
        $me = $this->alumnus();
        $this->loginAlumni($me);

        $this->get(route('alumni.elections', 'test-shs'))->assertOk()->assertSee('Association executives');
        $this->get(route('alumni.elections.show', ['test-shs', $vote]))->assertOk();

        $this->post(route('alumni.elections.cast', ['test-shs', $vote]), ['votes' => [$position->id => $candidates[0]->id]])->assertRedirect();
        $this->post(route('alumni.elections.cast', ['test-shs', $vote]), ['votes' => [$position->id => $candidates[1]->id]])->assertRedirect();

        $this->assertSame(1, VoteResult::count());
        $this->assertSame($candidates[0]->id, VoteResult::sole()->vote_candidate_id);
    }

    public function test_student_elections_and_unpublished_results_are_hidden(): void
    {
        [$studentVote] = $this->election(['eligible_voters' => 'student', 'name' => 'SRC']);
        [$alumniVote] = $this->election();
        $this->loginAlumni($this->alumnus());

        $this->get(route('alumni.elections.show', ['test-shs', $studentVote]))->assertNotFound();
        $this->get(route('alumni.elections.results', ['test-shs', $alumniVote]))->assertNotFound();

        $alumniVote->update(['is_open' => false, 'closed_at' => now(), 'published_at' => now()]);
        $this->get(route('alumni.elections.results', ['test-shs', $alumniVote]))->assertOk();
    }

    public function test_communication_page_shows_reach_spend_and_delivery(): void
    {
        $this->actingAs($this->admin, 'web');
        $this->alumnus();
        $blocked = $this->alumnus();
        $this->alumnus();
        $this->alumnus(['phone_number' => null]);
        $this->alumnus(['graduation_year' => '2018']);
        $this->alumnus(['graduation_year' => '2018']);
        app(AlumniCampaignService::class)->optOut($this->school->id, $blocked->phone_number, 'staff');

        $base = ['school_id' => $this->school->id, 'audience' => 'All alumni', 'sent_by' => $this->admin->id];
        AlumniCampaign::create($base + ['message' => 'Homecoming is on Saturday.', 'recipients' => 10, 'segments' => 2, 'estimated_cost' => 0.60, 'sent_count' => 9, 'status' => 'sent']);
        AlumniCampaign::create($base + ['message' => 'Dues are now due.', 'recipients' => 3, 'segments' => 1, 'estimated_cost' => 0.09, 'status' => 'queued']);

        $page = $this->get(route('admin.alumni.communication.index', ['year' => '2018']))
            ->assertOk()->assertSee('90% delivered')->assertSee('Sending…')->assertSee('Homecoming is on Saturday.');

        $stats = $page->viewData('stats');
        $this->assertSame(6, $stats['active']);
        $this->assertSame(4, $stats['numbers']);
        $this->assertSame(1, $stats['no_phone']);
        $this->assertSame(1, $stats['opted_out']);
        $this->assertSame(67, $stats['reach_pct']);
        $this->assertSame(2, $stats['month_msgs']);
        $this->assertSame(23, $stats['month_sms']);
        $this->assertSame(90, $stats['delivered']);
        $this->assertSame(1, $stats['queued']);
        $this->assertSame('2018', $page->viewData('selectedYear'));

        $y2015 = $page->viewData('reach')->firstWhere('year', '2015');
        $this->assertSame([4, 2, 1, 1, 50], [$y2015['active'], $y2015['numbers'], $y2015['no_phone'], $y2015['opted_out'], $y2015['pct']]);
    }

    public function test_import_page_shows_result_gaps_sources_and_history(): void
    {
        $this->alumnus(['index_number' => 'OLD001', 'graduation_year' => '2008', 'signup_source' => Alumni::SOURCE_GRADUATION]);
        $this->alumnus(['graduation_year' => '2012', 'signup_source' => Alumni::SOURCE_MANUAL]);

        $file = $this->csv(implode("\n", [
            'Full name,Index number,Graduation year,Phone',
            'Kofi Mensah,NEW001,2010,0244123456',
            'Ama Owusu,OLD001,2008,',
            ',NEW002,2011,',
        ]));

        $this->actingAs($this->admin, 'web')
            ->followingRedirects()
            ->post(route('admin.alumni.import.store'), ['file' => $file])
            ->assertOk()
            ->assertSee('1 alumnus added, some rows need fixing')
            ->assertSee('Row 4')->assertSee('Name is missing.')
            ->assertSee('Show the 1 row already on record', false);

        $page = $this->get(route('admin.alumni.import.index'))->assertOk()->assertDontSee('some rows need fixing');
        $this->assertSame([2009, 2011], $page->viewData('gaps')->all());
        $this->assertSame(1, $page->viewData('importStats')['total']);
        $this->assertSame(1, $page->viewData('importStats')['phone']);
        $this->assertSame(1, $page->viewData('sources')->firstWhere('key', Alumni::SOURCE_IMPORT)['count']);
        $this->assertSame(3, $page->viewData('total'));
        $this->assertCount(1, $page->viewData('history'));
        $page->assertSee('+1');
    }

    public function test_settings_page_shows_checklist_portal_links_and_usage(): void
    {
        $this->alumnus(['last_login_at' => now()->subDays(3)]);
        $this->alumnus(['last_login_at' => now()->subDays(60)]);
        $this->alumnus();
        $this->alumnus(['status' => Alumni::STATUS_PENDING]);
        $this->school->setSetting('alumni_association_name', 'Old Students Association');

        $page = $this->actingAs($this->admin, 'web')->get(route('admin.alumni.settings'))
            ->assertOk()
            ->assertSee('Online payment is off')
            ->assertSee(route('alumni.login', 'test-shs'))
            ->assertSee(route('alumni.signup', 'test-shs'))
            ->assertSee('Save payment account')->assertSee('Save messaging');

        $this->assertSame(['active' => 3, 'signed_in' => 2, 'recent' => 1, 'pending' => 1, 'numbers' => 3], $page->viewData('portal'));
        $done = collect($page->viewData('checks'))->pluck('done', 'title');
        $this->assertTrue($done['Name the association']);
        $this->assertFalse($done['Take dues and gifts online']);
        $this->assertTrue($done['Welcome new alumni by SMS']);
        $this->assertFalse($done['Set your SMS rate']);

        $this->put(route('admin.alumni.association.settings'), ['alumni_sms_price' => '0.04'])->assertSessionHasNoErrors();
        $this->assertTrue(collect($this->get(route('admin.alumni.settings'))->viewData('checks'))->pluck('done', 'title')['Set your SMS rate']);
    }

    public function test_analytics_figures_money_by_year_and_year_rows(): void
    {
        $a = $this->alumnus(['graduation_year' => '2018', 'contact_verified_at' => now(), 'last_login_at' => now()->subMonth()]);
        $this->alumnus(['graduation_year' => '2018', 'phone_number' => null]);
        $this->alumnus(['graduation_year' => '2020', 'country' => 'Canada']);
        $project = AlumniProject::create(['school_id' => $this->school->id, 'title' => 'Lab', 'target_amount' => 100, 'status' => 'active']);
        $year = (int) now()->format('Y');
        foreach ([[$year, 300], [$year - 1, 200], [$year - 9, 50]] as [$y, $amt]) {
            AlumniDonation::create(['school_id' => $this->school->id, 'alumni_project_id' => $project->id, 'alumni_id' => $a->id,
                'amount' => $amt, 'method' => 'cash', 'status' => 'success', 'paid_at' => "{$y}-03-01"]);
        }

        $page = $this->actingAs($this->admin, 'web')->get(route('admin.alumni.analytics'))->assertOk()->assertSee('+50% on last year');

        $stats = $page->viewData('stats');
        $this->assertSame(3, $stats['total']);
        $this->assertSame(1, $stats['confirmed']);
        $this->assertSame(1, $stats['active']);
        $this->assertSame(1, $stats['abroad']);
        $this->assertEquals(300, $stats['raised_now']);
        $this->assertEquals(550, $stats['raised_all']);   // older years still count in the total
        $this->assertCount(6, $page->viewData('money'));
        $this->assertCount(12, $page->viewData('growth'));
        $this->assertSame(3, $page->viewData('growth')->last()['total']);

        $y2018 = $page->viewData('yearGroups')->firstWhere('year', '2018');
        $this->assertSame([2, 50, 50, 50], [$y2018['members'], $y2018['phones'], $y2018['verified'], $y2018['recent']]);
        $this->assertEquals(550, $y2018['given']);
    }
}
