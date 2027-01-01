<?php

namespace Tests\Feature;

use App\Jobs\SendPtaSmsBatchJob;
use App\Models\Guardian;
use App\Models\House;
use App\Models\PtaMeeting;
use App\Models\PtaMeetingAttendance;
use App\Models\PtaMember;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

/** PTA meetings for chosen groups of parents, quorum settings, guest-list changes and walk-ins. */
class PtaMeetingAudienceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private SchoolClass $f1;

    private SchoolClass $f2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true]);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
        $this->f1 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '1 Sci A', 'level_number' => 1, 'is_active' => true]);
        $this->f2 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '2 Arts B', 'level_number' => 2, 'is_active' => true]);
    }

    private function parent(string $name, SchoolClass $class, string $status = 'Day', string $role = 'member', ?int $house = null): PtaMember
    {
        static $n = 0;
        $phone = '02440000'.str_pad((string) ++$n, 2, '0', STR_PAD_LEFT);
        $u = User::factory()->create(['school_id' => $this->school->id, 'name' => $name, 'phone' => $phone, 'role' => 'parent', 'is_active' => true]);
        $s = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'full_name' => 'Child of '.$name,
            'class_id' => $class->id, 'status' => $status, 'house_id' => $house]);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'user_id' => $u->id, 'name' => $name,
            'phone_number' => $phone, 'relationship' => 'father', 'priority' => 'primary']);

        return PtaMember::create(['school_id' => $this->school->id, 'user_id' => $u->id, 'status' => 'active', 'role' => $role, 'joined_at' => now()]);
    }

    private function schedule(array $audience, array $attrs = []): PtaMeeting
    {
        $this->actingAs($this->admin)->post(route('admin.pta.meetings.store'), $attrs + [
            'title' => 'Form 1 day parents', 'type' => 'emergency', 'meeting_date' => today()->addDays(3)->toDateString(),
            'start_time' => '14:00', 'end_time' => '16:00', 'audience' => $audience, 'auto_reminders' => 0,
        ])->assertRedirect();

        return PtaMeeting::latest('id')->firstOrFail();
    }

    private function invited(PtaMeeting $m): array
    {
        return PtaMeetingAttendance::where('meeting_id', $m->id)->pluck('member_id')->sort()->values()->all();
    }

    public function test_a_meeting_invites_only_the_groups_picked(): void
    {
        $dayF1 = $this->parent('Day F1', $this->f1, 'Day');
        $this->parent('Boarder F1', $this->f1, 'Boarding');
        $this->parent('Day F2', $this->f2, 'Day');
        $chair = $this->parent('Chair', $this->f2, 'Boarding', 'chairman');

        // live count while picking: Form 1 + Day = parents of Form 1 day students
        $preview = $this->actingAs($this->admin)->getJson(route('admin.pta.meetings.audience-preview', [
            'audience' => ['mode' => 'groups', 'levels' => [1], 'status' => ['Day']],
        ]))->assertOk()->json();
        $this->assertSame(1, $preview['parents']);
        $this->assertSame(1, $preview['textable']);
        $this->assertSame('Form 1 · Day students', $preview['label']);

        $m = $this->schedule(['mode' => 'groups', 'levels' => [1], 'status' => ['Day'], 'members' => [$chair->id]]);
        $this->assertSame([$dayF1->id, $chair->id], $this->invited($m));       // named parents always come too
        $this->assertSame(['levels' => [1], 'status' => ['Day'], 'members' => [$chair->id]], $m->audience);
        $this->actingAs($this->admin)->get(route('admin.pta.meetings.show', $m))->assertOk()
            ->assertSee('Form 1 · Day students · + 1 named parent');

        // officers only (the Executive default) and "everyone"
        $exec = $this->schedule(['mode' => 'groups', 'officers' => 1], ['type' => 'executive']);
        $this->assertSame([$chair->id], $this->invited($exec));
        $all = $this->schedule(['mode' => 'all'], ['type' => 'general']);
        $this->assertCount(4, $this->invited($all));
        $this->assertNull($all->audience);

        // groups nobody matches are refused
        $this->actingAs($this->admin)->post(route('admin.pta.meetings.store'), [
            'title' => 'Nobody', 'type' => 'general', 'meeting_date' => today()->addDay()->toDateString(), 'start_time' => '10:00',
            'audience' => ['mode' => 'groups', 'levels' => [3]],
        ])->assertSessionHasErrors('audience');
    }

    public function test_quorum_is_fifty_percent_by_default_and_set_in_pta_settings(): void
    {
        foreach (range(1, 4) as $i) {
            $this->parent("F1 $i", $this->f1);
        }
        foreach (range(1, 6) as $i) {
            $this->parent("F2 $i", $this->f2);
        }

        $f1 = $this->schedule(['mode' => 'groups', 'levels' => [1]]);
        $this->assertSame(50, $f1->quorum_percentage);
        $stats = $this->getJson(route('admin.pta.meetings.attendance.stats', $f1))->json();
        $this->assertSame(4, $stats['active']);                 // counted from the 4 Form 1 parents invited
        $this->assertSame('invited', $stats['quorum_of']);
        $this->assertSame(2, $stats['quorum_needed']);

        // a General meeting for one form counts every member by default…
        $gen = $this->schedule(['mode' => 'groups', 'levels' => [1]], ['type' => 'general']);
        $this->assertSame(10, $this->getJson(route('admin.pta.meetings.attendance.stats', $gen))->json('active'));

        // …until the settings say to count the parents invited, and the quorum changes for upcoming meetings
        $this->get(route('admin.pta.settings'))->assertOk()->assertSee('Count quorum from');
        $this->put(route('admin.pta.settings.save'), ['quorum_percent' => 75, 'quorum_base' => 'invited', 'auto_reminders' => 0, 'apply_upcoming' => 1])
            ->assertSessionHas('success');
        $s = $this->getJson(route('admin.pta.meetings.attendance.stats', $gen))->json();
        $this->assertSame(4, $s['active']);
        $this->assertSame(75, $s['quorum_pct']);
        $this->assertSame(3, $s['quorum_needed']);
        $this->assertSame(75, $this->schedule(['mode' => 'all'])->quorum_percentage);
        $this->assertFalse(PtaMeeting::latest('id')->first()->auto_reminders);

        // completing the meeting checks quorum against the same count
        $this->assertSame(75, $f1->fresh()->quorum_percentage);         // moved with "use for upcoming meetings"
        PtaMeetingAttendance::where('meeting_id', $f1->id)->limit(2)->update(['attended' => true]);
        $this->put(route('admin.pta.meetings.update', $f1), ['title' => $f1->title, 'status' => 'completed']);
        $this->assertFalse($f1->fresh()->quorum_met);                   // 2 of 4 is short of 75%
        PtaMeetingAttendance::where('meeting_id', $f1->id)->where('attended', false)->limit(1)->update(['attended' => true]);
        $this->put(route('admin.pta.meetings.update', $f1), ['title' => $f1->title, 'status' => 'completed']);
        $this->assertTrue($f1->fresh()->quorum_met);                    // 3 of 4
    }

    public function test_changing_the_guest_list_adds_removes_and_texts_only_the_new_parents(): void
    {
        Bus::fake([SendPtaSmsBatchJob::class]);
        $a = $this->parent('F1 checked in', $this->f1);
        $b = $this->parent('F1 replied', $this->f1);
        $c = $this->parent('F2 new', $this->f2);
        $m = $this->schedule(['mode' => 'groups', 'levels' => [1]]);
        PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $a->id)->update(['attended' => true]);
        PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $b->id)->update(['rsvp_status' => 'yes']);

        $diff = $this->getJson(route('admin.pta.meetings.audience-preview', ['meeting' => $m->id, 'audience' => ['mode' => 'groups', 'levels' => [2]]]))->json('diff');
        $this->assertSame(['add' => 1, 'remove' => 1, 'keep_replied' => 1], $diff);

        $this->put(route('admin.pta.meetings.audience', $m), ['audience' => ['mode' => 'groups', 'levels' => [2]], 'notify' => 1])
            ->assertSessionHas('success');
        $this->assertSame([$a->id, $c->id], $this->invited($m));    // checked-in parents stay
        Bus::assertDispatched(SendPtaSmsBatchJob::class, fn ($job) => count($job->items) === 1
            && $job->items[0][2] === PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $c->id)->value('id'));

        // new matching students join the list on their own
        $late = $this->parent('F2 late joiner', $this->f2);
        $this->get(route('admin.pta.meetings.show', $m))->assertOk();
        $this->assertContains($late->id, $this->invited($m));
    }

    public function test_a_parent_who_was_not_invited_can_walk_in(): void
    {
        $this->parent('Invited One', $this->f1);
        $this->parent('Invited Two', $this->f1);
        $out = $this->parent('Kwame Walkin', $this->f2);
        $m = $this->schedule(['mode' => 'groups', 'levels' => [1]], ['meeting_date' => today()->toDateString(), 'start_time' => now()->subMinutes(20)->format('H:i'), 'end_time' => now()->addHour()->format('H:i')]);

        $this->assertSame(0, $this->getJson(route('admin.pta.meetings.attendance.data', [$m, 'q' => 'Kwame']))->json('total'));
        $found = $this->getJson(route('admin.pta.meetings.attendance.outsiders', [$m, 'q' => 'Kwame']))->assertOk()->json('members');
        $this->assertSame($out->id, $found[0]['id']);
        $this->assertSame('Child of Kwame Walkin', $found[0]['children'][0]['name']);

        $res = $this->postJson(route('admin.pta.meetings.attendance.walk-in', $m), ['member_id' => $out->id])->assertOk()->json();
        $this->assertTrue($res['row']['attended']);
        $this->assertTrue($res['row']['walk_in']);
        $this->assertSame(1, $res['stats']['walk_ins']);
        $this->assertSame(2, $res['stats']['active']);                 // walk-ins don't raise the quorum bar
        $this->assertSame('walk_in', PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $out->id)->value('source'));

        // and they stay when the guest list is changed
        $this->put(route('admin.pta.meetings.audience', $m), ['audience' => ['mode' => 'groups', 'levels' => [1]]]);
        $this->assertContains($out->id, $this->invited($m));
    }

    public function test_parents_only_see_and_answer_meetings_they_are_invited_to(): void
    {
        $f1 = $this->parent('Form one parent', $this->f1);
        $f2 = $this->parent('Form two parent', $this->f2);
        $m = $this->schedule(['mode' => 'groups', 'levels' => [1]]);

        $this->actingAs(User::find($f2->user_id), 'parent_portal');
        $this->get(route('parent.pta'))->assertOk()->assertDontSee('Form 1 day parents');
        $this->post(route('parent.pta.rsvp'), ['meeting_id' => $m->id, 'response' => 'yes'])->assertSessionHas('error');
        $this->assertFalse(PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $f2->id)->exists());

        $this->actingAs(User::find($f1->user_id), 'parent_portal');
        $this->get(route('parent.pta'))->assertOk()->assertSee('Form 1 day parents');
        $this->post(route('parent.pta.rsvp'), ['meeting_id' => $m->id, 'response' => 'yes'])->assertSessionHas('success');
    }

    public function test_houses_and_owing_combine_with_forms(): void
    {
        $red = House::create(['school_id' => $this->school->id, 'name' => 'Red House']);
        $inRed = $this->parent('Red F1', $this->f1, 'Day', 'member', $red->id);
        $this->parent('No house F1', $this->f1);
        $m = $this->schedule(['mode' => 'groups', 'levels' => [1], 'houses' => [$red->id]]);
        $this->assertSame([$inRed->id], $this->invited($m));

        $preview = $this->getJson(route('admin.pta.meetings.audience-preview', ['audience' => ['mode' => 'groups', 'houses' => [$red->id]]]))->json();
        $this->assertStringContainsString('no house', implode(' ', $preview['gaps']));
        $this->assertSame('Red House', $preview['label']);
    }

    public function test_invitation_and_reply_options_in_pta_settings(): void
    {
        Bus::fake([SendPtaSmsBatchJob::class]);
        $p = $this->parent('Opt parent', $this->f1);
        $m = $this->schedule(['mode' => 'all'], ['agenda' => "Headmaster's report"]);
        $token = PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $p->id)->value('token');

        // on by default: agenda, Maybe, entry pass, expected turnout
        $this->get(route('pta.invite', $token))->assertOk()->assertSee('Headmaster')->assertSee('Maybe')->assertSee('Your entry pass');
        $this->actingAs($this->admin)->get(route('admin.pta.meetings.show', $m))->assertSee('Expected');

        $this->put(route('admin.pta.settings.save'), ['quorum_percent' => 50, 'quorum_base' => 'general_all',
            'show_agenda' => 0, 'allow_maybe' => 0, 'show_pass' => 0, 'portal_replies' => 0, 'show_forecast' => 0, 'text_added' => 1])->assertSessionHas('success');
        $this->get(route('admin.pta.settings'))->assertOk()->assertSee('Invitations &amp; replies', false);

        $this->get(route('admin.pta.meetings.show', $m))->assertOk()->assertDontSee('>Expected<', false);
        auth()->logout();
        $this->get(route('pta.invite', $token))->assertOk()->assertDontSee('Headmaster')->assertDontSee('Your entry pass')->assertDontSee('value="maybe"', false);
        $this->post(route('pta.invite.rsvp', $token), ['response' => 'maybe'])->assertSessionHasErrors('response');
        $this->post(route('pta.invite.rsvp', $token), ['response' => 'yes'])->assertSessionHas('success');

        $this->actingAs(User::find($p->user_id), 'parent_portal');
        $this->get(route('parent.pta'))->assertOk()->assertSee('Open your invitation to reply');
        $this->post(route('parent.pta.rsvp'), ['meeting_id' => $m->id, 'response' => 'no'])->assertSessionHas('error');
        $this->assertSame('yes', PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $p->id)->value('rsvp_status'));

        // reminder texts don't promise an entry pass
        app(\App\Services\PtaService::class)->sendMeetingReminder($m->fresh(), $this->school->fresh());
        Bus::assertDispatched(SendPtaSmsBatchJob::class, fn ($job) => str_contains($job->items[0][1], 'Details: ') && ! str_contains($job->items[0][1], 'entry pass'));
    }

    private function edit(PtaMeeting $m, array $changes = [])
    {
        return $this->actingAs($this->admin)->put(route('admin.pta.meetings.details', $m), $changes + [
            'title' => $m->title, 'type' => $m->type, 'meeting_date' => $m->meeting_date->toDateString(),
            'start_time' => substr($m->start_time, 0, 5), 'end_time' => $m->end_time ? substr($m->end_time, 0, 5) : null,
            'venue' => $m->venue, 'agenda' => implode("\n", $m->agendaItems()), 'quorum_percentage' => $m->quorum_percentage,
            'auto_reminders' => (int) $m->auto_reminders,
            'audience' => $m->audience === null ? ['mode' => 'all'] : ['mode' => 'groups'] + $m->audience,
        ]);
    }

    public function test_a_scheduled_meeting_can_be_edited_and_keeps_replies_and_codes(): void
    {
        Bus::fake([SendPtaSmsBatchJob::class]);
        $a = $this->parent('Said yes', $this->f1);
        $b = $this->parent('Said maybe', $this->f1);
        $c = $this->parent('Form 2', $this->f2);
        $m = $this->schedule(['mode' => 'groups', 'levels' => [1]], ['venue' => 'Assembly hall']);
        PtaMeetingAttendance::ensureTokens($m->id);
        PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $a->id)->update(['rsvp_status' => 'yes']);
        PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $b->id)->update(['rsvp_status' => 'maybe']);
        $m->update(['reminders_sent' => ['7d']]);
        $tokens = PtaMeetingAttendance::where('meeting_id', $m->id)->pluck('token', 'member_id')->all();

        // nothing changed → nothing logged
        $this->edit($m->fresh())->assertSessionHas('success', 'Nothing was changed.');
        $this->assertNull($m->fresh()->edit_log);

        // the title alone: no text, replies kept
        $this->edit($m->fresh(), ['title' => 'Form 1 day parents meeting'])->assertSessionHas('success');
        Bus::assertNotDispatched(SendPtaSmsBatchJob::class);
        $this->assertSame(['7d'], $m->fresh()->reminders_sent);

        // a new date and venue: reminders restart and the list is texted
        $newDate = today()->addDays(5);
        $this->edit($m->fresh(), ['meeting_date' => $newDate->toDateString(), 'venue' => 'Dining hall', 'notify' => 1])
            ->assertSessionHas('success');
        $fresh = $m->fresh();
        $this->assertSame('Dining hall', $fresh->venue);
        $this->assertSame([], $fresh->reminders_sent);
        $this->assertSame($tokens, PtaMeetingAttendance::where('meeting_id', $m->id)->pluck('token', 'member_id')->all());
        $this->assertSame('yes', PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $a->id)->value('rsvp_status'));
        Bus::assertDispatched(SendPtaSmsBatchJob::class, fn ($job) => count($job->items) === 2
            && str_starts_with($job->items[0][1], "PTA MEETING CHANGED\nForm 1 day parents meeting\nNow: ".$newDate->format('D d M Y'))
            && str_contains($job->items[0][1], 'at Dining hall'));

        // asking again: yes and maybe go back to "no reply"
        $this->edit($fresh, ['start_time' => '15:00', 'end_time' => '17:00', 'reset_yes' => 1])->assertSessionHas('success');
        $this->assertSame(['pending', 'pending'], PtaMeetingAttendance::where('meeting_id', $m->id)->orderBy('member_id')->pluck('rsvp_status')->all());

        // the guest list changes through the same form
        $this->edit($m->fresh(), ['audience' => ['mode' => 'groups', 'levels' => [1, 2]], 'quorum_percentage' => 60])->assertSessionHas('success');
        $this->assertSame([$a->id, $b->id, $c->id], $this->invited($m));
        $this->assertSame(60, $m->fresh()->quorum_percentage);

        // every change is in the history on the meeting page
        $log = $m->fresh()->edit_log;
        $this->assertCount(4, $log);
        $this->assertContains('venue “Assembly hall” → “Dining hall”', $log[1]['changes']);
        $this->assertContains('2 replies set back to “no reply”', $log[2]['changes']);
        $this->get(route('admin.pta.meetings.show', $m))->assertOk()->assertSee('Changes (4)')->assertSee('Edit');

        // bad input is refused: a date in the past, an end before the start
        $this->edit($m->fresh(), ['meeting_date' => today()->subDay()->toDateString()])->assertSessionHasErrors('meeting_date');
        $this->edit($m->fresh(), ['start_time' => '16:00', 'end_time' => '15:00'])->assertSessionHasErrors('end_time');
    }

    public function test_a_completed_or_cancelled_meeting_cannot_be_edited(): void
    {
        $this->parent('Someone', $this->f1);
        $m = $this->schedule(['mode' => 'all']);
        $m->update(['status' => 'completed']);
        $this->edit($m->fresh(), ['title' => 'Changed'])->assertSessionHas('error');
        $this->assertNotSame('Changed', $m->fresh()->title);
        $this->get(route('admin.pta.meetings.show', $m))->assertOk()->assertDontSee('editMeeting = true', false);
    }

    public function test_bills_can_go_to_a_group_and_count_only_that_groups_children(): void
    {
        $year = \App\Models\AcademicYear::factory()->create(['school_id' => $this->school->id]);
        \App\Models\Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => 'Term 1', 'is_active' => true]);
        $dayF1 = $this->parent('Day F1', $this->f1, 'Day');
        $boardF1 = $this->parent('Boarder F1', $this->f1, 'Boarding');
        $dayF2 = $this->parent('Day F2', $this->f2, 'Day');
        // a parent with a Form 1 and a Form 2 child
        $both = $this->parent('Two kids', $this->f1, 'Day');
        $kid2 = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'class_id' => $this->f2->id, 'status' => 'Day']);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $kid2->id, 'user_id' => $both->user_id, 'name' => 'Two kids',
            'phone_number' => '0244000099', 'relationship' => 'father', 'priority' => 'primary']);
        $due = fn (PtaMember $m, ?string $label = null) => \App\Models\PtaDue::where('member_id', $m->id)->where('label', $label)->value('amount');
        $this->actingAs($this->admin);

        // the ordinary dues for everyone: per child
        $this->get(route('admin.pta.bulk-dues'))->assertOk()->assertSee('Who to bill')->assertSee('Bill name');
        $this->post(route('admin.pta.bulk-dues.generate'), ['amount' => 100, 'audience' => ['mode' => 'all']])->assertSessionHas('success');
        $this->assertEquals(200, $due($both));
        $this->assertEquals(100, $due($dayF2));
        // again with the same name: nobody is billed twice
        $this->post(route('admin.pta.bulk-dues.generate'), ['amount' => 100, 'audience' => ['mode' => 'all'], 'label' => 'PTA dues'])->assertSessionHas('error');
        $this->assertSame(4, \App\Models\PtaDue::count());

        // a Form 1 levy: live preview, then the bill, counting only Form 1 children
        $preview = $this->getJson(route('admin.pta.bulk-dues.preview', ['audience' => ['mode' => 'groups', 'levels' => [1]], 'label' => 'Form 1 levy']))->assertOk()->json();
        $this->assertSame(['to_bill' => 3, 'children' => 3, 'skipped' => 0], array_intersect_key($preview, array_flip(['to_bill', 'children', 'skipped'])));
        $this->post(route('admin.pta.bulk-dues.generate'), ['amount' => 50, 'label' => 'Form 1 levy', 'audience' => ['mode' => 'groups', 'levels' => [1]]])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Billed 3 parents “Form 1 levy” for Form 1'));
        $this->assertEquals(50, $due($both, 'Form 1 levy'));
        $this->assertNull($due($dayF2, 'Form 1 levy'));
        $this->assertSame(3, $this->getJson(route('admin.pta.bulk-dues.preview', ['audience' => ['mode' => 'groups', 'levels' => [1]], 'label' => 'Form 1 levy']))->json('skipped'));

        // boarders only
        $this->post(route('admin.pta.bulk-dues.generate'), ['amount' => 30, 'label' => 'Boarding welfare', 'audience' => ['mode' => 'groups', 'status' => ['Boarding']]]);
        $this->assertEquals(30, $due($boardF1, 'Boarding welfare'));
        $this->assertSame(1, \App\Models\PtaDue::where('label', 'Boarding welfare')->count());

        // the names show in Finance, past bills and the parent portal
        $this->get(route('admin.pta.finance'))->assertSee('Term 1 · Form 1 levy');
        $this->get(route('admin.pta.bulk-dues'))->assertSee('Boarding welfare')->assertSee('Form 1 levy');
        $this->actingAs(User::find($both->user_id), 'parent_portal')->get(route('parent.pta'))->assertOk()->assertSee('Term 1 · Form 1 levy');
    }

    public function test_members_page_filters_by_form_boarding_children_dues_and_export_follows(): void
    {
        $dayF1 = $this->parent('Day Fone', $this->f1, 'Day');
        $boardF1 = $this->parent('Board Fone', $this->f1, 'Boarding');
        $dayF2 = $this->parent('Day Ftwo', $this->f2, 'Day');
        $kid2 = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'class_id' => $this->f2->id, 'status' => 'Boarding']);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $kid2->id, 'user_id' => $dayF2->user_id, 'name' => 'Day Ftwo',
            'phone_number' => '0244000098', 'relationship' => 'father', 'priority' => 'primary']);
        \App\Models\PtaDue::create(['school_id' => $this->school->id, 'member_id' => $boardF1->id, 'amount' => 100, 'paid_amount' => 100, 'status' => 'paid']);
        \App\Models\PtaDue::create(['school_id' => $this->school->id, 'member_id' => $dayF2->id, 'amount' => 100, 'paid_amount' => 0, 'status' => 'unpaid']);
        $this->actingAs($this->admin);
        $names = fn (array $q) => collect($this->get(route('admin.pta.members', $q))->assertOk()->viewData('members')->items())
            ->map(fn ($m) => $m->user->name)->sort()->values()->all();

        $this->get(route('admin.pta.members'))->assertSee('All forms')->assertSee('Day &amp; boarding', false)->assertSee('Never came');
        $this->assertSame(['Board Fone', 'Day Fone'], $names(['form' => 1]));
        $this->assertSame(['Day Fone'], $names(['form' => 1, 'board' => 'Day']));
        $this->assertSame(['Board Fone', 'Day Ftwo'], $names(['board' => 'Boarding']));
        $this->assertSame(['Day Ftwo'], $names(['class' => $this->f2->id]));
        $this->assertSame(['Day Ftwo'], $names(['kids' => '2']));
        $this->assertSame(['Day Ftwo'], $names(['dues' => 'owing']));
        $this->assertSame(['Board Fone'], $names(['dues' => 'paid']));
        $this->assertSame(['Day Fone'], $names(['dues' => 'unbilled']));
        $this->assertCount(3, $names(['came' => 'never']));
        $this->assertSame([], $names(['came' => 'yes']));

        $csv = $this->get(route('admin.pta.members.export', ['form' => 1, 'board' => 'Day']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Day Fone', $csv);
        $this->assertStringNotContainsString('Board Fone', $csv);
    }
}
