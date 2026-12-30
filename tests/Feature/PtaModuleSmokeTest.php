<?php

namespace Tests\Feature;

use App\Models\{AcademicYear, Guardian, PtaBudget, PtaCommittee, PtaDonation, PtaDue, PtaExpense, PtaMeeting, PtaMeetingAttendance, PtaMember, PtaProject, PtaResolution, School, Student, Term, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Calls every admin PTA page and action with realistic data and fails on any server error.
 */
class PtaModuleSmokeTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        // MySQL's FIELD() is used for ordering; give SQLite an equivalent
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function ($v, ...$list) {
                $i = array_search($v, $list, true);
                return $i === false ? 0 : $i + 1;
            });
        }
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true]);
        $this->admin  = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
        $year = AcademicYear::factory()->create(['school_id' => $this->school->id]);
        Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'is_active' => true]);
    }

    private function seedMembers(int $n): array
    {
        $members = [];
        for ($i = 0; $i < $n; $i++) {
            $u = User::factory()->create(['school_id' => $this->school->id, 'phone' => '02440000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'role' => 'parent']);
            $s = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
            Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'user_id' => $u->id, 'name' => $u->name,
                'phone_number' => $u->phone, 'relationship' => 'father', 'priority' => 'primary']);
            $members[] = PtaMember::create(['school_id' => $this->school->id, 'user_id' => $u->id, 'status' => 'active',
                'role' => $i === 0 ? 'chairman' : 'member', 'joined_at' => now()]);
        }
        return $members;
    }

    public function test_every_pta_page_and_action_works(): void
    {
        $this->actingAs($this->admin);
        $members = $this->seedMembers(5);
        $ok = function ($res, string $what) {
            $e = $res->baseResponse->exception ?? null;
            $this->assertLessThan(500, $res->getStatusCode(), "$what failed: " . ($e ? get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() : ''));
        };

        // Meetings
        $ok($this->post(route('admin.pta.meetings.store'), ['title' => 'AGM', 'type' => 'general', 'meeting_date' => now()->addWeek()->toDateString(), 'start_time' => '10:00', 'end_time' => '12:00', 'venue' => 'Hall']), 'store meeting');
        $meeting = PtaMeeting::firstOrFail();
        $this->assertSame(5, PtaMeetingAttendance::where('meeting_id', $meeting->id)->count());
        $ok($this->post(route('admin.pta.meetings.resolutions.store', $meeting), ['description' => 'Build a library', 'votes_yes' => 10, 'votes_no' => 2, 'assigned_to' => $members[0]->id]), 'store resolution');
        $resolution = PtaResolution::firstOrFail();
        $ids = array_map(fn ($m) => $m->id, $members);
        $row = fn ($i) => PtaMeetingAttendance::where('meeting_id', $meeting->id)->where('member_id', $ids[$i])->firstOrFail();
        foreach ([0, 1, 2] as $i) {
            $ok($this->postJson(route('admin.pta.meetings.attendance.check-in', [$meeting, $row($i)])), 'check in');
        }
        $ok($this->deleteJson(route('admin.pta.meetings.attendance.undo', [$meeting, $row(1)])), 'undo check-in');
        $this->assertEqualsCanonicalizing([$ids[0], $ids[2]], PtaMeetingAttendance::where('meeting_id', $meeting->id)->where('attended', true)->pluck('member_id')->all());
        $ok($this->post(route('admin.pta.meetings.rsvp', $meeting), ['member_id' => $members[2]->id, 'response' => 'yes']), 'rsvp');
        $ok($this->put(route('admin.pta.meetings.update', $meeting), ['title' => 'AGM', 'status' => 'completed', 'minutes' => 'Done']), 'update meeting');
        \Illuminate\Support\Facades\Bus::fake([\App\Jobs\SendPtaSmsBatchJob::class]);
        $this->post(route('admin.pta.meetings.reminder', $meeting))->assertSessionHas('success');
        $this->post(route('admin.pta.meetings.reminder', $meeting))->assertSessionHas('error'); // double click is ignored
        $this->post(route('admin.pta.meetings.notify-resolutions', $meeting))->assertSessionHas('success');
        \Illuminate\Support\Facades\Bus::assertDispatched(\App\Jobs\SendPtaSmsBatchJob::class, fn ($j) => count($j->items) === 5 && $j->markTable === 'pta_meeting_attendance');
        \Illuminate\Support\Facades\Bus::assertDispatchedTimes(\App\Jobs\SendPtaSmsBatchJob::class, 2);
        // events.event_type gains 'meeting' through a MySQL-only ALTER, so this step can only run on MySQL
        if (DB::connection()->getDriverName() === 'mysql') {
            $ok($this->post(route('admin.pta.meetings.sync-calendar', $meeting)), 'sync calendar');
        }
        $this->post(route('admin.pta.resolutions.create-vote', $resolution))->assertSessionHas('error');

        // Projects, finance, donations
        $ok($this->post(route('admin.pta.projects.store'), ['name' => 'Library', 'budget' => 5000]), 'store project');
        $project = PtaProject::firstOrFail();
        $ok($this->post(route('admin.pta.projects.updates.store', $project), ['update_text' => 'Foundation laid']), 'project update');
        $ok($this->post(route('admin.pta.projects.committee.store', $project), ['member_id' => $members[1]->id, 'role' => 'chair']), 'add committee');
        $ok($this->put(route('admin.pta.projects.update', $project), ['status' => 'active', 'progress_percent' => 20]), 'update project');
        $ok($this->post(route('admin.pta.dues.store'), ['member_id' => $members[0]->id, 'amount' => 50]), 'store due');
        $due = PtaDue::firstOrFail();
        $ok($this->post(route('admin.pta.dues.pay', $due), ['amount' => 20]), 'record payment');
        $ok($this->post(route('admin.pta.bulk-dues.generate'), ['amount' => 50, 'due_type' => 'per_child']), 'bulk dues');
        $this->post(route('admin.pta.dues.reminder'))->assertSessionHas('success');
        \Illuminate\Support\Facades\Bus::assertDispatched(\App\Jobs\SendPtaSmsBatchJob::class, fn ($j) => $j->markTable === 'pta_dues' && $j->message === null && str_contains($j->items[0][1], 'PTA DUES REMINDER'));

        // the job marks rows after a successful send
        $this->mock(\App\Services\SmsService::class, fn ($m) => $m->shouldReceive('send')->andReturn(true));
        $attRow = PtaMeetingAttendance::where('meeting_id', $meeting->id)->where('member_id', $ids[3])->firstOrFail();
        (new \App\Jobs\SendPtaSmsBatchJob($this->school->id, [['0244000003', null, $attRow->id]], 'Hi', 'pta_meeting_attendance'))->handle(app(\App\Services\SmsService::class));
        $this->assertTrue((bool) $attRow->fresh()->reminder_sent);

        // member picker search
        $this->getJson(route('admin.pta.members.search', ['q' => '0244000001']))->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $ids[1]);
        $this->getJson(route('admin.pta.members.search'))->assertOk()->assertJsonPath('0.id', $ids[0]); // executives first
        // member profile panel lists the child and the other parent of that child
        $kidId = Guardian::where('user_id', $members[1]->user_id)->value('student_id');
        $kidName = Student::whereKey($kidId)->value('full_name');
        $other = User::factory()->create(['school_id' => $this->school->id, 'role' => 'parent', 'name' => 'Second Parent']);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $kidId, 'user_id' => $other->id, 'name' => 'Second Parent',
            'phone_number' => '0241112222', 'relationship' => 'mother', 'priority' => 'secondary']);
        $this->get(route('admin.pta.members.profile', $members[1]))->assertOk()->assertSee($kidName)->assertSee('Second Parent')->assertSee('Second guardian');
        // the members list can be searched by a child's name
        $this->get(route('admin.pta.members', ['search' => $kidName]))->assertOk()->assertSee($members[1]->user->name);
        $ok($this->post(route('admin.pta.expenses.store'), ['category' => 'Maintenance', 'amount' => 100, 'expense_date' => today()->toDateString(), 'project_id' => $project->id]), 'store expense');
        $expense = PtaExpense::firstOrFail();
        $ok($this->put(route('admin.pta.expenses.approve', $expense), ['approval_status' => 'approved']), 'approve expense');
        $ok($this->post(route('admin.pta.budgets.store'), ['category' => 'Projects', 'proposed' => 1000]), 'store budget');
        $ok($this->put(route('admin.pta.budgets.approve', PtaBudget::firstOrFail()), ['status' => 'approved']), 'approve budget');
        $ok($this->post(route('admin.pta.donations.store'), ['donor_name' => 'Old Student', 'donor_type' => 'alumni', 'amount' => 300, 'donation_date' => today()->toDateString(), 'project_id' => $project->id]), 'store donation');

        // Members
        // only a current student's first guardian can be added (one account per family)
        $extra = User::factory()->create(['school_id' => $this->school->id, 'role' => 'parent']);
        $this->post(route('admin.pta.members.store'), ['user_id' => $extra->id, 'role' => 'member'])->assertSessionHasErrors('user_id');
        Guardian::create(['school_id' => $this->school->id, 'student_id' => Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true])->id,
            'user_id' => $extra->id, 'name' => $extra->name, 'phone_number' => '0241113333', 'relationship' => 'father', 'priority' => 'primary']);
        $ok($this->post(route('admin.pta.members.store'), ['user_id' => $extra->id, 'role' => 'member']), 'store member');
        $this->assertTrue(PtaMember::where('user_id', $extra->id)->exists());
        $ok($this->put(route('admin.pta.members.update', $members[4]), ['role' => 'secretary', 'status' => 'active']), 'update member');
        $ok($this->post(route('admin.pta.auto-enroll')), 'auto enroll');
        // a member whose only child has left is deactivated; executives are kept
        Student::whereKey(Guardian::where('user_id', $members[2]->user_id)->value('student_id'))->update(['is_active' => false]);
        Student::whereKey(Guardian::where('user_id', $members[0]->user_id)->value('student_id'))->update(['is_active' => false]);
        $ok($this->post(route('admin.pta.deactivate-graduated')), 'deactivate graduated');
        $this->assertSame('inactive', $members[2]->fresh()->status);
        $this->assertSame('active', $members[0]->fresh()->status);
        $this->post(route('admin.pta.create-election'), ['positions' => ['Chairman', 'Secretary']])->assertSessionHas('error');

        // Every page
        foreach ([
            'index' => route('admin.pta.index'), 'members' => route('admin.pta.members'), 'members export' => route('admin.pta.members.export'),
            'meetings' => route('admin.pta.meetings'), 'meeting' => route('admin.pta.meetings.show', $meeting),
            'attendance data' => route('admin.pta.meetings.attendance.data', [$meeting, 'q' => 'a', 'owing' => 1]),
            'attendance stats' => route('admin.pta.meetings.attendance.stats', $meeting),
            'insights' => route('admin.pta.meetings.attendance.insights', $meeting),
            'check-in mode' => route('admin.pta.meetings.checkin', $meeting), 'screen' => route('admin.pta.meetings.screen', $meeting),
            'poster' => route('admin.pta.meetings.poster', $meeting), 'register' => route('admin.pta.meetings.register', $meeting),
            'sign-in sheet' => route('admin.pta.meetings.register', [$meeting, 'all' => 1]), 'csv' => route('admin.pta.meetings.export', $meeting),
            'ical' => route('admin.pta.meetings.ical', $meeting), 'minutes pdf' => route('admin.pta.meetings.minutes-pdf', $meeting),
            'finance' => route('admin.pta.finance'), 'bulk dues' => route('admin.pta.bulk-dues'), 'donations' => route('admin.pta.donations'),
            'projects' => route('admin.pta.projects'), 'project' => route('admin.pta.projects.show', $project),
            'annual report' => route('admin.pta.annual-report'),
        ] as $what => $url) {
            $res = $this->get($url);
            $ok($res, $what);
            $this->assertSame(200, $res->getStatusCode(), "$what did not return 200");
        }

        $ok($this->delete(route('admin.pta.committee.destroy', PtaCommittee::firstOrFail())), 'remove committee');

        // Parent portal: PTA page and RSVP (including a parent who joined after the meeting was scheduled)
        $late = PtaMember::where('user_id', $extra->id)->firstOrFail();
        $kid = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $kid->id, 'user_id' => $extra->id, 'name' => $extra->name,
            'phone_number' => '0249999999', 'relationship' => 'mother', 'priority' => 'primary']);
        $next = PtaMeeting::create(['school_id' => $this->school->id, 'title' => 'Term meeting', 'type' => 'general', 'meeting_date' => now()->addDays(3),
            'start_time' => '09:00', 'status' => 'scheduled', 'created_by' => $this->admin->id]);
        $this->actingAs($extra, 'parent_portal');
        $ok($this->get(route('parent.pta')), 'parent pta page');
        $ok($this->post(route('parent.pta.rsvp'), ['meeting_id' => $next->id, 'response' => 'yes']), 'parent rsvp');
        $this->assertSame('yes', PtaMeetingAttendance::where('meeting_id', $next->id)->where('member_id', $late->id)->value('rsvp_status'));
        $ok($this->delete(route('admin.pta.members.destroy', $members[3])), 'destroy member');
    }
}
