<?php

namespace Tests\Feature;

use App\Jobs\SendPtaSmsBatchJob;
use App\Models\Guardian;
use App\Models\PtaMeeting;
use App\Models\PtaMeetingAttendance;
use App\Models\PtaMember;
use App\Models\PtaResolution;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\PtaMinutesWriter;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

/** PTA meeting check-in: search, gate check-in, QR invitations, self check-in, live stats, reminders and follow-up. */
class PtaSmartAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private SchoolClass $f1;

    private SchoolClass $f3;

    /** @var list<array{0: string, 1: string}> */
    private array $sms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true, 'name' => 'Labone SHS']);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
        $this->f1 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '1 Sci A', 'level_number' => 1, 'is_active' => true]);
        $this->f3 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '3 Arts B', 'level_number' => 3, 'is_active' => true]);
        $this->mock(SmsService::class, function ($m) {
            $m->shouldReceive('send')->andReturnUsing(function ($phone, $message) {
                $this->sms[] = [$phone, $message];

                return true;
            });
        });
    }

    private function parent(string $name, string $phone, string $child, SchoolClass $class): PtaMember
    {
        $u = User::factory()->create(['school_id' => $this->school->id, 'name' => $name, 'phone' => $phone, 'role' => 'parent', 'is_active' => true]);
        $s = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'full_name' => $child, 'class_id' => $class->id]);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'user_id' => $u->id, 'name' => $name,
            'phone_number' => $phone, 'relationship' => 'father', 'priority' => 'primary']);

        return PtaMember::create(['school_id' => $this->school->id, 'user_id' => $u->id, 'status' => 'active', 'role' => 'member', 'joined_at' => now()]);
    }

    private function meeting(array $attrs = []): PtaMeeting
    {
        $this->actingAs($this->admin)->post(route('admin.pta.meetings.store'), $attrs + [
            'title' => 'Term 2 PTA', 'type' => 'general', 'meeting_date' => today()->toDateString(), 'start_time' => now()->subMinutes(30)->format('H:i'),
            'end_time' => now()->addHours(2)->format('H:i'), 'venue' => 'Assembly hall', 'agenda' => "Opening prayer\nLevy for dormitory",
        ]);

        return PtaMeeting::latest('id')->firstOrFail();
    }

    private function row(PtaMeeting $m, PtaMember $member): PtaMeetingAttendance
    {
        return PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $member->id)->firstOrFail();
    }

    public function test_find_a_parent_by_child_phone_digits_or_code(): void
    {
        $kofi = $this->parent('Mr Mensah', '0208124934/0244138342', 'KOFI MENSAH', $this->f1);
        $this->parent('Mrs Owusu', '0501112222', 'AMA OWUSU', $this->f3);
        $m = $this->meeting();
        $this->assertSame(['Opening prayer', 'Levy for dormitory'], $m->agendaItems());
        $code = $this->row($m, $kofi)->token;
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{8}$/', $code);

        $find = fn (array $q) => $this->getJson(route('admin.pta.meetings.attendance.data', [$m] + $q))->assertOk()->json();
        $this->assertSame('Mr Mensah', $find(['q' => 'kofi'])['rows'][0]['name']);
        $this->assertSame(1, $find(['q' => '8342'])['total']);            // second number on a messy record
        $this->assertSame(1, $find(['q' => $code])['total']);
        $this->assertSame(1, $find(['level' => 3])['total']);
        $this->assertSame(1, $find(['class_id' => $this->f1->id])['total']);

        $r = $find(['q' => 'kofi'])['rows'][0];
        $this->assertSame('1 Sci A', $r['children'][0]['class']);
        $this->assertSame('0208124934', $r['phone']);
    }

    public function test_gate_check_in_by_tap_and_by_code_counts_toward_quorum(): void
    {
        $a = $this->parent('Mr A', '0244000001', 'KID A', $this->f1);
        $b = $this->parent('Mr B', '0244000002', 'KID B', $this->f3);
        $m = $this->meeting();

        $res = $this->postJson(route('admin.pta.meetings.attendance.check-in', [$m, $this->row($m, $a)]))->assertOk()->json();
        $this->assertSame('checked_in', $res['status']);
        $this->assertSame(1, $res['stats']['present']);
        $this->assertSame('ongoing', $m->fresh()->status);           // first check-in on the day starts it

        $byCode = $this->postJson(route('admin.pta.meetings.attendance.code', $m), ['code' => url('/pta/i/'.$this->row($m, $b)->token)])->assertOk()->json();
        $this->assertSame('Mr B', $byCode['row']['name']);
        $this->assertSame('qr', $this->row($m, $b)->check_in_method);
        $this->assertSame('already', $this->postJson(route('admin.pta.meetings.attendance.code', $m), ['code' => $this->row($m, $b)->token])->json('status'));
        $this->postJson(route('admin.pta.meetings.attendance.code', $m), ['code' => 'NOPE2345'])->assertNotFound();

        $stats = $this->getJson(route('admin.pta.meetings.attendance.stats', $m))->assertOk()->json();
        $this->assertTrue($stats['quorum_met']);                        // 30% of 2 = 1 needed
        $this->assertSame(['Form 1', 'Form 3'], array_column($stats['by_level'], 'label'));
        $this->assertSame(2, array_sum(array_column($stats['arrivals'], 'n')));

        $this->deleteJson(route('admin.pta.meetings.attendance.undo', [$m, $this->row($m, $a)]))->assertOk();
        $this->assertFalse($this->row($m, $a)->attended);
    }

    public function test_bulk_marks_the_filter_across_pages_and_can_be_undone(): void
    {
        foreach (range(1, 3) as $i) {
            $this->parent("Form one $i", "024400010$i", "KID $i", $this->f1);
        }
        $this->parent('Form three', '0244000200', 'KID X', $this->f3);
        $m = $this->meeting();

        $res = $this->postJson(route('admin.pta.meetings.attendance.bulk', $m), ['present' => 1, 'level' => 1])->assertOk()->json();
        $this->assertSame([3, 3], [$res['changed'], $res['stats']['present']]);
        $this->postJson(route('admin.pta.meetings.attendance.bulk-undo', $m))->assertOk();
        $this->assertSame(0, $m->attendances()->where('attended', true)->count());
    }

    public function test_offline_check_ins_sync_later(): void
    {
        $a = $this->parent('Mr A', '0244000001', 'KID A', $this->f1);
        $m = $this->meeting();
        $this->postJson(route('admin.pta.meetings.attendance.sync', $m), ['ids' => [$this->row($m, $a)->id]])->assertOk()->assertJson(['synced' => 1]);
        $this->assertTrue($this->row($m, $a)->attended);
    }

    public function test_invitation_page_rsvp_pass_and_staff_check_in(): void
    {
        $a = $this->parent('Mr A', '0244000001', 'KWAME ASANTE', $this->f1);
        $m = $this->meeting(['meeting_date' => today()->addDays(3)->toDateString()]);
        $token = $this->row($m, $a)->token;
        auth()->logout();

        $this->get(route('pta.invite', $token))->assertOk()->assertSee('Mr A')->assertSee('Kwame Asante')
            ->assertSee('Your entry pass')->assertSee($token)->assertSee('<svg', false)->assertSee('Levy for dormitory')->assertDontSee('Staff: check this parent in');
        $this->post(route('pta.invite.rsvp', $token), ['response' => 'yes'])->assertSessionHas('success');
        $this->assertSame('yes', $this->row($m, $a)->rsvp_status);
        $this->get(route('pta.invite', 'ZZZZ9999'))->assertNotFound();

        // Staff who open the pass (e.g. scanning it with the phone camera) can check the parent in.
        $this->actingAs($this->admin)->get(route('pta.invite', $token))->assertSee('Staff: check this parent in');
        $this->post(route('admin.pta.meetings.attendance.code', $m), ['code' => $token])->assertSessionHas('success');
        $this->assertTrue($this->row($m, $a)->attended);
    }

    public function test_self_check_in_from_the_venue_poster(): void
    {
        $a = $this->parent('Mr A', '0208124934/0244138342', 'KID A', $this->f1);
        $m = $this->meeting();
        $this->get(route('admin.pta.meetings.poster', $m))->assertOk()->assertSee('<svg', false);
        $venue = $m->fresh()->checkin_token;
        auth()->logout();

        // An unknown number gets the same reply and no SMS.
        $this->get(route('pta.venue', $venue))->assertOk()->assertSee('Check yourself in');
        $this->post(route('pta.venue.send', $venue), ['phone' => '0209999999'])->assertSessionHas('success');
        $this->assertSame([], $this->sms);
        $this->post(route('pta.venue.restart', $venue));

        $this->post(route('pta.venue.send', $venue), ['phone' => '024 413 8342'])->assertSessionHas('success');
        $this->assertCount(1, $this->sms);
        preg_match('/\b(\d{6})\b/', $this->sms[0][1], $code);
        $this->post(route('pta.venue.verify', $venue), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('pta.venue.verify', $venue), ['code' => $code[1]])->assertRedirect(route('pta.invite', $this->row($m, $a)->token));
        $this->assertSame('self', $this->row($m, $a)->check_in_method);
    }

    public function test_im_here_needs_the_poster_scan_first(): void
    {
        $a = $this->parent('Mr A', '0244000001', 'KID A', $this->f1);
        $m = $this->meeting();
        $token = $this->row($m, $a)->token;
        $venue = $m->ensureCheckinToken();
        auth()->logout();

        $this->post(route('pta.invite.here', $token))->assertSessionHas('error');
        $this->get(route('pta.venue', $venue));
        $this->get(route('pta.invite', $token))->assertSee('I’m here');
        $this->post(route('pta.invite.here', $token))->assertSessionHas('success');
        $this->assertSame('self', $this->row($m, $a)->check_in_method);
    }

    public function test_scheduled_reminders_go_once_per_stage_with_a_personal_link(): void
    {
        $a = $this->parent('Mr A', '0244000001', 'KID A', $this->f1);
        $no = $this->parent('Mr No', '0244000002', 'KID B', $this->f1);
        $m = $this->meeting(['meeting_date' => today()->addDays(2)->toDateString(), 'start_time' => '10:00', 'end_time' => '12:00']);
        $this->assertTrue($m->auto_reminders);
        $this->row($m, $no)->update(['rsvp_status' => 'no']);
        $this->travelTo(today()->setTime(10, 0));

        Bus::fake([SendPtaSmsBatchJob::class]);
        $this->artisan('pta:meeting-reminders')->assertSuccessful();
        $this->artisan('pta:meeting-reminders')->assertSuccessful();
        Bus::assertDispatchedTimes(SendPtaSmsBatchJob::class, 1);
        Bus::assertDispatched(SendPtaSmsBatchJob::class, fn ($j) => count($j->items) === 1
            && str_contains($j->items[0][1], 'in 2 days') && str_contains($j->items[0][1], '/pta/i/'.$this->row($m, $a)->token));
        $this->assertSame(['2d'], $m->fresh()->reminders_sent);
    }

    public function test_pta_texts_go_out_in_plain_characters(): void
    {
        $this->parent('Mr A', '0244000001', 'KID A', $this->f1);
        $m = $this->meeting(['meeting_date' => today()->addDays(3)->toDateString(), 'start_time' => '14:00', 'end_time' => '16:00']);
        $this->assertSame('14:00 – 16:00', $m->timeRange());           // pages keep the nicer dash

        $this->sms = [];
        app(\App\Services\PtaService::class)->sendMeetingReminder($m, $this->school);
        $text = $this->sms[0][1];
        $this->assertStringContainsString('14:00 - 16:00', $text);     // the SMS gets a plain one
        $this->assertSame('gsm', \App\Support\SmsText::analyse($text)['encoding']);
    }

    public function test_absent_members_get_a_follow_up_with_their_minutes_link(): void
    {
        $came = $this->parent('Mr Came', '0244000001', 'KID A', $this->f1);
        $missed = $this->parent('Mr Missed', '0244000002', 'KID B', $this->f1);
        $m = $this->meeting();
        $this->row($m, $came)->update(['attended' => true]);
        $m->update(['status' => 'completed', 'minutes' => 'The levy was agreed.']);
        PtaResolution::create(['meeting_id' => $m->id, 'description' => 'Pay GHS 50 levy', 'votes_yes' => 10, 'votes_no' => 1, 'result' => 'passed']);

        $this->get(route('admin.pta.meetings.show', $m))->assertOk()->assertSee('Follow up absentees')->assertSee('Pay GHS 50 levy');
        Bus::fake([SendPtaSmsBatchJob::class]);
        $this->post(route('admin.pta.meetings.follow-up', $m), ['message' => 'We missed you.'])->assertSessionHas('success');
        $token = $this->row($m, $missed)->token;
        Bus::assertDispatched(SendPtaSmsBatchJob::class, fn ($j) => count($j->items) === 1 && str_ends_with($j->items[0][1], '/pta/i/'.$token));

        auth()->logout();
        $this->get(route('pta.invite', $token))->assertOk()->assertSee('Decisions taken')->assertSee('Pay GHS 50 levy')->assertSee('The levy was agreed.');
    }

    public function test_ai_drafts_minutes_and_absentee_summary(): void
    {
        config(['services.anthropic.key' => 'test-key']);
        $this->parent('Mr A', '0244000001', 'KID A', $this->f1);
        $m = $this->meeting();
        $writer = \Mockery::mock(PtaMinutesWriter::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $writer->shouldReceive('callModel')->andReturnUsing(fn ($system, $prompt) => [
            'text' => str_starts_with($system, 'You draft the minutes') && str_contains($prompt, 'Levy for dormitory') ? 'MEETING DETAILS ...' : 'We missed you.',
            'note' => 'Fill in [closing time].',
        ]);
        $this->app->instance(PtaMinutesWriter::class, $writer);

        $this->postJson(route('admin.pta.meetings.ai', $m), ['action' => 'minutes', 'notes' => 'levy agreed'])->assertOk()->assertJson(['text' => 'MEETING DETAILS ...']);
        $this->postJson(route('admin.pta.meetings.ai', $m), ['action' => 'summary', 'language' => 'twi'])->assertOk()->assertJson(['text' => 'We missed you.']);
    }

    public function test_members_who_join_later_are_added_with_a_code(): void
    {
        $this->parent('Mr A', '0244000001', 'KID A', $this->f1);
        $m = $this->meeting(['meeting_date' => today()->addDay()->toDateString()]);
        $late = $this->parent('Mr Late', '0244000009', 'KID L', $this->f1);

        $this->get(route('admin.pta.meetings.show', $m))->assertOk();
        $this->assertNotNull($this->row($m, $late)->token);
    }
}
